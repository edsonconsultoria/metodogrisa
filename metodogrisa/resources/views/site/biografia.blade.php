@extends('layouts.app')
@section('title', 'Dr. Pedro Antônio Grisa')
@section('content')
<x-hero sobre="Biografia" titulo="Dr. Pedro Antônio Grisa" />
<section class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
    <div class="grid gap-12 lg:grid-cols-4">
        <aside class="lg:col-span-1"><div class="sticky top-28">
            <img src="{{ asset('img/site/grisa.jpg') }}" alt="Dr. Pedro Antônio Grisa" class="w-full rounded-3xl object-cover shadow-xl">
            <a href="{{ route('loja.index') }}" class="mt-6 block rounded-full bg-gold-grad px-6 py-3 text-center font-semibold text-navy-900">Conheça as obras</a>
        </div></aside>
        <article class="prose-grisa text-slate-700 lg:col-span-3">
            @foreach ($paragrafos as $p)
                @if (preg_match('/^(\d\)|–)/u', $p))
                    <p class="ml-4 border-l-2 border-gold-500 pl-4">{{ $p }}</p>
                @elseif (mb_strlen($p) < 40 && str_ends_with($p, ':'))
                    <h3 class="mb-2 mt-8 font-serif text-2xl text-navy">{{ $p }}</h3>
                @elseif (str_starts_with($p, '“') || str_starts_with($p, 'Minha Terra') || str_starts_with($p, 'As aves') || str_starts_with($p, 'Não gorjeiam'))
                    <p class="italic text-navy">{{ $p }}</p>
                @else
                    <p>{{ $p }}</p>
                @endif
            @endforeach
        </article>
    </div>
</section>
@endsection
