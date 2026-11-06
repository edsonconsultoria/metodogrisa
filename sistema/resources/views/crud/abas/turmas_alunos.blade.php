<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white" x-data="{ aberto: false }">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Alunos da turma</span>
        <button type="button" @click="aberto = !aberto" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Vincular alunos</button></div>
    <form x-show="aberto" x-cloak method="POST" action="{{ route('turmas.vincular', $id) }}" class="space-y-2 border-b border-slate-200 bg-slate-50 p-4" x-data="{ itens: [], texto: '', lista: [] }">
        @csrf
        <input x-model="texto" @input.debounce.300ms="fetch(@js(url('/m/pessoas/opcoes')) + '?q=' + encodeURIComponent(texto)).then(r => r.json()).then(d => itens = d)" placeholder="Buscar pessoa para vincular…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <ul class="max-h-40 overflow-auto text-sm"><template x-for="i in itens" :key="i.id"><li><button type="button" @click="if (!lista.find(x => x.id == i.id)) lista.push(i)" class="w-full rounded px-2 py-1 text-left hover:bg-white" x-text="i.texto"></button></li></template></ul>
        <template x-for="p in lista" :key="p.id"><div class="flex items-center justify-between rounded bg-white px-2 py-1 text-xs"><input type="hidden" name="pessoas[]" :value="p.id"><span x-text="p.texto"></span><button type="button" @click="lista = lista.filter(x => x.id != p.id)" class="text-red-500">×</button></div></template>
        <button x-show="lista.length" class="rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white">Vincular selecionados</button>
    </form>
    <div class="overflow-x-auto"><table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Nome</th><th class="px-4 py-2">Status</th><th class="px-4 py-2 text-center">Cert. MG</th><th class="px-4 py-2 text-center">Cert. Uni.</th><th class="px-4 py-2">Contato</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['alunos'] as $a)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['alunos', $a->vinculo, 'voltar' => $voltarAba]) }}" class="font-semibold text-gold-700 hover:underline">Editar vínculo</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['alunos', $a->vinculo]) }}" class="ml-2 inline" onsubmit="return confirm('Remover o aluno desta turma?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Remover</button></form></x-acoes-lista></td><td class="px-4 py-2 font-medium"><a href="{{ route('modulo.edit', ['pessoas', $a->pessoa]) }}" class="text-navy hover:underline">{{ $a->nome }}</a></td><td class="px-4 py-2 text-xs">{{ $a->status ?: '—' }}{{ $a->tipo ? ' · '.$a->tipo : '' }}</td>
                <td class="px-4 py-2 text-center">{{ $a->emitido_cert_metodo_grisa ? '✓' : '—' }}</td><td class="px-4 py-2 text-center">{{ $a->emitido_cert_universidade ? '✓' : '—' }}</td>
                <td class="px-4 py-2 text-xs">{{ $a->fone_1 }}<br>{{ $a->email }}</td>
                </tr>
        @empty<tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Nenhum aluno vinculado a esta turma.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
