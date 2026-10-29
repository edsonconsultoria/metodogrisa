@props(['titulo', 'sobre' => null, 'sub' => null])
<section class="relative overflow-hidden bg-navy-900 py-16 text-white sm:py-24">
    <div class="absolute inset-0 opacity-30" style="background:radial-gradient(circle at 80% 20%,#F5D536 0,transparent 35%),radial-gradient(circle at 10% 90%,#0a2a5c 0,transparent 45%)"></div>
    <div class="relative mx-auto max-w-5xl px-4 text-center sm:px-6">
        @if ($sobre)<p class="mb-3 text-xs font-semibold uppercase tracking-[0.3em] text-gold-500">{{ $sobre }}</p>@endif
        <h1 class="font-serif text-4xl font-semibold sm:text-5xl">{{ $titulo }}</h1>
        <div class="mx-auto mt-5 h-1 w-20 rounded bg-gold-grad"></div>
        @if ($sub)<p class="mx-auto mt-5 max-w-2xl text-white/75">{{ $sub }}</p>@endif
    </div>
</section>
