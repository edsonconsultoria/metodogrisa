@extends('layouts.app')
@section('title', $aula->aula ?: 'Aula')
@section('conteudo')
@php($d = $aula->data && $aula->data !== '0000-00-00' ? \Carbon\Carbon::parse($aula->data) : null)
<a href="{{ route('aulas.index', ['turma' => $aula->turma]) }}" class="text-sm text-gold-700 hover:underline">← Voltar para as aulas</a>
<div class="mt-3">
    <p class="text-xs font-semibold uppercase tracking-widest text-gold-700">{{ $aula->turma_nome }} · {{ \App\Services\Portal::tituloEtapa($aula) }}</p>
    <h1 class="mt-1 font-serif text-3xl font-semibold text-navy">{{ $aula->aula ?: 'Aula sem título' }}</h1>
</div>

<div class="mt-6 grid gap-8 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="overflow-hidden rounded-3xl bg-navy-900 shadow-xl">
            @if ($youtube)
                <div class="aspect-video"><iframe class="h-full w-full" src="https://www.youtube-nocookie.com/embed/{{ $youtube }}" title="{{ $aula->aula }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
            @elseif ($video)
                <div class="flex aspect-video flex-col items-center justify-center p-8 text-center text-white"><p class="mb-4 text-white/80">A gravação desta aula está em um site externo.</p><a href="{{ $video }}" target="_blank" rel="noopener noreferrer" class="rounded-full bg-gold-grad px-7 py-3 font-semibold text-navy-900">Abrir gravação ↗</a></div>
            @else
                <div class="flex aspect-video flex-col items-center justify-center p-8 text-center text-white/70">
                    <svg class="mb-3 h-14 w-14 text-gold-500/70" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 10l4.5-2.6v9.2L15 14M4 6h11a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1zM3 3l18 18"/></svg>
                    {{ $estado === 'agendada' ? 'Esta aula ainda vai acontecer. A gravação ficará disponível após a aula.' : ($estado === 'sem_video' ? 'Esta aula não possui gravação.' : 'A gravação desta aula ainda será disponibilizada.') }}
                </div>
            @endif
        </div>

        @if ($estado === 'agendada' && ($zoom->isNotEmpty() || $linkEad))
            <div class="mt-5 rounded-2xl border border-gold-500/40 bg-gold-500/10 p-5">
                <h2 class="font-semibold text-navy">Acesse ao vivo</h2>
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($zoom as $i => $z)<a href="{{ $z }}" target="_blank" rel="noopener noreferrer" class="rounded-full bg-navy px-5 py-2 text-sm font-semibold text-white">Zoom — dia {{ $i + 1 }} ↗</a>@endforeach
                    @if ($linkEad)<a href="{{ $linkEad }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy">Plataforma EAD ↗</a>@endif
                </div>
            </div>
        @endif

        <div class="mt-8">
            <h2 class="mb-4 font-serif text-xl font-semibold text-navy">Outras aulas desta etapa</h2>
            <ul class="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                @foreach ($irmas as $i)
                    <li><a href="{{ route('aulas.show', $i->id) }}" class="flex items-center justify-between gap-3 px-4 py-3 text-sm {{ $i->id == $aula->id ? 'bg-gold-500/15 font-semibold text-navy' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span class="truncate">{{ $i->aula ?: 'Aula' }}</span><span class="flex-none text-xs text-slate-400">{{ $i->data ? \Carbon\Carbon::parse($i->data)->format('d/m/Y') : '' }}</span></a></li>
                @endforeach
            </ul>
        </div>
    </div>

    <aside class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold text-navy">Detalhes da aula</h2>
            <dl class="space-y-3 text-sm">
                <div><dt class="text-xs uppercase tracking-wider text-slate-400">Data</dt><dd>{{ $d ? $d->translatedFormat('d \d\e F \d\e Y') : '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-400">Horário</dt><dd>{{ $aula->inicio ? substr($aula->inicio, 0, 5) : '—' }}@if ($aula->termino) às {{ substr($aula->termino, 0, 5) }}@endif</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-400">Professor(es)</dt><dd>{{ $professores ?: '—' }}</dd></div>
            </dl>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold text-navy">Materiais</h2>
            @forelse ($arquivos as $f)
                <a href="{{ $f['url'] }}" target="_blank" rel="noopener noreferrer" class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition hover:border-gold-500 hover:bg-gold-500/5">
                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-navy text-[10px] font-bold uppercase text-gold-500">{{ $f['ext'] ?: 'arq' }}</span>
                    <span class="min-w-0"><span class="block truncate font-medium text-navy">{{ $f['nome'] }}</span>@if ($f['tamanho'])<span class="text-xs text-slate-400">{{ $f['tamanho'] }}</span>@endif</span>
                </a>
            @empty
                <p class="text-sm text-slate-400">Nenhum material anexado.</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
