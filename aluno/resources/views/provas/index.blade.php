@extends('layouts.app')
@section('title', 'Provas')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">{{ $simulacao ? 'Testar provas' : 'Minhas provas' }}</h1>
<p class="mt-1 text-slate-500">{{ $simulacao ? 'Modo administrador: o teste não grava respostas nem notas no banco.' : 'Acesse e realize as provas agendadas para a sua turma.' }}</p>
@if ($errors->has('prova'))<div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('prova') }}</div>@endif

<div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
@forelse ($provas as $p)
    @php($concl = ! $simulacao && $p->concluida)
    <article class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm {{ $concl ? 'border-emerald-300' : 'border-slate-200' }}">
        <div class="flex items-center justify-between">
            <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $concl ? 'bg-emerald-100 text-emerald-700' : ($p->aberta ? 'bg-gold-500/25 text-gold-700' : 'bg-slate-100 text-slate-500') }}">{{ $concl ? 'Concluída' : ($p->aberta ? 'Disponível agora' : ($p->futura ? 'Agendada' : 'Encerrada')) }}</span>
            <span class="text-xs text-slate-400">#{{ $p->prova_id }}</span>
        </div>
        <h2 class="mt-4 font-serif text-xl font-semibold text-navy">{{ $p->tipo }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $p->turma_nome }}</p>
        <p class="mt-3 text-sm text-slate-700">{{ \Carbon\Carbon::parse($p->data)->format('d/m/Y') }} · {{ substr($p->inicio, 0, 5) }} às {{ substr($p->termino, 0, 5) }}</p>
        @if ($concl)<div class="mt-4 rounded-xl bg-emerald-50 py-3 text-center"><p class="text-xs uppercase tracking-wider text-emerald-700">Sua nota</p><p class="font-serif text-3xl font-bold text-emerald-700">{{ number_format($p->nota, 2, ',', '.') }}</p></div>@endif
        <div class="mt-auto pt-5">
            @if ($simulacao)
                <a href="{{ route('provas.teste', ['prova' => $p->prova_id, 'reiniciar' => 1]) }}" class="block rounded-full bg-gold-grad py-3 text-center text-sm font-semibold text-navy-900">Iniciar teste</a>
            @elseif ($concl)
                <a href="{{ route('provas.show', $p->pa_id) }}" class="block rounded-full border border-emerald-600 py-3 text-center text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Ver resultado</a>
            @elseif ($p->aberta || $p->autorizacao_especial)
                <a href="{{ route('provas.show', $p->pa_id) }}" class="block rounded-full bg-gold-grad py-3 text-center text-sm font-semibold text-navy-900">Iniciar prova</a>
            @else
                <span class="block rounded-full bg-slate-100 py-3 text-center text-sm font-semibold text-slate-400">Fora do horário</span>
            @endif
        </div>
    </article>
@empty
    <p class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Nenhuma prova disponível para exibição.</p>
@endforelse
</div>
@endsection
