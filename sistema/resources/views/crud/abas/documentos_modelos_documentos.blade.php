<div class="overflow-hidden rounded-b-2xl rounded-tr-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Documentos gerados com este modelo</span>
        <a href="{{ route('docs.gerar', ['modelo' => $id]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Gerar documento</a></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">ID</th><th class="px-4 py-2">Título</th><th class="px-4 py-2">Pessoa</th><th class="px-4 py-2">Data de geração</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['gerados'] as $g)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('docs.baixar', $g->id) }}" class="font-semibold text-gold-700 hover:underline">Baixar</a></x-acoes-lista></td><td class="px-4 py-2 text-xs text-slate-400">{{ $g->id }}</td><td class="px-4 py-2 font-medium">{{ $g->titulo }}</td><td class="px-4 py-2">{{ $g->pessoa ?: '—' }}</td><td class="px-4 py-2">{{ $g->created_at ? date('d/m/Y H:i', strtotime($g->created_at)) : '—' }}</td>
                </tr>
        @empty<tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Nenhum documento gerado para este modelo.</td></tr>@endforelse
        </tbody>
    </table>
</div>
