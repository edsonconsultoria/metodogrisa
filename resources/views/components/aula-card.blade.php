@props(['a'])
@php
    $estado = \App\Services\Portal::estado($a);
    $yt = \App\Support\Html::youtubeId($a->link_para_aula);
    $data = $a->data && $a->data !== '0000-00-00' ? \Carbon\Carbon::parse($a->data) : null;
    $selo = ['gravada' => ['Gravada', 'bg-emerald-100 text-emerald-700'], 'agendada' => ['Agendada', 'bg-gold-500/20 text-gold-700'], 'em_breve' => ['Gravação em breve', 'bg-slate-100 text-slate-600'], 'sem_video' => ['Sem gravação', 'bg-slate-100 text-slate-500']][$estado];
@endphp
<a href="{{ route('aulas.show', $a->id) }}" class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
    <div class="relative aspect-video bg-navy-900">
        @if ($yt)
            <img src="https://img.youtube.com/vi/{{ $yt }}/mqdefault.jpg" alt="" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105">
            <span class="absolute inset-0 flex items-center justify-center"><span class="flex h-12 w-12 items-center justify-center rounded-full bg-gold-500/95 text-navy-900 shadow-lg"><svg class="ml-1 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span></span>
        @else
            <div class="flex h-full items-center justify-center text-gold-500/70"><svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 10l4.5-2.6v9.2L15 14M4 6h11a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1zM3 3l18 18"/></svg></div>
        @endif
        <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-[11px] font-semibold {{ $selo[1] }}">{{ $selo[0] }}</span>
    </div>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="line-clamp-2 font-semibold leading-snug text-navy">{{ $a->aula ?: 'Aula sem título' }}</h3>
        <p class="mt-2 text-xs text-slate-500">
            @if ($data){{ $data->format('d/m/Y') }}@if ($a->inicio) · {{ substr($a->inicio, 0, 5) }}@endif @endif
        </p>
        @if (\App\Services\Portal::professores($a))<p class="mt-1 text-xs text-slate-500">Prof. {{ \App\Services\Portal::professores($a) }}</p>@endif
    </div>
</a>
