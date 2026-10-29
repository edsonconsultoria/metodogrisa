@extends('layouts.admin')
@section('title', ($id ? 'Editar ' : 'Novo ').$m['titulo'])
@section('conteudo')
@php($campos = collect($m['campos'])->reject(fn ($c) => ! empty($c['oculto']) && empty($c['virtual'])))
@php($secoes = $m['secoes'] ?? ['' => $campos->keys()->all()])
@php($usados = collect($secoes)->flatten()->all())
@if (isset($m['secoes']) && ($resto = $campos->keys()->diff($usados)->all()))@php($secoes['Outros dados'] = $resto)@endif
<a href="{{ $id ? route('modulo.show', [$m['slug'], $id]) : route('modulo.index', $m['slug']) }}" class="text-sm text-gold-700 hover:underline">← Voltar</a>
<h1 class="mt-2 font-serif text-3xl font-semibold text-navy">{{ $id ? 'Editar' : 'Novo' }} — {{ $m['titulo'] }}</h1>

<form method="POST" enctype="multipart/form-data" action="{{ $id ? route('modulo.update', [$m['slug'], $id]) : route('modulo.store', $m['slug']) }}" class="mt-6 space-y-6">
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
    <div class="flex gap-3"><button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Salvar</button><a href="{{ $id ? route('modulo.show', [$m['slug'], $id]) : route('modulo.index', $m['slug']) }}" class="rounded-full border border-slate-300 px-8 py-3 font-semibold text-slate-600">Cancelar</a></div>
</form>
@endsection
