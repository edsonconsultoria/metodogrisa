<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Etapas da turma</span>
        <a href="{{ route('modulo.create', ['etapas_turmas', 'turma' => $id, 'voltar' => $voltarAba]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Adicionar etapa</a></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Etapa (modelo)</th><th class="px-4 py-2">Nome na turma</th><th class="px-4 py-2">Link EAD</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['etapas'] as $e)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['etapas_turmas', $e->id, 'voltar' => $voltarAba]) }}" class="font-semibold text-gold-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['etapas_turmas', $e->id]) }}" class="ml-2 inline" onsubmit="return confirm('Remover esta etapa da turma?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Remover</button></form></x-acoes-lista></td><td class="px-4 py-2 font-medium">{{ $e->etapa_nome ?: '#'.$e->etapa }}</td><td class="px-4 py-2">{{ $e->etapa_da_turma }}</td>
                <td class="px-4 py-2 text-xs">@if ($e->link_ead)<a href="{{ $e->link_ead }}" target="_blank" rel="noopener" class="text-navy underline">abrir</a>@else<span class="text-slate-400">—</span>@endif</td>
                </tr>
        @empty<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Nenhuma etapa vinculada a esta turma.</td></tr>@endforelse
        </tbody>
    </table>
</div>
