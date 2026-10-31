@extends('layouts.admin')
@section('title', 'NFS-e')
@section('conteudo')
@php($f = fn ($v) => 'R$ '.number_format($v, 2, ',', '.'))
@php($cor = ['emitida' => 'bg-emerald-100 text-emerald-700', 'cancelada' => 'bg-slate-200 text-slate-600', 'rejeitada' => 'bg-red-100 text-red-700', 'pendente' => 'bg-amber-100 text-amber-700'])
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-serif text-3xl font-semibold text-navy">{{ $n->numero_nfse ? 'NFS-e nº '.$n->numero_nfse : 'DPS nº '.$n->n_dps }} <span class="ml-2 rounded-full px-3 py-1 align-middle text-xs font-semibold {{ $cor[$n->status] }}">{{ ucfirst($n->status) }}</span></h1>
    <a href="{{ route('fiscal.index') }}" class="text-sm text-navy underline">← Todas as notas</a>
</div>
<div class="mt-5 grid gap-6 lg:grid-cols-3">
    <section class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 text-sm lg:col-span-2">
        <h2 class="font-semibold text-navy">Dados</h2>
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
            <div><dt class="text-xs uppercase text-slate-400">Tomador</dt><dd>{{ $n->tomador_nome ?: 'Não identificado' }} {{ $n->tomador_doc }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-400">Valor</dt><dd class="font-semibold">{{ $f($n->valor) }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-400">Competência</dt><dd>{{ date('d/m/Y', strtotime($n->competencia)) }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-400">Emissão</dt><dd>{{ $n->dh_emissao ? date('d/m/Y H:i:s', strtotime($n->dh_emissao)) : '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-400">Série / DPS</dt><dd>{{ $n->serie }} / {{ $n->n_dps }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-400">Ambiente</dt><dd>{{ $n->ambiente == 1 ? 'Produção' : 'Homologação' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-400">Serviço ({{ $n->c_trib_nac }})</dt><dd>{{ $n->descricao }}</dd></div>
            @if ($n->chave_acesso)<div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-400">Chave de acesso</dt><dd class="break-all font-mono text-xs">{{ $n->chave_acesso }}</dd></div>@endif
            @if ($n->retorno)<div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-400">Retorno do Sefin Nacional</dt><dd class="rounded-lg bg-slate-50 p-2 text-xs">{{ $n->retorno }}</dd></div>@endif
            @if ($n->status === 'cancelada')<div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-400">Cancelamento</dt><dd>{{ date('d/m/Y H:i', strtotime($n->cancelada_em)) }} — {{ $n->cancel_motivo }}</dd></div>@endif
        </dl>
    </section>
    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 text-sm">
        <h2 class="font-semibold text-navy">Ações</h2>
        @if ($n->status === 'emitida' || $n->status === 'cancelada')
            <a href="{{ route('fiscal.danfse', $n->id) }}" target="_blank" class="block rounded-full bg-gold-grad px-5 py-2 text-center font-semibold text-navy-900">Abrir DANFSe (PDF)</a>
            <a href="{{ route('fiscal.danfse', [$n->id, 'local' => 1]) }}" target="_blank" class="block text-center text-navy underline">DANFSe gerado pelo sistema</a>
        @endif
        <a href="{{ route('fiscal.create', ['copiar' => $n->id]) }}" class="block rounded-full border border-navy px-5 py-2 text-center font-semibold text-navy">Copiar nota (nova emissão)</a>
        @if ($n->xml_nfse)<a href="{{ route('fiscal.xml', [$n->id, 'tipo' => 'nfse']) }}" class="block text-navy underline">Baixar XML da NFS-e</a>@endif
        <a href="{{ route('fiscal.xml', $n->id) }}" class="block text-navy underline">Baixar XML da DPS (enviado)</a>
        @if ($n->status !== 'cancelada')
            <form method="POST" action="{{ route('fiscal.reconsultar', $n->id) }}">@csrf<button class="w-full rounded-full border border-navy px-5 py-2 font-semibold text-navy">Reconsultar no Sefin Nacional</button></form>
        @endif
        @if ($n->status === 'emitida')
            <form method="POST" action="{{ route('fiscal.cancelar', $n->id) }}" class="space-y-2 border-t border-slate-200 pt-3" onsubmit="return confirm('Cancelar esta NFS-e? A operação é registrada na Receita e não pode ser desfeita.')">@csrf
                <p class="font-semibold text-red-700">Cancelar nota</p>
                <select name="codigo" class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="1">Erro na emissão</option><option value="2">Serviço não prestado</option><option value="9">Outros</option></select>
                <textarea name="motivo" rows="2" minlength="15" required placeholder="Justificativa (mín. 15 caracteres)" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                <button class="w-full rounded-full border border-red-600 px-5 py-2 font-semibold text-red-700">Cancelar NFS-e</button>
            </form>
        @endif
    </section>
</div>
@endsection
