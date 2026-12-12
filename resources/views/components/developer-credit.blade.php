<div {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-1.5 text-[11px] text-slate-400']) }}>
    <span>Dikembangkan oleh</span>
    <a href="https://morfz.github.io/"
       target="_blank"
       rel="noopener noreferrer"
       class="inline-flex items-center gap-1.5 font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
        <img src="{{ asset('images/logo-morfzstudio.png') }}"
             alt=""
             aria-hidden="true"
             class="w-4 h-4 shrink-0 object-contain">
        <span>MorfzStudio</span>
    </a>
</div>
