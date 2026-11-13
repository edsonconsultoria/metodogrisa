@extends('layouts.admin')
@section('title', 'Backup')
@section('conteudo')
@php
    $cor = $dias === null || $dias > 30 ? 'red' : ($dias > 7 ? 'amber' : 'emerald');
    $classes = ['red' => 'bg-red-50 text-red-700 border-red-200', 'amber' => 'bg-amber-50 text-amber-800 border-amber-200', 'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200'][$cor];
    $texto = $dias === null ? 'Nenhum backup realizado' : ($dias === 0 ? 'hoje' : 'há '.$dias.' '.($dias === 1 ? 'dia' : 'dias'));
@endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-serif text-3xl font-semibold text-navy">Backup do banco de dados</h1>
    <form method="POST" action="{{ route('backup.gerar') }}" x-data="{ gerando: false }" @submit="gerando = true">@csrf
        <button :disabled="gerando" class="rounded-full bg-gold-grad px-6 py-2.5 text-sm font-semibold text-navy-900 shadow disabled:opacity-50"><span x-show="!gerando">Gerar novo backup</span><span x-show="gerando" x-cloak>Gerando… aguarde</span></button>
    </form>
</div>
<p class="mt-2 max-w-2xl text-sm text-slate-600">Gera um arquivo com a estrutura e todos os dados do banco (alunos, financeiro, provas, loja). Cada backup pode ser baixado <strong>uma única vez</strong>: após o download o arquivo é apagado do servidor. Guarde-o em local seguro, pois contém dados pessoais.</p>

<div class="mt-5 rounded-2xl border px-5 py-4 {{ $classes }}">
    <p class="text-xs uppercase tracking-wider opacity-70">Último backup</p>
    <p class="font-serif text-2xl font-bold">{{ $dias === null ? $texto : 'Último backup: '.$texto }}</p>
</div>

<div class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-400"><tr><th class="p-3">Data/hora</th><th>Tamanho</th><th>Tabelas</th><th>Linhas</th><th>Usuário</th><th>Status</th><th class="p-3 text-right">Ações</th></tr></thead>
    <tbody>
    @forelse ($lista as $b)
        @php $st = $b['status'] ?? 'disponivel'; @endphp
        <tr class="border-t border-slate-100">
            <td class="p-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($b['criado_em'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
            <td class="whitespace-nowrap">{{ \App\Services\BackupService::tamanhoLegivel((int) ($b['tamanho'] ?? 0)) }}</td>
            <td>{{ $b['tabelas'] ?? '-' }}</td>
            <td>{{ number_format((int) ($b['linhas'] ?? 0), 0, ',', '.') }}</td>
            <td>{{ $b['usuario'] ?? '-' }}</td>
            <td class="whitespace-nowrap">
                @if ($st === 'disponivel')<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Disponível</span>
                @elseif ($st === 'baixado')<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Baixado</span>@if (! empty($b['baixado_em']))<span class="block text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($b['baixado_em'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</span>@endif
                @else<span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">Removido</span>@endif
            </td>
            <td class="p-3 text-right whitespace-nowrap">
                @if ($st === 'disponivel')
                    <form method="POST" action="{{ route('backup.baixar', $b['id']) }}" class="inline">@csrf<button class="rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white hover:opacity-90">Baixar</button></form>
                    <form method="POST" action="{{ route('backup.excluir', $b['id']) }}" class="inline" onsubmit="return confirm('Excluir este backup do servidor? Esta ação não pode ser desfeita.')">@csrf<button class="ml-1 rounded-full border border-red-300 px-4 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Excluir</button></form>
                @else<span class="text-xs text-slate-400">—</span>@endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-slate-400">Nenhum backup registrado ainda.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
