{{-- Tabela de aulas (cronograma) usada nas abas Aulas de Etapas e de Etapas por turma --}}
@php($novaAula = route('modulo.create', ['aulas', 'etapa' => $etapaId, 'turma' => $turmaId, 'voltar' => $voltarAba]))
<div class="mt-0 overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">{{ $titulo }}</span><a href="{{ $novaAula }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Adicionar aula</a></div>
    @if ($aulas->isEmpty())
        <p class="p-6 text-center text-sm text-slate-500">Nenhuma aula cadastrada.</p>
    @else
    <div class="overflow-x-auto"><table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">#</th><th class="px-4 py-2">Data</th><th class="px-4 py-2">Início</th><th class="px-4 py-2">Término</th>@if ($mostrarTurma)<th class="px-4 py-2">Turma</th>@endif<th class="px-4 py-2">Professores</th><th class="px-4 py-2">Aula</th><th class="px-4 py-2">Vídeo</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @foreach ($aulas as $i => $a)
            @php($passou = $a->data && $a->data !== '0000-00-00' && strtotime($a->data) < strtotime('today'))
            <tr class="{{ $passou ? 'bg-emerald-50' : '' }}"><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['aulas', $a->id, 'voltar' => $voltarAba]) }}" class="text-sm font-semibold text-gold-700 hover:underline">Editar</a></x-acoes-lista></td>
                <td class="px-4 py-2 text-xs text-slate-400">{{ $i + 1 }}</td>
                <td class="whitespace-nowrap px-4 py-2">{{ $a->data && $a->data !== '0000-00-00' ? date('d/m/Y', strtotime($a->data)) : '—' }}</td>
                <td class="px-4 py-2">{{ substr((string) $a->inicio, 0, 5) }}</td>
                <td class="px-4 py-2">{{ substr((string) $a->termino, 0, 5) }}</td>
                @if ($mostrarTurma)<td class="px-4 py-2 font-semibold">{{ $a->turma_nome ?? '—' }}</td>@endif
                <td class="px-4 py-2 text-xs">{{ implode(', ', array_filter([$a->prof1, $a->prof2, $a->prof3, $a->prof4])) ?: '—' }}</td>
                <td class="px-4 py-2 text-xs">{{ \Illuminate\Support\Str::limit($a->aula, 60) }}</td>
                <td class="px-4 py-2 text-xs">@if ($a->link_para_aula)<a href="{{ $a->link_para_aula }}" target="_blank" rel="noopener" class="text-navy underline">assistir</a>@elseif ($a->sem_video === '1')sem vídeo @else<span class="text-slate-400">—</span>@endif</td>

            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
