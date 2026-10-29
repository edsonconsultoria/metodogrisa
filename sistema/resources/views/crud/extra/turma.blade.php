<section class="rounded-2xl border border-slate-200 bg-white p-5" x-data="{ aberto: false }">
    <div class="flex items-center justify-between"><h2 class="font-semibold text-navy">Alunos da turma ({{ $x['alunos']->count() }})</h2><button type="button" @click="aberto = !aberto" class="text-sm font-semibold text-gold-700">+ Vincular</button></div>
    <form x-show="aberto" x-cloak method="POST" action="{{ route('turmas.vincular', $l->id) }}" class="mt-3 space-y-2 rounded-xl bg-slate-50 p-3" x-data="{ itens: [], texto: '', lista: [] }">
        @csrf
        <input x-model="texto" @input.debounce.300ms="fetch(@js(url('/m/pessoas/opcoes')) + '?q=' + encodeURIComponent(texto)).then(r => r.json()).then(d => itens = d)" placeholder="Buscar pessoa para vincular…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <ul class="max-h-40 overflow-auto text-sm"><template x-for="i in itens" :key="i.id"><li><button type="button" @click="if (!lista.find(x => x.id == i.id)) lista.push(i)" class="w-full rounded px-2 py-1 text-left hover:bg-white" x-text="i.texto"></button></li></template></ul>
        <template x-for="p in lista" :key="p.id"><div class="flex items-center justify-between rounded bg-white px-2 py-1 text-xs"><input type="hidden" name="pessoas[]" :value="p.id"><span x-text="p.texto"></span><button type="button" @click="lista = lista.filter(x => x.id != p.id)" class="text-red-500">×</button></div></template>
        <button x-show="lista.length" class="rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white">Vincular selecionados</button>
    </form>
    <ul class="mt-3 divide-y divide-slate-100 text-sm">
        @forelse ($x['alunos'] as $a)
            <li class="flex items-center justify-between gap-2 py-2"><div class="min-w-0"><a href="{{ route('modulo.show', ['pessoas', $a->pessoa]) }}" class="block truncate font-medium text-navy hover:underline">{{ $a->nome }}</a><span class="text-xs text-slate-400">{{ $a->status ?: 'Sem status' }} · {{ $a->fone_1 }}</span></div>
                <div class="flex flex-none gap-2 text-xs"><a href="{{ route('modulo.edit', ['alunos', $a->vinculo]) }}" class="text-navy underline">editar</a>
                <form method="POST" action="{{ route('modulo.destroy', ['alunos', $a->vinculo]) }}" onsubmit="return confirm('Remover o aluno desta turma?')">@csrf @method('DELETE')<button class="text-red-500">remover</button></form></div></li>
        @empty<li class="py-3 text-slate-400">Nenhum aluno vinculado.</li>@endforelse
    </ul>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <div class="flex items-center justify-between"><h2 class="font-semibold text-navy">Disciplinas</h2>
        <form method="POST" action="{{ route('turmas.disciplinas', $l->id) }}">@csrf<button class="text-sm font-semibold text-gold-700" onclick="return confirm('Vincular todas as disciplinas que ainda não estão nesta turma?')">+ Todas</button></form></div>
    <ul class="mt-2 text-sm text-slate-600">@forelse ($x['disciplinas'] as $d)<li class="py-1">{{ $d->nome }} <span class="text-xs text-slate-400">{{ $d->carga_horaria }}h</span></li>@empty<li class="text-slate-400">Nenhuma.</li>@endforelse</ul>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="font-semibold text-navy">Atalhos</h2>
    <div class="mt-2 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('modulo.index', ['aulas', 'f_turma' => $l->id]) }}" class="rounded-full border border-navy px-3 py-1 text-navy">Aulas ({{ $x['aulas'] }})</a>
        <a href="{{ route('modulo.index', ['provas', 'f_turma' => $l->id]) }}" class="rounded-full border border-navy px-3 py-1 text-navy">Provas ({{ $x['provas']->count() }})</a>
        <a href="{{ route('modulo.index', ['etapas_turmas', 'f_turma' => $l->id]) }}" class="rounded-full border border-navy px-3 py-1 text-navy">Etapas</a>
    </div>
</section>
