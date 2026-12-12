@if ($waFlashMessage)
    @php
        $waBannerClass = match ($waFlashType) {
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
            default => 'bg-blue-50 border-blue-200 text-blue-800',
        };
    @endphp
    <div class="p-4 rounded-2xl border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 {{ $waBannerClass }}">
        <div class="flex items-center space-x-2">
            <span class="text-base">
                @if ($waFlashType === 'success') ✓ @elseif ($waFlashType === 'warning') ⚠️ @else ℹ️ @endif
            </span>
            <span class="text-xs font-semibold">{{ $waFlashMessage }}</span>
        </div>
        <div class="flex items-center space-x-2 shrink-0">
            @if ($waShareUrl)
                <a href="{{ $waShareUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center px-3 py-1.5 text-xs font-bold rounded-lg bg-teal-600 hover:bg-teal-700 text-white shadow-xs transition">
                    Buka di WhatsApp Web &rarr;
                </a>
            @endif
            <button type="button" wire:click="dismissWaFlash" class="text-xs text-slate-400 hover:text-slate-600 px-2 py-1">&times;</button>
        </div>
    </div>
@endif
