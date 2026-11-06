<div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3"><span class="font-semibold text-navy">Variáveis do modelo</span>
        <a href="{{ route('modulo.create', ['documentos_modelos_variaveis', 'modelo_id' => $id, 'voltar' => route('modulo.edit', ['documentos_modelos', $id])]) }}" class="rounded-full bg-gold-grad px-4 py-1.5 text-sm font-semibold text-navy-900">+ Nova variável</a></div>
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="w-16 px-4 py-2">Ações</th><th class="px-4 py-2">Variável</th><th class="px-4 py-2">Origem</th><th class="px-4 py-2">Valor / consulta</th><th class="px-4 py-2">Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($dados['variaveis'] ?? [] as $v)
            <tr><td class="px-4 py-2"><x-acoes-lista><a href="{{ route('modulo.edit', ['documentos_modelos_variaveis', $v->id, 'voltar' => route('modulo.edit', ['documentos_modelos', $id])]) }}" class="font-semibold text-gold-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('modulo.destroy', ['documentos_modelos_variaveis', $v->id]) }}" class="ml-2 inline" onsubmit="return confirm('Excluir esta variável?')">@csrf @method('DELETE')<button class="text-red-500 hover:underline">Excluir</button></form></x-acoes-lista></td><td class="px-4 py-2 font-mono text-xs">{{ $v->variavel }}</td><td class="px-4 py-2">{{ $v->origem }}</td><td class="px-4 py-2 text-xs">{{ \Illuminate\Support\Str::limit((string) $v->valor, 70) }}</td><td class="px-4 py-2">{{ $v->ativo ? 'Ativa' : 'Inativa' }}</td>
                </tr>
        @empty<tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Nenhuma variável cadastrada.</td></tr>@endforelse
        </tbody>
    </table>
</div>
