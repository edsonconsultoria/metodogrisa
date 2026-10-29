@extends('layouts.app')
@section('title', $pagina['titulo'].' - Loja')
@section('content')
<x-hero sobre="Institucional" :titulo="$pagina['titulo']" />
<section class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 md:grid-cols-4">
    <nav class="space-y-1 md:col-span-1">
        @foreach ($paginas as $slug => $p)<a href="{{ route('loja.info', $slug) }}" class="block rounded-xl px-4 py-2.5 text-sm {{ $slug === $atual ? 'bg-navy font-semibold text-white' : 'text-navy hover:bg-mist' }}">{{ $p['titulo'] }}</a>@endforeach
    </nav>
    <article class="prose-grisa text-slate-700 md:col-span-3">@foreach (preg_split('/\n+/', $pagina['texto']) as $l)@if (trim($l))<p>{{ trim($l) }}</p>@endif @endforeach</article>
</section>
@endsection
