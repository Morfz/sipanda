@props([
    'maxWidth' => 'lg',
    'titleId' => null,
    'closeAction' => '',
])

@php
    $maxWidthClass = match ($maxWidth) {
        'md' => 'sm:max-w-md',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        '4xl' => 'sm:max-w-4xl',
        default => 'sm:max-w-lg',
    };
@endphp

<div class="fixed inset-0 z-50 overflow-y-auto" @if($titleId) aria-labelledby="{{ $titleId }}" @endif role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @if($closeAction) wire:click="{{ $closeAction }}" @endif></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle {{ $maxWidthClass }} sm:w-full border border-slate-200">
            {{ $slot }}
        </div>
    </div>
</div>
