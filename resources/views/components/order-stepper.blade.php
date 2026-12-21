@props(['status'])

@php
    $activeStep = match ($status) {
        \App\Models\Order::STATUS_AWAITING_CONFIRMATION,
        \App\Models\Order::STATUS_PENDING_PAYMENT,
        \App\Models\Order::STATUS_PAYMENT_REJECTED => 1,
        \App\Models\Order::STATUS_PAYMENT_REVIEW,
        \App\Models\Order::STATUS_PAYMENT_VERIFIED,
        \App\Models\Order::STATUS_CONFIRMED => 2,
        \App\Models\Order::STATUS_PROCESSING => 3,
        \App\Models\Order::STATUS_READY_FOR_PICKUP,
        \App\Models\Order::STATUS_READY_FOR_DELIVERY => 4,
        \App\Models\Order::STATUS_COMPLETED => 5,
        default => null,
    };
    $labels = ['Dipesan', 'Dikonfirmasi', 'Diproses', 'Siap', 'Selesai'];
@endphp

@if ($activeStep)
    <div class="rounded-3xl bg-white border border-cream-200 p-5 sm:p-6" aria-label="Tahap pesanan: {{ $labels[$activeStep - 1] }}" data-step="{{ $activeStep }}">
        <div class="relative flex items-start justify-between">
            <div class="absolute left-[10%] right-[10%] top-5 h-0.5 bg-cream-200" aria-hidden="true"></div>
            @foreach ($labels as $index => $label)
                @php($step = $index + 1)
                <div class="relative z-10 flex w-1/5 flex-col items-center gap-2 text-center">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold {{ $step < $activeStep ? 'bg-sage-500 text-white' : ($step === $activeStep ? 'bg-terracotta-dark text-white' : 'bg-cream-200 text-brown-400') }}">
                        @if ($step < $activeStep)
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg>
                        @else
                            {{ $step }}
                        @endif
                    </span>
                    <span class="text-xs sm:text-sm {{ $step === $activeStep ? 'font-bold text-brown-900' : 'text-brown-500' }}">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif