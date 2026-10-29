@extends('layouts.admin')
@section('title', 'Resumo da loja')
@section('conteudo')
@php($f = fn ($v) => 'R$ '.number_format($v, 2, ',', '.'))
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="font-serif text-3xl font-semibold text-navy">Resumo da loja</h1><a href="{{ config('sistema.site_url') }}/loja" target="_blank" rel="noopener" class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy">Abrir loja ↗</a></div>
<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl bg-navy p-5 text-white"><p class="text-xs uppercase opacity-70">Faturado (pago/enviado/entregue)</p><p class="mt-2 font-serif text-3xl font-bold text-gold-500">{{ $f($faturado) }}</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Aguardando pagamento</p><p class="mt-2 font-serif text-3xl font-bold text-gold-700">{{ $f($aberto) }}</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Produtos ativos</p><p class="mt-2 font-serif text-3xl font-bold text-navy">{{ $produtos['ativos'] }}</p><p class="text-xs text-slate-400">{{ $produtos['inativos'] }} inativos · {{ $produtos['esgotados'] }} esgotados</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Contatos novos</p><p class="mt-2 font-serif text-3xl font-bold text-navy">{{ $contatos->sum() }}</p><p class="text-xs text-slate-400">@foreach ($contatos as $t => $n){{ $n }} {{ $t }} @endforeach</p></div>
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Pedidos por status</h2>
        @foreach (['novo' => 'Novos', 'pago' => 'Pagos', 'enviado' => 'Enviados', 'entregue' => 'Entregues', 'cancelado' => 'Cancelados'] as $s => $t)<a href="{{ route('modulo.index', ['site_pedidos', 'f_status' => $s]) }}" class="flex justify-between border-b border-slate-100 py-2 text-sm hover:text-gold-700"><span>{{ $t }}</span><span><strong>{{ $porStatus[$s]->n ?? 0 }}</strong> <span class="text-slate-400">· {{ $f($porStatus[$s]->t ?? 0) }}</span></span></a>@endforeach</section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold text-navy">Mais vendidos</h2>
        @forelse ($maisVendidos as $p)<div class="flex justify-between border-b border-slate-100 py-2 text-sm"><span class="truncate">{{ \Illuminate\Support\Str::title(mb_strtolower($p->nome)) }}</span><span><strong>{{ $p->qtd }}</strong> un. <span class="text-slate-400">· {{ $f($p->total) }}</span></span></div>@empty<p class="text-sm text-slate-400">Sem vendas ainda.</p>@endforelse</section>
</div>
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5"><div class="mb-3 flex justify-between"><h2 class="font-semibold text-navy">Pedidos recentes</h2><a href="{{ route('modulo.index', 'site_pedidos') }}" class="text-sm font-semibold text-gold-700">Todos</a></div>
    @foreach ($recentes as $p)<a href="{{ route('modulo.show', ['site_pedidos', $p->id]) }}" class="flex justify-between border-b border-slate-100 py-2 text-sm hover:text-gold-700"><span>#{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }} · {{ $p->nome }} <span class="text-xs text-slate-400">{{ date('d/m/Y H:i', strtotime($p->created_at)) }}</span></span><span>{{ $f($p->total) }} · <em>{{ $p->status }}</em></span></a>@endforeach</section>
@endsection
