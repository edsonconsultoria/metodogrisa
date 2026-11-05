@extends('layouts.app')
@section('title', 'Resultado')
@section('conteudo')
<a href="{{ route('provas.index') }}" class="text-sm text-gold-700 hover:underline">← Voltar às provas</a>
<section class="mt-4 rounded-3xl bg-navy-900 p-8 text-center text-white shadow-xl">
    <p class="text-xs uppercase tracking-[0.3em] text-gold-500">{{ $prova->tipo }}@if ($simulado) · teste @endif</p>
    <p class="mt-3 font-serif text-7xl font-bold text-gold-500">{{ number_format($nota, 2, ',', '.') }}</p>
    <p class="mt-1 text-white/70">Nota final</p>
    <div class="mt-6 flex justify-center gap-10">
        <div><p class="text-2xl font-semibold">{{ $acertos }} / {{ $total }}</p><p class="text-xs uppercase tracking-wider text-white/50">Acertos</p></div>
        <div><p class="text-2xl font-semibold">{{ $total ? round($acertos / $total * 100) : 0 }}%</p><p class="text-xs uppercase tracking-wider text-white/50">Desempenho</p></div>
    </div>
    @if ($simulado)<a href="{{ route('provas.teste', ['prova' => $prova->id, 'reiniciar' => 1]) }}" class="mt-6 inline-block rounded-full border border-gold-500 px-6 py-2 text-sm font-semibold text-gold-500">Refazer teste</a>@endif
</section>

<section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
    <h2 class="mb-4 text-center text-xs font-bold uppercase tracking-widest text-slate-500">Mapa de respostas</h2>
    <div class="flex flex-wrap justify-center gap-2">
        @foreach ($questoes as $i => $q)
            @php($cor = $q['escolhida'] ? ($correcao ? ($q['acertou'] ? 'bg-emerald-600' : 'bg-red-600') : 'bg-navy') : 'bg-slate-400')
            <a href="#q{{ $i }}" class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold text-white {{ $cor }}">{{ $i + 1 }}</a>
        @endforeach
    </div>
</section>

<h2 class="mb-4 mt-10 font-serif text-2xl font-semibold text-navy">Revisão das questões</h2>
@foreach ($questoes as $i => $q)
    <article id="q{{ $i }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex items-center justify-between"><p class="font-semibold text-navy">Questão {{ $i + 1 }}</p>
            @if ($correcao)<span class="rounded-full px-3 py-1 text-xs font-semibold {{ $q['acertou'] ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ $q['acertou'] ? 'Você acertou' : 'Você errou' }}</span>
            @else<span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500">Correção disponível às {{ substr($prova->termino, 0, 5) }}</span>@endif</div>
        <div class="conteudo-rico mt-4 rounded-xl bg-slate-50 p-4">{!! \App\Support\Html::limpo($q['enunciado']) !!}</div>
        <div class="mt-4 space-y-2">
            @foreach ($q['opcoes'] as $j => $o)
                @php($esc = $q['escolhida'] == $o['id'])
                @php($cls = $correcao && $o['correta'] ? 'border-emerald-500 bg-emerald-50' : ($correcao && $esc ? 'border-red-500 bg-red-50' : ($esc ? 'border-navy bg-navy/5' : 'border-slate-200')))
                <div class="flex items-start gap-3 rounded-xl border-2 p-3 {{ $cls }}">
                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-white text-xs font-bold text-navy shadow">{{ chr(65 + $j) }}</span>
                    <div class="conteudo-rico flex-1 text-sm">{!! \App\Support\Html::limpo($o['resposta']) !!}</div>
                    @if ($esc)<span class="rounded-full border border-navy px-2 py-0.5 text-[10px] font-semibold text-navy">Sua escolha</span>@endif
                    @if ($correcao && $o['correta'])<span class="text-emerald-600">✔</span>@endif
                </div>
            @endforeach
        </div>
    </article>
@endforeach
@endsection
