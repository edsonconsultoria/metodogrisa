@extends('layouts.app')
@section('title', $info['titulo'].' - Loja')
@section('content')
<x-hero sobre="Loja" :titulo="$info['titulo']" :sub="$info['texto']" />
@include('loja._nav')
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <form method="GET" class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <input name="q" value="{{ $busca }}" placeholder="Buscar produto..." class="w-full rounded-full border border-slate-300 px-5 py-2.5 sm:max-w-sm focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">
        <div class="flex items-center gap-3">
            <select name="ordem" onchange="this.form.submit()" class="rounded-full border border-slate-300 px-4 py-2.5 text-sm">
                @foreach (['nome' => 'Nome do produto', 'menor' => 'Menor preço', 'maior' => 'Maior preço'] as $v => $l)<option value="{{ $v }}" @selected($ordem === $v)>{{ $l }}</option>@endforeach
            </select>
            <button class="rounded-full bg-navy px-6 py-2.5 text-sm font-semibold text-white">Filtrar</button>
        </div>
    </form>
    <p class="mb-6 text-sm text-slate-500">{{ $produtos->count() }} produtos encontrados</p>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        @forelse ($produtos as $p)<x-produto-card :p="$p" />@empty<p class="col-span-full py-16 text-center text-slate-500">Nenhum produto encontrado.</p>@endforelse
    </div>
</section>
@endsection
