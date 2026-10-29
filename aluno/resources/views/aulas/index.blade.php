@extends('layouts.app')
@section('title', 'Aulas')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Aulas</h1>
<p class="mt-1 text-slate-500">Assista às gravações e acompanhe o cronograma da sua turma.</p>

@if ($turmas->isEmpty())
    <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Você ainda não está vinculado(a) a uma turma ativa.</div>
@else
<form method="GET" class="mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
    <select name="turma" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm lg:col-span-2">
        @foreach ($turmas as $t)<option value="{{ $t->id }}" @selected($turma && $t->id == $turma->id)>{{ $t->nome }}</option>@endforeach
    </select>
    <select name="mostrar" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        @foreach (['todas' => 'Todas as aulas', 'gravadas' => 'Somente gravadas', 'proximas' => 'Próximas aulas'] as $v => $l)<option value="{{ $v }}" @selected($filtro === $v)>{{ $l }}</option>@endforeach
    </select>
    <select name="professor" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <option value="">Todos os professores</option>
        @foreach ($professores as $p)<option value="{{ $p->id }}" @selected($prof == $p->id)>{{ $p->apelido }}</option>@endforeach
    </select>
    <div class="flex gap-2"><input name="q" value="{{ $busca }}" placeholder="Buscar aula..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"><button class="rounded-xl bg-navy px-4 text-sm font-semibold text-white">Ir</button></div>
</form>

@forelse ($porEtapa as $etapa)
    <section class="mt-10" x-data="{ aberto: true }">
        <button type="button" @click="aberto = !aberto" class="flex w-full items-center justify-between border-b-2 border-gold-500 pb-2 text-left">
            <h2 class="font-serif text-xl font-semibold text-navy">{{ $etapa->titulo }} <span class="ml-2 text-sm font-normal text-slate-400">{{ $etapa->aulas->count() }} aulas</span></h2>
            <svg class="h-5 w-5 text-navy transition" :class="aberto || 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 15l6-6 6 6"/></svg>
        </button>
        <div x-show="aberto" class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($etapa->aulas as $a)<x-aula-card :a="$a" />@endforeach
        </div>
    </section>
@empty
    <p class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Nenhuma aula encontrada com esses filtros.</p>
@endforelse
@endif
@endsection
