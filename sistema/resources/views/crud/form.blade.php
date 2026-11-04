@extends('layouts.admin')
@section('title', ($id ? 'Editar ' : 'Novo ').$m['titulo'])
@section('conteudo')
@php($campos = collect($m['campos'])->reject(fn ($c) => ! empty($c['oculto']) && empty($c['virtual'])))
@php($secoes = $m['secoes'] ?? ['' => $campos->keys()->all()])
@php($usados = collect($secoes)->flatten()->all())
@if (isset($m['secoes']) && ($resto = $campos->keys()->diff($usados)->all()))@php($secoes['Outros dados'] = $resto)@endif
@php($abas = $abas ?? ['dados' => ['rotulo' => 'Dados', 'n' => null]])
@php($aba = $aba ?? 'dados')
@php($abaDados = $abaDados ?? [])
@php($lista = route('modulo.index', $m['slug']))
<div class="flex items-center justify-between gap-3">
    <h1 class="font-serif text-3xl font-semibold text-navy">{{ $id ? 'Editar' : 'Novo' }} {{ $m['titulo'] }}</h1>
    <a href="{{ $lista }}" class="rounded-full border border-slate-300 px-4 py-1.5 text-sm font-semibold text-slate-600 hover:border-gold-600">Voltar</a>
</div>

@if (count($abas) > 1)
<nav class="mt-5 flex flex-wrap gap-1 border-b border-slate-200">
    @foreach ($abas as $k => $a)
        <a href="{{ $id ? route('modulo.edit', [$m['slug'], $id, 'tab' => $k] + (request('voltar') ? ['voltar' => request('voltar')] : [])) : '#' }}" class="-mb-px rounded-t-xl border px-4 py-2 text-sm font-semibold {{ $k === $aba ? 'border-slate-200 border-b-white bg-white text-navy' : 'border-transparent text-slate-500 hover:text-navy' }}">
            {{ $a['rotulo'] }}@if ($a['n'] !== null)<span class="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-600">{{ $a['n'] }}</span>@endif
        </a>
    @endforeach
</nav>
@endif

@if ($aba !== 'dados')
    @include('crud.abas.'.str_replace('.', '_', $m['slug']).'_'.$aba, ['dados' => $abaDados, 'voltarAba' => route('modulo.edit', [$m['slug'], $id, 'tab' => $aba])])
@else
<form method="POST" enctype="multipart/form-data" action="{{ $id ? route('modulo.update', [$m['slug'], $id]) : route('modulo.store', $m['slug']) }}" class="mt-5 space-y-6">
    @csrf @if ($id) @method('PUT') @endif
    <input type="hidden" name="_voltar" value="{{ request('voltar') }}">
    @foreach ($secoes as $titulo => $nomes)
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            @if ($titulo)<h2 class="mb-4 font-serif text-xl font-semibold text-navy">{{ $titulo }}</h2>@endif
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($nomes as $n)
                    @continue(! isset($campos[$n]))
                    @php($c = $campos[$n])
                    <div class="{{ in_array($c['tipo'], ['longo', 'html', 'arquivos']) ? 'sm:col-span-2' : '' }}">
                        <x-crud-campo :c="$c" :valor="old($n, $l->$n ?? null)" :opcoes="$opcoes[$n] ?? []" :atual="$atuais[$n] ?? []" />
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
    <div class="flex gap-3"><button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Salvar</button><a href="{{ request('voltar') ?: $lista }}" class="rounded-full border border-slate-300 px-8 py-3 font-semibold text-slate-600">Cancelar</a></div>
</form>
@includeIf('crud.abas.'.str_replace('.', '_', $m['slug']).'_dados', ['dados' => $abaDados])
@endif
@endsection
