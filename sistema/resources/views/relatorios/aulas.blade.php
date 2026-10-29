@extends('layouts.admin')
@section('title', 'Aulas por professor')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Aulas por professor</h1>
<form method="GET" class="mt-4 flex flex-wrap items-end gap-3 text-sm"><label>De<input type="date" name="de" value="{{ $de }}" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"></label><label>Até<input type="date" name="ate" value="{{ $ate }}" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"></label><button class="rounded-xl bg-navy px-5 py-2 font-semibold text-white">Gerar</button><button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4 py-2">Imprimir</button></form>
@forelse ($por as $p)
<section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5"><h2 class="font-semibold text-navy">{{ $p['nome'] }} <span class="text-sm font-normal text-slate-400">— {{ count($p['aulas']) }} aula(s) · {{ floor($p['minutos'] / 60) }}h{{ str_pad((int) ($p['minutos'] % 60), 2, '0', STR_PAD_LEFT) }}</span></h2>
<ul class="mt-2 text-sm text-slate-600">@foreach ($p['aulas'] as $a)<li class="py-0.5">{{ date('d/m/Y', strtotime($a->data)) }} {{ substr((string) $a->inicio, 0, 5) }}–{{ substr((string) $a->termino, 0, 5) }} · {{ $a->aula }} <span class="text-xs text-slate-400">({{ $a->nome }})</span></li>@endforeach</ul></section>
@empty<p class="mt-8 text-slate-400">Nenhuma aula no período.</p>@endforelse
@endsection
