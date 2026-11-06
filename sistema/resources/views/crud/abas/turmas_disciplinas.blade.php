<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Disciplinas da turma</span>
        <div class="flex gap-2"><form method="POST" action="{{ route('turmas.disciplinas', $id) }}">@csrf<button class="rounded-full border border-navy px-4 py-1.5 text-sm font-semibold text-navy" onclick="return confirm('Vincular todas as disciplinas que ainda não estão nesta turma?')">Vincular todas</button></form>
        <a href="{{ route('modulo.create', ['turmas_disciplinas', 'turma' => $id, 'voltar' => $voltarAba]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Adicionar</a></div></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Disciplina</th><th class="px-4 py-2">Carga horária</th><th class="px-4 py-2">Professor/Facilitador</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['disciplinas'] as $d)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['turmas_disciplinas', $d->id, 'voltar' => $voltarAba]) }}" class="font-semibold text-gold-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['turmas_disciplinas', $d->id]) }}" class="ml-2 inline" onsubmit="return confirm('Remover esta disciplina da turma?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Remover</button></form></x-acoes-lista></td><td class="px-4 py-2 font-medium">{{ $d->nome }}</td><td class="px-4 py-2">{{ $d->carga_horaria ? $d->carga_horaria.'h' : '—' }}</td><td class="px-4 py-2">{{ $d->professor ?: '—' }}</td>
                </tr>
        @empty<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Nenhuma disciplina vinculada a esta turma.</td></tr>@endforelse
        </tbody>
    </table>
</div>
