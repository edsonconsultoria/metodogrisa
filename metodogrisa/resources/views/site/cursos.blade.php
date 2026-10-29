@extends('layouts.app')
@section('title', 'Cursos')
@section('content')
<x-hero sobre="Formação" titulo="Cursos" sub="Cursos de excelência para o desenvolvimento humano e profissional." />
<section class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
    <div class="grid gap-10 md:grid-cols-2">
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <img src="{{ asset('img/site/curso-1.png') }}" alt="Parapsicologia Clínica e Hipnoterapia" loading="lazy" class="h-96 w-full object-cover object-top">
            <div class="p-8">
                <h2 class="font-serif text-2xl font-semibold text-navy">Parapsicologia Clínica e Hipnoterapia</h2>
                <p class="mt-3 text-slate-600">Um curso de excelência profissional.</p>
                <a href="{{ route('contato') }}" class="mt-6 inline-block rounded-full bg-navy px-7 py-3 font-semibold text-white transition hover:bg-gold-500 hover:text-navy-900">Saiba mais</a>
            </div>
        </article>
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <img src="{{ asset('img/site/curso-2.png') }}" alt="HipnoAlquimia - Transmutação Emocional" loading="lazy" class="h-96 w-full object-cover object-top">
            <div class="p-8">
                <h2 class="font-serif text-2xl font-semibold text-navy">HipnoAlquimia</h2>
                <p class="mt-3 text-slate-600">Transmutação Emocional.</p>
                <a href="{{ route('contato') }}" class="mt-6 inline-block rounded-full bg-navy px-7 py-3 font-semibold text-white transition hover:bg-gold-500 hover:text-navy-900">Saiba mais</a>
            </div>
        </article>
    </div>
</section>
@endsection
