<?php

namespace App\Services;

use App\Models\{Order, Refund, Umkm, UmkmSettlement, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class UmkmReportService
{
    private function completed(?string $start, ?string $end): Builder
    {
        return Order::where('status', Order::STATUS_COMPLETED)->whereNotNull('completed_at')
            ->when($start, fn ($q) => $q->where('completed_at', '>=', Carbon::parse($start)->startOfDay()))
            ->when($end, fn ($q) => $q->where('completed_at', '<=', Carbon::parse($end)->endOfDay()))
            ->whereDoesntHave('refunds', fn ($q) => $q->whereIn('status', [Refund::STATUS_APPROVED, Refund::STATUS_COMPLETED]));
    }

    private function eligible(?string $start, ?string $end): Builder
    {
        return $this->completed($start, $end)->whereNotNull('umkm_id')->has('items')
            ->whereDoesntHave('items', fn ($q) => $q->where('base_price', '<=', 0));
    }

    public function amounts(Order $order): array
    {
        $base = 0;
        foreach ($order->items as $item) {
            $base += $item->base_price * $item->quantity;
        }
        $income = $order->subtotal - $base;
        $share = $base + $order->shipping_cost;

        return ['sales' => $order->subtotal, 'base' => $base, 'shipping' => $order->shipping_cost,
            'umkm_share' => $share, 'admin_income' => $income,
            'balance' => $order->isCod() ? -$income : $share];
    }

    public function summarize(Collection $orders): array
    {
        $result = ['orders_count' => 0, 'transfer_count' => 0, 'cod_count' => 0,
            'sales' => 0, 'umkm_share' => 0, 'admin_income' => 0, 'balance' => 0];
        foreach ($orders as $order) {
            $result['orders_count']++;
            $result[$order->isCod() ? 'cod_count' : 'transfer_count']++;
            foreach ($this->amounts($order) as $key => $amount) {
                if (array_key_exists($key, $result)) $result[$key] += $amount;
            }
        }

        return $result;
    }

    public static function balanceLabel(int $balance): string
    {
        return $balance === 0 ? 'Impas' : ($balance > 0 ? 'Admin membayar ke UMKM ' : 'UMKM menyetor ke admin ')
            .'Rp'.number_format(abs($balance), 0, ',', '.');
    }

    public function dashboardSummary(): array
    {
        $today = now('Asia/Jakarta');
        $orders = $this->eligible(null, null)->with(['items', 'umkm'])->get();
        $monthOrders = $orders->filter(fn ($order) => $order->completed_at->format('Y-m') === $today->format('Y-m'));
        $toUmkm = 0;
        $toAdmin = 0;
        foreach ($orders->whereNull('settlement_id')->groupBy('umkm_id') as $group) {
            $balance = $this->summarize($group)['balance'];
            $toUmkm += max(0, $balance);
            $toAdmin += max(0, -$balance);
        }
        $topUmkm = $monthOrders->groupBy('umkm_id')->map(fn ($group) => [
            'name' => $group->first()->umkm?->name,
            'sales' => $this->summarize($group)['sales'],
        ])->sortByDesc('sales')->take(5)->values();
        $products = collect();
        foreach ($monthOrders as $order) {
            foreach ($order->items as $item) {
                $key = json_encode([$order->umkm_id, $item->product_id, $item->product_name]);
                $row = $products->get($key, ['name' => $item->product_name, 'umkm_name' => $order->umkm?->name, 'quantity' => 0]);
                $row['quantity'] += $item->quantity;
                $products->put($key, $row);
            }
        }
        return ['month' => $this->summarize($monthOrders), 'to_umkm' => $toUmkm, 'to_admin' => $toAdmin,
            'daily' => $this->dailyAmounts($orders, $today->copy()->subDays(29)->toDateString(), $today->toDateString()),
            'top_umkm' => $topUmkm, 'top_products' => $products->sortByDesc('quantity')->take(5)->values()];
    }

    public function dailySales(string $start, string $end): array
    {
        $orders = $this->eligible($start, $end)->with(['items', 'umkm'])->get();
        return $this->dailyAmounts($orders, $start, $end);
    }

    private function dailyAmounts(Collection $orders, string $start, string $end): array
    {
        $result = [];
        for ($day = Carbon::parse($start, 'Asia/Jakarta')->startOfDay(); $day->toDateString() <= $end; $day->addDay()) {
            $result[$day->toDateString()] = ['sales' => 0, 'admin_income' => 0];
        }
        foreach ($orders as $order) {
            $day = $order->completed_at->copy()->setTimezone('Asia/Jakarta')->toDateString();
            if (!isset($result[$day])) continue;
            $amount = $this->amounts($order);
            $result[$day]['sales'] += $amount['sales'];
            $result[$day]['admin_income'] += $amount['admin_income'];
        }

        return $result;
    }

    public function report(?string $start, ?string $end, ?Umkm $umkm = null): array
    {
        $orders = $this->eligible($start, $end)->when($umkm, fn ($q) => $q->where('umkm_id', $umkm->id))
            ->with(['items', 'umkm'])->orderBy('completed_at')->orderBy('id')->get();
        $rows = $orders->groupBy('umkm_id')->map(fn ($group) => [
            'umkm' => $group->first()->umkm, 'total' => $this->summarize($group),
            'settled' => $this->summarize($group->whereNotNull('settlement_id')),
            'unsettled' => $this->summarize($group->whereNull('settlement_id')),
        ])->values();
        $legacy = $this->completed($start, $end)->when($umkm, fn ($q) => $q->where('umkm_id', $umkm->id))
            ->where(fn ($q) => $q->whereNull('umkm_id')->orWhereDoesntHave('items')
                ->orWhereHas('items', fn ($items) => $items->where('base_price', '<=', 0)))->count();

        return ['rows' => $rows, 'orders' => $orders, 'total' => $this->summarize($orders),
            'unsettled' => $this->summarize($orders->whereNull('settlement_id')), 'legacy_count' => $legacy];
    }

    public function settle(Umkm $umkm, ?string $start, ?string $end, User $admin, ?string $note = null): UmkmSettlement
    {
        abort_unless($admin->isAdmin(), 403);
        return DB::transaction(function () use ($umkm, $start, $end, $admin, $note) {
            // Serialize settlements for this UMKM, including concurrent double clicks.
            Umkm::whereKey($umkm->id)->lockForUpdate()->firstOrFail();
            $orders = $this->eligible($start, $end)->where('umkm_id', $umkm->id)
                ->whereNull('settlement_id')->with('items')->orderBy('id')->lockForUpdate()->get();
            if ($orders->isEmpty()) {
                throw new \RuntimeException('Tidak ada pesanan yang layak untuk diselesaikan.');
            }
            $sum = $this->summarize($orders);
            $settlement = $umkm->settlements()->create([
                'amount' => abs($sum['balance']),
                'direction' => $sum['balance'] > 0 ? 'admin_pays_umkm' : ($sum['balance'] < 0 ? 'umkm_pays_admin' : 'even'),
                'orders_count' => $sum['orders_count'], 'total_sales' => $sum['sales'],
                'total_umkm_share' => $sum['umkm_share'], 'total_admin_income' => $sum['admin_income'],
                'period_start' => $start, 'period_end' => $end, 'note' => $note,
                'settled_by' => $admin->id, 'settled_at' => now(),
            ]);
            Order::whereIn('id', $orders->modelKeys())->update(['settlement_id' => $settlement->id]);
            return $settlement;
        });
    }
}
