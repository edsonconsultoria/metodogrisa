<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    @if ($dados['turmas']->isEmpty())
        <p class="p-6 text-center text-sm text-slate-500">Nenhuma turma vinculada a esta etapa.</p>
    @else
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">#</th><th class="px-4 py-2">Turma</th><th class="px-4 py-2 text-center">Aulas nesta etapa</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @foreach ($dados['turmas'] as $i => $t)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.index', ['aulas', 'f_etapa' => $id, 'f_turma' => $t->id]) }}" class="text-sm font-semibold text-gold-700 hover:underline">Ver aulas</a></x-acoes-lista></td><td class="px-4 py-2 text-xs text-slate-400">{{ $i + 1 }}</td><td class="px-4 py-2 font-semibold">{{ $t->nome }}</td><td class="px-4 py-2 text-center"><span class="rounded-full bg-navy px-2.5 py-0.5 text-xs text-white">{{ $t->qtd_aulas }}</span></td>
                </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
