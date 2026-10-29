@props(['sobre' => null, 'titulo', 'sub' => null])
<div {{ $attributes->merge(['class' => 'text-center']) }}>
    @if ($sobre)<p class="mb-3 text-xs font-semibold uppercase tracking-[0.3em] text-gold-700">{{ $sobre }}</p>@endif
    <h2 class="font-serif text-3xl font-semibold text-navy sm:text-4xl">{{ $titulo }}</h2>
    <div class="mx-auto mt-4 h-1 w-16 rounded bg-gold-grad"></div>
    @if ($sub)<p class="mx-auto mt-5 max-w-2xl text-slate-600">{{ $sub }}</p>@endif
</div>
