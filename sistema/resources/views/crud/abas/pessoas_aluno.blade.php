<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Matrículas</span>
        <a href="{{ route('modulo.create', ['alunos', 'aluno' => $id, 'voltar' => $voltarAba]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Nova matrícula</a></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Turma</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Tipo</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['matriculas'] as $a)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['alunos', $a->id, 'voltar' => $voltarAba]) }}" class="font-semibold text-gold-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['alunos', $a->id]) }}" class="ml-2 inline" onsubmit="return confirm('Remover esta matrícula?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Remover</button></form></x-acoes-lista></td><td class="px-4 py-2 font-medium">{{ $a->turma_nome }}</td><td class="px-4 py-2">{{ $a->status ?: '—' }}</td><td class="px-4 py-2">{{ $a->tipo ?: '—' }}</td>
                </tr>
        @empty<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Nenhuma matrícula encontrada para esta pessoa.</td></tr>@endforelse
        </tbody>
    </table>
</div>
