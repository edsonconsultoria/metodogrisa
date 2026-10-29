@extends('layouts.admin')
@section('title', 'Dashboard')
@section('conteudo')
@if (! $loja_instalada && auth()->user()->perfil === 'SUPERADMIN')
<div class="mb-6 rounded-2xl border border-gold-500/50 bg-gold-500/10 p-5">
    <h2 class="font-semibold text-navy">Loja e formulários do site ainda não instalados</h2>
    <p class="mt-1 text-sm text-slate-600">Para administrar produtos, pedidos e contatos do site metodogrisa.com.br, o sistema cria 4 tabelas novas (<code>site_produtos</code>, <code>site_pedidos</code>, <code>site_pedido_itens</code>, <code>site_contatos</code>) e importa o catálogo atual (39 produtos). Não altera nenhuma tabela existente.</p>
    <form method="POST" action="{{ route('site.instalar') }}" onsubmit="return confirm('Criar as tabelas da loja no banco de dados e importar o catálogo?')" class="mt-3">@csrf<button class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900 shadow">Instalar tabelas da loja</button></form>
</div>
@endif
<h1 class="font-serif text-3xl font-semibold text-navy">Olá, {{ auth()->user()->primeiroNome() }}!</h1>
<p class="text-slate-500">{{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</p>
@php
$cards = [
    ['Pessoas', $pessoas, route('modulo.index', 'pessoas'), 'bg-navy text-white'],
    ['Alunos ativos', $alunos, route('modulo.index', 'alunos'), 'bg-navy text-white'],
    ['Turmas em andamento', $turmas, route('modulo.index', 'turmas'), 'bg-navy text-white'],
    ['Aulas sem gravação', $sem_gravacao, route('modulo.index', ['aulas', 'f_sem_gravacao' => 1]), $sem_gravacao ? 'bg-gold-grad text-navy-900' : 'bg-navy text-white'],
    ['Provas hoje', $provas_abertas, route('modulo.index', 'provas'), 'bg-navy text-white'],
    ['Interessados (30 dias)', $interessados, route('modulo.index', 'interessados'), 'bg-navy text-white'],
];
@endphp
<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
    @foreach ($cards as [$t, $v, $url, $cls])<a href="{{ $url }}" class="rounded-2xl p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg {{ $cls }}"><p class="text-xs font-semibold uppercase tracking-wider opacity-75">{{ $t }}</p><p class="mt-2 font-serif text-4xl font-bold">{{ number_format($v, 0, ',', '.') }}</p></a>@endforeach
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 font-serif text-xl font-semibold text-navy">Próximas aulas</h2>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($proximas as $a)<li class="flex justify-between gap-3 py-2"><a href="{{ route('modulo.show', ['aulas', $a->id]) }}" class="truncate font-medium text-navy hover:underline">{{ $a->aula ?: 'Aula' }}</a><span class="flex-none text-slate-500">{{ date('d/m', strtotime($a->data)) }} {{ substr((string) $a->inicio, 0, 5) }} · {{ $a->turma }}</span></li>@empty<li class="py-3 text-slate-400">Nenhuma aula agendada.</li>@endforelse</ul>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-serif text-xl font-semibold text-navy">Financeiro vencido</h2><a href="{{ route('fin.dashboard') }}" class="text-sm font-semibold text-gold-700">Ver financeiro</a></div>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($vencidos as $v)<li class="flex justify-between gap-3 py-2"><span class="truncate">{{ $v->descricao }}</span><span class="flex-none {{ $v->tipo === 'receita' ? 'text-emerald-700' : 'text-red-600' }}">R$ {{ number_format($v->valor, 2, ',', '.') }} · {{ date('d/m', strtotime($v->data_vencimento)) }}</span></li>@empty<li class="py-3 text-slate-400">Nada vencido. 🎉</li>@endforelse</ul>
        @if ($venc_total > 5)<p class="mt-2 text-xs text-slate-400">+ {{ $venc_total - 5 }} lançamentos vencidos</p>@endif
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-serif text-xl font-semibold text-navy">Pedidos novos da loja <span class="text-sm text-gold-700">({{ $pedidos_total }})</span></h2><a href="{{ route('site.resumo') }}" class="text-sm font-semibold text-gold-700">Resumo da loja</a></div>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($pedidos_novos as $p)<li class="flex justify-between gap-3 py-2"><a href="{{ route('modulo.show', ['site_pedidos', $p->id]) }}" class="truncate font-medium text-navy hover:underline">#{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }} · {{ $p->nome }}</a><span class="flex-none">R$ {{ number_format($p->total, 2, ',', '.') }}</span></li>@empty<li class="py-3 text-slate-400">Nenhum pedido novo.</li>@endforelse</ul>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-serif text-xl font-semibold text-navy">Contatos do site <span class="text-sm text-gold-700">({{ $contatos_total }})</span></h2><a href="{{ route('modulo.index', ['site_contatos', 'f_status' => 'novo']) }}" class="text-sm font-semibold text-gold-700">Ver todos</a></div>
        <ul class="divide-y divide-slate-100 text-sm">@forelse ($contatos_novos as $c)<li class="flex justify-between gap-3 py-2"><a href="{{ route('modulo.show', ['site_contatos', $c->id]) }}" class="truncate font-medium text-navy hover:underline">{{ $c->nome }}</a><span class="flex-none text-slate-500">{{ ucfirst($c->tipo) }}</span></li>@empty<li class="py-3 text-slate-400">Nenhum contato novo.</li>@endforelse</ul>
    </section>
</div>
@endsection
