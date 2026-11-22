@props([
    'type' => 'success', // success, error, warning, info
])

@if (session('success') || session('status') || session('error') || $errors->any())
    <div class="mb-6 space-y-2">
        @if (session('success') || session('status'))
            <div class="flex items-center gap-3 p-4 bg-sage-50 border border-sage-200 text-sage-800 rounded-xl text-sm" role="alert">
                <svg class="w-5 h-5 text-sage-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('success') ?? session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl text-sm" role="alert">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl text-sm" role="alert">
                <div class="font-medium mb-1">Ada beberapa kesalahan:</div>
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
