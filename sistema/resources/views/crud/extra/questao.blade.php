<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="font-semibold text-navy">Alternativas</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($x['opcoes'] as $o)
            <li class="flex items-start gap-2 rounded-xl border {{ $o->correta ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200' }} p-2">
                <span class="flex-1 conteudo-rico">{!! \App\Support\Html::limpo($o->resposta) !!}</span>
                <form method="POST" action="{{ route('questoes.correta', $o->id) }}">@csrf<button class="text-xs {{ $o->correta ? 'text-emerald-700' : 'text-slate-400' }}" title="Marcar como correta">{{ $o->correta ? '✔ correta' : 'marcar' }}</button></form>
                <form method="POST" action="{{ route('modulo.destroy', ['questoes_opcoes', $o->id]) }}" onsubmit="return confirm('Excluir alternativa?')">@csrf @method('DELETE')<button class="text-xs text-red-500">×</button></form>
            </li>
        @empty<li class="text-slate-400">Sem alternativas.</li>@endforelse
    </ul>
    <form method="POST" action="{{ route('questoes.opcao', $l->id) }}" class="mt-3 space-y-2">@csrf
        <textarea name="resposta" rows="2" required placeholder="Nova alternativa…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="correta" value="1"> É a correta</label>
        <button class="rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white">Adicionar alternativa</button>
    </form>
</section>
