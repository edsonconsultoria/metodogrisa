<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Notas do aluno</span>
        <a href="{{ route('modulo.create', ['turmas_notas', 'aluno' => $l->aluno, 'turma' => $l->turma, 'voltar' => $voltarAba]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Nova nota</a></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Disciplina</th><th class="px-4 py-2">Turma</th><th class="px-4 py-2">Nota</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['notas'] as $n)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['turmas_notas', $n->id, 'voltar' => $voltarAba]) }}" class="font-semibold text-gold-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['turmas_notas', $n->id]) }}" class="ml-2 inline" onsubmit="return confirm('Excluir esta nota?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Excluir</button></form></x-acoes-lista></td><td class="px-4 py-2 font-medium">{{ $n->disciplina_nome }}</td><td class="px-4 py-2">{{ $n->turma_nome }}</td><td class="px-4 py-2">{{ number_format($n->nota, 2, ',', '.') }}</td>
                </tr>
        @empty<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Nenhuma nota registrada.</td></tr>@endforelse
        </tbody>
    </table>
</div>
