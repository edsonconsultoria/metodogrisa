@extends('layouts.base')
@section('title', $prova->tipo)
@section('corpo')
@php($total = count($questoes))
@php($provaId = $simulacao ? $prova->id : $prova->prova)
<body class="min-h-screen bg-slate-50 font-sans text-ink antialiased" x-data="prova({{ $total }}, {{ $fim ? $fim * 1000 : 'null' }}, {{ json_encode($respostas) }})" x-init="iniciar()">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white shadow-sm">
    <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-3">
        <div class="min-w-0">
            <p class="truncate font-serif text-lg font-semibold text-navy">{{ $prova->tipo }}@if ($simulacao) <span class="ml-1 rounded bg-gold-500/30 px-2 py-0.5 font-sans text-[10px] uppercase text-gold-700">Teste</span>@endif</p>
            <p class="text-xs text-slate-500">Início: {{ $inicioSessao }} · <span x-text="atual + 1"></span> de {{ $total }}</p>
        </div>
        <div class="text-right">
            <p class="font-mono text-xl font-bold text-red-600" x-text="restante" x-show="fimMs"></p>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400" x-text="fimMs ? 'Tempo restante' : 'Sem limite de tempo'"></p>
        </div>
    </div>
    <div class="h-1.5 bg-slate-100"><div class="h-full bg-gold-grad transition-all" :style="`width:${(respondidas() / {{ max($total, 1) }}) * 100}%`"></div></div>
</header>

<form id="formProva" method="POST" action="{{ route('provas.finalizar') }}" class="mx-auto max-w-4xl px-4 py-8" @submit="enviando = true">
    @csrf
    @if ($simulacao)<input type="hidden" name="prova_id" value="{{ $prova->id }}">@else<input type="hidden" name="pa_id" value="{{ $pa }}">@endif

    @forelse ($questoes as $i => $q)
        <section x-show="atual === {{ $i }}" x-cloak class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-widest text-gold-700">Questão {{ $i + 1 }}</p>
            <div class="conteudo-rico mt-3 text-lg leading-relaxed">{!! \App\Support\Html::limpo($q['enunciado']) !!}</div>
            <div class="mt-6 space-y-3">
                @foreach ($q['opcoes'] as $j => $o)
                    <label class="flex cursor-pointer items-start gap-4 rounded-2xl border-2 p-4 transition" :class="marcada[{{ $q['id'] }}] == {{ $o['id'] }} ? 'border-gold-600 bg-gold-500/10' : 'border-slate-200 hover:border-gold-500/60'">
                        <input type="radio" class="sr-only" name="respostas[{{ $q['id'] }}]" value="{{ $o['id'] }}" @checked(($respostas[$q['id']] ?? null) == $o['id']) @change="marcar({{ $q['id'] }}, {{ $o['id'] }})">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-sm font-bold" :class="marcada[{{ $q['id'] }}] == {{ $o['id'] }} ? 'bg-gold-grad text-navy-900' : 'bg-slate-100 text-slate-500'">{{ chr(65 + $j) }}</span>
                        <span class="conteudo-rico pt-1">{!! \App\Support\Html::limpo($o['resposta']) !!}</span>
                    </label>
                @endforeach
            </div>
            <p x-show="aviso" x-text="aviso" class="mt-4 text-sm text-red-600"></p>
        </section>
    @empty
        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Esta prova ainda não possui questões.</p>
    @endforelse

    <div class="mt-6 flex items-center justify-between gap-3">
        <button type="button" @click="atual = Math.max(0, atual - 1)" :disabled="atual === 0" class="rounded-full border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-navy disabled:invisible">← Anterior</button>
        <div class="hidden flex-wrap justify-center gap-1.5 sm:flex">
            @for ($i = 0; $i < $total; $i++)<button type="button" @click="atual = {{ $i }}" class="h-8 w-8 rounded-full text-xs font-bold" :class="atual === {{ $i }} ? 'bg-navy text-white' : (marcada[ids[{{ $i }}]] ? 'bg-gold-500 text-navy-900' : 'bg-slate-200 text-slate-500')">{{ $i + 1 }}</button>@endfor
        </div>
        <template x-if="atual < {{ $total - 1 }}"><button type="button" @click="atual++" class="rounded-full bg-navy px-8 py-3 text-sm font-semibold text-white">Próxima →</button></template>
        <template x-if="atual >= {{ $total - 1 }}"><button type="button" @click="confirmar()" :disabled="enviando" class="rounded-full bg-emerald-600 px-8 py-3 text-sm font-semibold text-white disabled:opacity-60">Finalizar prova</button></template>
    </div>
</form>

<script>
const IDS = @json(array_column($questoes, 'id'));
function prova(total, fimMs, salvas) {
    return {
        atual: 0, enviando: false, aviso: '', restante: '--:--:--', fimMs, ids: IDS, marcada: Object.assign({}, salvas),
        respondidas() { return Object.values(this.marcada).filter(Boolean).length; },
        iniciar() {
            if (this.fimMs) { this.tick(); setInterval(() => this.tick(), 1000); }
            window.addEventListener('beforeunload', e => { if (!this.enviando && this.respondidas() < total) { e.preventDefault(); e.returnValue = ''; } });
        },
        tick() {
            const ms = this.fimMs - Date.now();
            if (ms <= 0) { this.restante = '00:00:00'; if (!this.enviando) { this.enviando = true; document.getElementById('formProva').submit(); } return; }
            const s = Math.floor(ms / 1000), p = n => String(n).padStart(2, '0');
            this.restante = `${p(Math.floor(s / 3600))}:${p(Math.floor(s % 3600 / 60))}:${p(s % 60)}`;
        },
        async marcar(q, o) {
            this.marcada[q] = o; this.aviso = '';
            try {
                const r = await fetch(@json(route('provas.responder')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ prova_id: {{ $provaId }}, questao_id: q, resposta_id: o }) });
                if (!r.ok) { const j = await r.json().catch(() => ({})); this.aviso = j.mensagem || 'Não foi possível salvar esta resposta automaticamente.'; }
            } catch (e) { this.aviso = 'Sem conexão: sua resposta será enviada ao finalizar a prova.'; }
        },
        confirmar() {
            const faltam = total - this.respondidas();
            if (faltam > 0 && !confirm(`Você ainda tem ${faltam} questão(ões) sem resposta. Deseja finalizar mesmo assim?`)) return;
            if (faltam === 0 && !confirm('Deseja finalizar a prova? Não será possível alterar as respostas.')) return;
            this.enviando = true; document.getElementById('formProva').submit();
        },
    };
}
</script>
</body>
@endsection
