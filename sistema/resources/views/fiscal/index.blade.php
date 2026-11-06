@extends('layouts.admin')
@section('title', 'Notas fiscais')
@section('conteudo')
@php($f = fn ($v) => 'R$ '.number_format($v, 2, ',', '.'))
@php($cor = ['emitida' => 'bg-emerald-100 text-emerald-700', 'cancelada' => 'bg-slate-200 text-slate-600', 'rejeitada' => 'bg-red-100 text-red-700', 'pendente' => 'bg-amber-100 text-amber-700'])
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-serif text-3xl font-semibold text-navy">Notas fiscais (NFS-e)</h1>
    <div class="flex gap-2"><a href="{{ route('fiscal.config') }}" class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy">Configuração fiscal</a><form method="POST" action="{{ route('fiscal.importar') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Importando…'">@csrf<input type="hidden" name="ambiente" value="1"><button class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy" title="Busca no portal nacional as notas já emitidas e cadastra os tomadores novos em Pessoas">Importar notas anteriores</button></form><a href="{{ route('fiscal.create') }}" class="rounded-full bg-gold-grad px-5 py-2 text-sm font-semibold text-navy-900">Emitir nota</a></div>
</div>
@if ($cfg->ambiente == 2)<p class="mt-3 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800">Ambiente de <strong>homologação</strong>: as notas emitidas não têm valor fiscal. <form method="POST" action="{{ route('fiscal.producao') }}" class="mt-2" onsubmit="return confirm('Passar para PRODUÇÃO? As próximas notas terão valor fiscal.')">@csrf<button class="rounded-full bg-navy px-5 py-1.5 text-xs font-semibold text-white">Mudar para produção</button></form></p>@endif
@if (! $cfg->certificado)<p class="mt-3 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">Certificado digital A1 ainda não enviado — <a href="{{ route('fiscal.config') }}" class="underline">configure para poder emitir</a>.</p>@endif
<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl bg-navy p-5 text-white"><p class="text-xs uppercase opacity-70">Emitido no mês</p><p class="mt-2 font-serif text-3xl font-bold text-gold-500">{{ $f($totais['mes']) }}</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Emitido no ano</p><p class="mt-2 font-serif text-3xl font-bold text-navy">{{ $f($totais['ano']) }}</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Notas emitidas</p><p class="mt-2 font-serif text-3xl font-bold text-navy">{{ $totais['qtd'] }}</p></div>
    <div class="rounded-2xl bg-white p-5"><p class="text-xs uppercase text-slate-400">Pendentes / rejeitadas</p><p class="mt-2 font-serif text-3xl font-bold text-gold-700">{{ $totais['pendentes'] }}</p></div>
</div>
<form method="GET" class="mt-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm">
    <label>Busca<input name="busca" value="{{ request('busca') }}" placeholder="Tomador, CPF/CNPJ, nº ou chave" class="mt-1 block w-64 rounded-xl border border-slate-300 px-3 py-2"></label>
    <label>Situação<select name="status" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"><option value="">Todas</option>@foreach (['emitida', 'pendente', 'rejeitada', 'cancelada'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
    <label>Competência<input type="month" name="mes" value="{{ request('mes') }}" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2"></label>
    <button class="rounded-xl bg-navy px-5 py-2 font-semibold text-white">Filtrar</button>
</form>
<section class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm"><thead class="border-b border-slate-200 text-xs uppercase text-slate-400"><tr><th class="w-16 p-3">Ações</th><th class="p-3">Nº NFS-e</th><th>DPS</th><th>Competência</th><th>Tomador</th><th class="text-right">Valor</th><th class="pl-4">Situação</th></tr></thead>
    <tbody>@forelse ($notas as $n)<tr class="border-b border-slate-100 hover:bg-slate-50"><td class="p-3"><x-acoes-lista><a href="{{ route('fiscal.show', $n->id) }}" class="font-semibold text-gold-700">Abrir</a><a href="{{ route('fiscal.create', ['copiar' => $n->id]) }}" class="font-semibold text-navy">Copiar</a></x-acoes-lista></td>
        <td class="p-3 font-semibold text-navy">{{ $n->numero_nfse ?: '—' }}</td><td>{{ $n->n_dps }}</td><td>{{ date('d/m/Y', strtotime($n->competencia)) }}</td>
        <td>{{ $n->tomador_nome ?: 'Não identificado' }}<span class="block text-xs text-slate-400">{{ $n->tomador_doc }}</span></td>
        <td class="text-right">{{ $f($n->valor) }}</td><td class="pl-4"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cor[$n->status] }}">{{ ucfirst($n->status) }}</span>@if ($n->ambiente == 2)<span class="ml-1 text-[10px] uppercase text-amber-600">homolog.</span>@endif</td>
        </tr>
    @empty<tr><td colspan="7" class="p-6 text-center text-slate-400">Nenhuma nota encontrada.</td></tr>@endforelse</tbody></table>
</section>
<div class="mt-4">{{ $notas->links() }}</div>
@if (auth()->user()->perfil === 'SUPERADMIN' && \Illuminate\Support\Facades\DB::table('nf_notas')->where('ambiente', 2)->exists())
<form method="POST" action="{{ route('fiscal.limpar') }}" class="mt-6" onsubmit="return confirm('Apagar TODAS as notas de homologação (teste)? As notas de produção não são afetadas.')">@csrf<button class="rounded-full border border-red-600 px-5 py-2 text-sm font-semibold text-red-700">Apagar notas de homologação (teste)</button></form>
@endif
@endsection
