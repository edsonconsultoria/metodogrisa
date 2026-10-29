@extends('layouts.admin')
@section('title', 'Relatórios financeiros')
@section('conteudo')
@php($f = fn ($v) => 'R$ '.number_format($v, 2, ',', '.'))
<h1 class="font-serif text-3xl font-semibold text-navy">Relatórios financeiros</h1>
<form method="GET" class="mt-4 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm">
    <label>De<input type="date" name="de" value="{{ $de }}" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"></label>
    <label>Até<input type="date" name="ate" value="{{ $ate }}" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"></label>
    <label>Conta<select name="conta" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"><option value="">Todas</option>@foreach ($contas as $c)<option value="{{ $c->id }}" @selected(request('conta') == $c->id)>{{ $c->nome }}</option>@endforeach</select></label>
    <label>Situação<select name="status" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"><option value="">Todas</option><option value="pago" @selected(request('status') === 'pago')>Pagos</option><option value="pendente" @selected(request('status') === 'pendente')>Pendentes</option></select></label>
    <button class="rounded-xl bg-navy px-5 py-2 font-semibold text-white">Gerar</button><button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-5 py-2">Imprimir</button>
</form>
<div class="mt-5 grid gap-4 sm:grid-cols-3"><div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Receitas</p><p class="font-serif text-2xl font-bold text-emerald-700">{{ $f($totais['receita']) }}</p></div><div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Despesas</p><p class="font-serif text-2xl font-bold text-red-600">{{ $f($totais['despesa']) }}</p></div><div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Resultado</p><p class="font-serif text-2xl font-bold text-navy">{{ $f($totais['receita'] - $totais['despesa']) }}</p></div></div>
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Fluxo de caixa — últimos 12 meses (realizado)</h2>
    @php($max = max(1, $fluxo->max(fn ($x) => max($x->receita, $x->despesa))))
    <div class="flex h-44 items-end gap-2">@foreach ($fluxo as $x)<div class="flex flex-1 flex-col items-center gap-1" title="{{ $x->mes }}: receitas {{ $f($x->receita) }} · despesas {{ $f($x->despesa) }}"><div class="flex h-36 w-full items-end gap-0.5"><div class="w-1/2 rounded-t bg-emerald-500" style="height:{{ $x->receita / $max * 100 }}%"></div><div class="w-1/2 rounded-t bg-red-400" style="height:{{ $x->despesa / $max * 100 }}%"></div></div><span class="text-[10px] text-slate-400">{{ substr($x->mes, 5) }}/{{ substr($x->mes, 2, 2) }}</span></div>@endforeach</div>
    <p class="mt-2 text-xs text-slate-400"><span class="text-emerald-600">■</span> receitas <span class="ml-2 text-red-500">■</span> despesas</p></section>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Por categoria</h2><ul class="text-sm">@foreach ($porCategoria as $c)<li class="flex justify-between border-b border-slate-100 py-1.5"><span>{{ $c->categoria }}</span><strong class="{{ $c->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">{{ $f($c->total) }}</strong></li>@endforeach</ul></section>
    <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2"><h2 class="mb-3 font-semibold text-navy">Lançamentos ({{ $linhas->count() }})</h2>
        <table class="w-full text-sm"><thead class="text-left text-xs uppercase text-slate-400"><tr><th class="py-1">Venc.</th><th>Descrição</th><th>Conta</th><th>Situação</th><th class="text-right">Valor</th></tr></thead><tbody>@foreach ($linhas as $l)<tr class="border-t border-slate-100"><td class="py-1.5">{{ date('d/m/Y', strtotime($l->data_vencimento)) }}</td><td>{{ $l->descricao }}</td><td>{{ $l->conta }}</td><td>{{ $l->status }}</td><td class="text-right {{ $l->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">{{ $f($l->valor) }}</td></tr>@endforeach</tbody></table></section>
</div>
@endsection
