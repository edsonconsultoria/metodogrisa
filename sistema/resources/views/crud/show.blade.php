@extends('layouts.admin')
@section('title', $m['titulo'])
@section('conteudo')
@php($ctl = app(\App\Http\Controllers\ModuloController::class))
@php($ro = ! empty($m['somente_leitura']))
<a href="{{ route('modulo.index', $m['slug']) }}" class="text-sm text-gold-700 hover:underline">← {{ $m['titulo'] }}</a>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-serif text-3xl font-semibold text-navy">{{ \App\Services\Modulos::rotuloDe($m, $l) }}</h1>
    <div class="flex flex-wrap gap-2">
        @if (! $ro)
            <a href="{{ route('modulo.edit', [$m['slug'], $id]) }}" class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900">Editar</a>
            @if (! empty($m['copiavel']))<form method="POST" action="{{ route('modulo.copiar', [$m['slug'], $id]) }}">@csrf<button class="rounded-full border border-navy px-5 py-2 text-sm font-semibold text-navy">Copiar</button></form>@endif
            <form method="POST" action="{{ route('modulo.destroy', [$m['slug'], $id]) }}" onsubmit="return confirm('Excluir este registro?')">@csrf @method('DELETE')<button class="rounded-full border border-red-300 px-5 py-2 text-sm font-semibold text-red-600">Excluir</button></form>
        @endif
        @includeIf('crud.acoes.'.str_replace('.', '_', $m['slug']))
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
            @foreach ($m['campos'] as $n => $c)
                @continue(! empty($c['oculto']) || $c['tipo'] === 'senha')
                <div class="{{ in_array($c['tipo'], ['longo', 'html', 'arquivos']) ? 'sm:col-span-2' : '' }}">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $c['rotulo'] }}</dt>
                    <dd class="mt-0.5 break-words text-sm text-navy">
                        @if ($c['tipo'] === 'html')<div class="conteudo-rico">{!! \App\Support\Html::limpo($l->$n ?? '') !!}</div>
                        @elseif ($c['tipo'] === 'longo'){!! nl2br(e($l->$n ?? '')) !!}
                        @elseif ($c['tipo'] === 'arquivos')@foreach (\App\Services\Arquivos::lista($l->$n ?? '') as $a)<a href="{{ \App\Services\Arquivos::url($a['file']) }}" target="_blank" class="mr-2 inline-block rounded-lg border border-slate-200 px-3 py-1 text-xs hover:border-gold-600">{{ $a['name'] }}</a>@endforeach
                        @elseif (in_array($c['tipo'], ['arquivo']) && ($l->$n ?? ''))<a href="{{ \App\Services\Arquivos::url($l->$n) }}" target="_blank" class="underline">{{ basename($l->$n) }}</a>
                        @elseif ($c['tipo'] === 'imagem_site' && ($l->$n ?? ''))<img src="{{ \App\Services\Arquivos::url($l->$n, config('sistema.site_produtos_url')) }}" class="h-32 rounded-lg border">
                        @elseif ($c['tipo'] === 'url' && ($l->$n ?? ''))<a href="{{ $l->$n }}" target="_blank" rel="noopener" class="break-all underline">{{ $l->$n }}</a>
                        @elseif ($c['tipo'] === 'rel' && ($l->$n ?? null)) @if (\App\Services\Modulos::permitido(auth()->user(), \App\Services\Modulos::get($c['mod'])))<a href="{{ route('modulo.show', [$c['mod'], $l->$n]) }}" class="underline hover:text-gold-700">{{ $rels[$n][$l->$n] ?? '#'.$l->$n }}</a>@else{{ $rels[$n][$l->$n] ?? '#'.$l->$n }}@endif
                        @else{{ $ctl->valor($m, $l, $n, $rels) ?: '—' }}@endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
    <aside class="space-y-4">
        @includeWhen($extra, 'crud.extra.'.($extra['tipo'] ?? 'nenhum'), ['x' => $extra, 'l' => $l, 'm' => $m])
    </aside>
</div>
@endsection
