<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Umkm;
use App\Services\UmkmReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function period(Request $request): array
    {
        $data = $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
        ]);
        $start = $data['start'] ?? now()->startOfMonth()->toDateString();
        $end = $data['end'] ?? now()->endOfMonth()->toDateString();
        if ($end < $start) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end' => 'Tanggal sampai harus setelah atau sama dengan tanggal dari.']);
        }
        return ['start' => $start, 'end' => $end];
    }

    public function index(Request $request, UmkmReportService $service)
    {
        $period = $this->period($request);
        return view('admin.reports.index', $period + ['report' => $service->report(...array_values($period))]);
    }

    public function show(Request $request, Umkm $umkm, UmkmReportService $service)
    {
        $period = $this->period($request);
        return view('admin.reports.show', $period + [
            'umkm' => $umkm, 'service' => $service,
            'report' => $service->report($period['start'], $period['end'], $umkm),
            'history' => $umkm->settlements()->with('admin')->latest('settled_at')->latest('id')->get(),
        ]);
    }

    public function settle(Request $request, Umkm $umkm, UmkmReportService $service)
    {
        $period = $this->period($request);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);
        try {
            $service->settle($umkm, $period['start'], $period['end'], $request->user(), $data['note'] ?? null);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
        return redirect()->route('admin.reports.show', ['umkm' => $umkm] + $period)
            ->with('success', 'Penyelesaian berhasil dicatat.');
    }

    public function export(Request $request, UmkmReportService $service)
    {
        $period = $this->period($request);
        $report = $service->report($period['start'], $period['end']);
        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['UMKM', 'Pesanan', 'Transfer', 'COD', 'Penjualan', 'Bagian UMKM', 'Pendapatan admin', 'Saldo', 'Arah', 'Sudah diselesaikan', 'Sisa belum diselesaikan'], ',', '"', '');
            foreach ($report['rows'] as $row) {
                $name = $row['umkm']->name;
                if (preg_match('/^[=+\-@]/u', $name)) $name = "'".$name;
                $sum = $row['total'];
                fputcsv($output, [$name, $sum['orders_count'], $sum['transfer_count'], $sum['cod_count'],
                    $sum['sales'], $sum['umkm_share'], $sum['admin_income'], $sum['balance'],
                    UmkmReportService::balanceLabel($sum['balance']), $row['settled']['balance'], $row['unsettled']['balance']], ',', '"', '');
            }
            fclose($output);
        }, 'laporan-umkm-'.$period['start'].'-'.$period['end'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
