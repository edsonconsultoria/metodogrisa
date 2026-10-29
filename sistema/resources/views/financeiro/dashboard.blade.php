@extends('layouts.admin')
@section('title', 'Financeiro')
@section('conteudo')
@php($f = fn ($v) => 'R$ '.number_format($v, 2, ',', '.'))
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="font-serif text-3xl font-semibold text-navy">Dashboard financeiro</h1>
    <form method="GET" class="flex gap-2"><input type="month" name="mes" value="{{ $mes }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><button class="rounded-xl bg-navy px-4 text-sm font-semibold text-white">Ver</button></form></div>
<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([['Receitas recebidas', $resumo['receita_paga'], 'text-emerald-700'], ['Despesas pagas', $resumo['despesa_paga'], 'text-red-600'], ['Saldo do mês', $resumo['saldo'], $resumo['saldo'] >= 0 ? 'text-navy' : 'text-red-600'], ['Saldo previsto', $resumo['saldo_previsto'], 'text-slate-600']] as [$t, $v, $cl])
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $t }}</p><p class="mt-2 font-serif text-2xl font-bold {{ $cl }}">{{ $f($v) }}</p></div>@endforeach
</div>
<p class="mt-2 text-xs text-slate-400">A receber pendente: {{ $f($resumo['receita_prevista']) }} · A pagar pendente: {{ $f($resumo['despesa_prevista']) }}</p>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Contas (saldo realizado)</h2>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($contas as $c)<li class="flex justify-between py-2"><a href="{{ route('modulo.show', ['fin_contas', $c->id]) }}" class="hover:underline">{{ $c->nome }}</a><strong class="{{ $c->saldo < 0 ? 'text-red-600' : 'text-navy' }}">{{ $f($c->saldo) }}</strong></li>@empty<li class="py-2 text-slate-400">Nenhuma conta ativa.</li>@endforelse</ul></section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-red-600">Vencidos</h2>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($vencidos as $l)<li class="flex items-center justify-between gap-2 py-2"><span class="truncate">{{ date('d/m', strtotime($l->data_vencimento)) }} · {{ $l->descricao }}</span><span class="flex flex-none items-center gap-2 {{ $l->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">{{ $f($l->valor) }}<form method="POST" action="{{ route('fin.baixar', $l->id) }}">@csrf<button class="rounded-full border border-slate-300 px-2 text-[11px] text-slate-500 hover:border-emerald-600 hover:text-emerald-700">baixar</button></form></span></li>@empty<li class="py-2 text-slate-400">Nada vencido.</li>@endforelse</ul></section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Próximos 15 dias</h2>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($proximos as $l)<li class="flex items-center justify-between gap-2 py-2"><span class="truncate">{{ date('d/m', strtotime($l->data_vencimento)) }} · {{ $l->descricao }}</span><span class="flex flex-none items-center gap-2 {{ $l->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">{{ $f($l->valor) }}<form method="POST" action="{{ route('fin.baixar', $l->id) }}">@csrf<button class="rounded-full border border-slate-300 px-2 text-[11px] text-slate-500 hover:border-emerald-600 hover:text-emerald-700">baixar</button></form></span></li>@empty<li class="py-2 text-slate-400">Nada a vencer.</li>@endforelse</ul></section>
</div>
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Por categoria no mês</h2>
    <ul class="grid gap-x-8 text-sm sm:grid-cols-2">@forelse ($porCategoria as $c)<li class="flex justify-between border-b border-slate-100 py-1.5"><span>{{ $c->nome ?: 'Sem categoria' }} <span class="text-xs text-slate-400">{{ $c->tipo }}</span></span><strong class="{{ $c->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">{{ $f($c->total) }}</strong></li>@empty<li class="text-slate-400">Sem lançamentos no mês.</li>@endforelse</ul></section>
<div class="mt-5 flex gap-3"><a href="{{ route('modulo.create', 'fin_lancamentos') }}" class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900">+ Novo lançamento</a><a href="{{ route('modulo.index', 'fin_lancamentos') }}" class="rounded-full border border-navy px-6 py-2 text-sm font-semibold text-navy">Todos os lançamentos</a></div>
@endsection
