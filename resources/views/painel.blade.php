@extends('layouts.app')
@section('title', 'Painel')
@section('conteudo')
<section class="relative overflow-hidden rounded-3xl bg-navy-900 p-8 text-white shadow-xl sm:p-10">
    <div class="absolute inset-0 opacity-40" style="background:radial-gradient(circle at 90% 0%,#F5D536 0,transparent 35%)"></div>
    <div class="relative">
        <p class="text-xs uppercase tracking-[0.3em] text-gold-500">{{ now()->translatedFormat('l, d \d\e F') }}</p>
        <h1 class="mt-2 font-serif text-3xl font-semibold sm:text-4xl">Olá, {{ auth()->user()->primeiroNome() }}!</h1>
        <p class="mt-2 max-w-xl text-white/70">Acompanhe suas aulas, assista às gravações e faça suas provas em um só lugar.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('aulas.index') }}" class="rounded-full bg-gold-grad px-6 py-2.5 text-sm font-semibold text-navy-900">Ver minhas aulas</a>
            <a href="{{ route('provas.index') }}" class="rounded-full border border-white/30 px-6 py-2.5 text-sm font-semibold hover:border-gold-500 hover:text-gold-500">Minhas provas</a>
        </div>
    </div>
</section>

@if ($turmas->isEmpty())
    <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Você ainda não está vinculado(a) a uma turma ativa. Fale com a secretaria.</div>
@else
<section class="mt-8 grid gap-6 lg:grid-cols-3">
    @foreach ($progresso as $p)
        @php($pct = $p->total ? round($p->realizadas / $p->total * 100) : 0)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm {{ $loop->first && $progresso->count() === 1 ? 'lg:col-span-2' : '' }}">
            <p class="text-xs font-semibold uppercase tracking-widest text-gold-700">Minha turma</p>
            <h2 class="mt-1 font-serif text-xl font-semibold text-navy">{{ $p->turma->nome }}</h2>
            <div class="mt-5 h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gold-grad" style="width:{{ $pct }}%"></div></div>
            <div class="mt-3 flex justify-between text-sm text-slate-600"><span>{{ $p->realizadas }} de {{ $p->total }} aulas realizadas</span><strong class="text-navy">{{ $pct }}%</strong></div>
            <p class="mt-1 text-xs text-slate-500">{{ $p->gravadas }} aulas com gravação disponível</p>
            <a href="{{ route('aulas.index', ['turma' => $p->turma->id]) }}" class="mt-4 inline-block text-sm font-semibold text-navy underline hover:text-gold-700">Abrir aulas da turma →</a>
        </div>
    @endforeach
    <div class="rounded-2xl bg-gold-grad p-6 text-navy-900 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-widest">Média nas provas</p>
        <p class="mt-3 font-serif text-5xl font-bold">{{ $media !== null ? number_format($media, 1, ',', '') : '—' }}</p>
        <p class="mt-2 text-sm">{{ $media !== null ? 'Nota média das avaliações concluídas.' : 'Nenhuma prova concluída ainda.' }}</p>
    </div>
</section>

<section class="mt-10 grid gap-8 lg:grid-cols-2">
    <div>
        <h2 class="mb-4 font-serif text-2xl font-semibold text-navy">Próximas aulas</h2>
        @forelse ($proximas as $a)
            @php($d = \Carbon\Carbon::parse($a->data))
            <a href="{{ route('aulas.show', $a->id) }}" class="mb-3 flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-gold-500 hover:shadow">
                <div class="flex h-16 w-16 flex-none flex-col items-center justify-center rounded-xl bg-navy text-white"><span class="text-xl font-bold leading-none">{{ $d->format('d') }}</span><span class="text-[10px] uppercase tracking-wider text-gold-500">{{ $d->translatedFormat('M') }}</span></div>
                <div class="min-w-0"><p class="truncate font-semibold text-navy">{{ $a->aula ?: 'Aula' }}</p><p class="text-xs text-slate-500">{{ $a->turma_nome }} · {{ substr((string) $a->inicio, 0, 5) }}@if ($a->termino) às {{ substr($a->termino, 0, 5) }}@endif</p></div>
            </a>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Nenhuma aula agendada no momento.</p>
        @endforelse
    </div>
    <div>
        <h2 class="mb-4 font-serif text-2xl font-semibold text-navy">Gravações recentes</h2>
        <div class="grid gap-4 sm:grid-cols-2">@forelse ($gravadas as $a)<x-aula-card :a="$a" />@empty<p class="col-span-full rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Ainda não há gravações disponíveis.</p>@endforelse</div>
    </div>
</section>

@if ($provas->isNotEmpty())
<section class="mt-10">
    <h2 class="mb-4 font-serif text-2xl font-semibold text-navy">Provas</h2>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($provas as $p)
            <a href="{{ route('provas.show', $p->pa_id) }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:shadow-lg">
                <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $p->concluida ? 'bg-emerald-100 text-emerald-700' : 'bg-gold-500/20 text-gold-700' }}">{{ $p->concluida ? 'Concluída · nota '.number_format($p->nota, 2, ',', '') : 'Pendente' }}</span>
                <h3 class="mt-3 font-semibold text-navy">{{ $p->tipo }}</h3>
                <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($p->data)->format('d/m/Y') }} · {{ substr($p->inicio, 0, 5) }} às {{ substr($p->termino, 0, 5) }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif
@endif
@endsection
