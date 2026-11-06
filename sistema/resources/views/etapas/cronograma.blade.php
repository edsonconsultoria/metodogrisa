@extends('layouts.admin')
@section('title', 'Cronograma (grade)')
@section('conteudo')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="font-serif text-3xl font-semibold text-navy">Cronograma (grade)</h1><p class="text-slate-500">{{ $etapa->nome }}</p></div>
    <a href="{{ route('modulo.index', 'etapas') }}" class="rounded-full border border-slate-300 bg-white px-5 py-2 text-sm">Voltar às etapas</a>
</div>
<p class="mt-4 text-sm text-slate-500">Clique em uma aula para editar tema, professores, horários e vídeo.</p>
<div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
<table class="min-w-full text-sm">
    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="p-4">Data / horário</th>@foreach ($turmas as $turma)<th class="min-w-[15rem] p-4">{{ $turma->nome }}</th>@endforeach</tr></thead>
    <tbody class="divide-y divide-slate-200">
    @forelse ($aulas->groupBy(fn ($a) => $a->data.' '.substr((string) $a->inicio, 0, 5)) as $horario => $itens)
        <tr><th class="whitespace-nowrap p-4 text-left font-medium">{{ $itens->first()->data && $itens->first()->data !== '0000-00-00' ? date('d/m/Y', strtotime($itens->first()->data)) : 'Sem data' }}<span class="block text-xs text-slate-500">{{ substr((string) $itens->first()->inicio, 0, 5) }}</span></th>
        @foreach ($turmas as $turma)
            <td class="border-l border-slate-100 p-3 align-top">
                @forelse ($itens->where('turma', $turma->id) as $aula)
                    <a href="{{ route('modulo.edit', ['aulas', $aula->id, 'voltar' => request()->url()]) }}" class="mb-2 block rounded-xl border border-slate-200 p-3 hover:border-gold-600 hover:bg-amber-50">
                        <span class="block font-medium text-navy">{{ $aula->aula ?: 'Editar aula' }}</span>
                        <span class="block text-xs text-slate-500">{{ substr((string) $aula->inicio, 0, 5) }} – {{ substr((string) $aula->termino, 0, 5) }}</span>
                        <span class="block text-xs text-slate-500">{{ implode(', ', array_filter([$aula->prof1, $aula->prof2, $aula->prof3, $aula->prof4])) }}</span>
                    </a>
                @empty<span class="text-slate-300">—</span>@endforelse
            </td>
        @endforeach</tr>
    @empty<tr><td colspan="{{ $turmas->count() + 1 }}" class="p-8 text-center text-slate-400">Nenhuma aula cadastrada.</td></tr>@endforelse
    </tbody>
    <tfoot class="border-t border-slate-200"><tr><td class="p-4"></td>@foreach ($turmas as $turma)<td class="p-4"><a href="{{ route('modulo.create', ['aulas', 'etapa' => $etapa->id, 'turma' => $turma->id, 'voltar' => request()->url()]) }}" class="font-semibold text-gold-700">+ Adicionar aula</a></td>@endforeach</tr></tfoot>
</table>
</div>
@endsection
