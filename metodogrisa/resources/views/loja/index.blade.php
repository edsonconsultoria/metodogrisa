@extends('layouts.app')
@section('title', 'Loja')
@section('content')
<x-hero sobre="Loja oficial" titulo="Obras do Dr. Pedro A. Grisa" sub="Promoção exclusiva das obras do Grisa. Aproveite os descontos em nossos produtos." />
@include('loja._nav')
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
    <div class="grid gap-6 md:grid-cols-2">
        @foreach ($categorias as $slug => $cat)
            <a href="{{ route('loja.categoria', $slug) }}" class="group rounded-3xl bg-navy-900 p-10 text-white transition hover:bg-navy">
                <p class="text-xs uppercase tracking-[0.3em] text-gold-500">{{ $totais[$slug] ?? 0 }} produtos</p>
                <h2 class="mt-2 font-serif text-3xl">{{ $cat['titulo'] }}</h2>
                <p class="mt-3 text-white/70">{{ $cat['texto'] }}</p>
                <span class="mt-6 inline-block font-semibold text-gold-500 transition group-hover:translate-x-1">Ver produtos →</span>
            </a>
        @endforeach
    </div>
    <x-titulo class="mt-20" titulo="Novidades e ofertas" />
    <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($destaques as $p)<x-produto-card :p="$p" />@endforeach
    </div>
</section>
@endsection
