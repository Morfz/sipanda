@props([
    'message' => null,
    'type' => 'success',
    'dismissAction' => null,
])

@if ($message)
    @php
        $classes = match ($type) {
            'error', 'danger' => 'bg-rose-50 border-rose-200 text-rose-800',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
            'info' => 'bg-indigo-50 border-indigo-200 text-indigo-800',
            default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        };
    @endphp
    <div {{ $attributes->merge(['class' => "p-4 rounded-2xl border flex items-center justify-between text-xs font-semibold shadow-sm {$classes}"]) }}>
        <span>{{ $message }}</span>
        @if ($dismissAction)
            <button type="button" wire:click="{{ $dismissAction }}" class="opacity-70 hover:opacity-100 text-lg leading-none px-1">&times;</button>
        @else
            <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100 text-lg leading-none px-1">&times;</button>
        @endif
    </div>
@endif
