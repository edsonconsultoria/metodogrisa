@extends('layouts.admin')
@section('title', 'Busca')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Busca de pessoas</h1>
<form method="GET" class="mt-4 flex max-w-xl gap-2"><input name="q" value="{{ $q }}" placeholder="Nome, e-mail, CPF, telefone ou login" class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5"><button class="rounded-xl bg-navy px-5 font-semibold text-white">Buscar</button></form>
<div class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">@forelse ($dados as $p)<a href="{{ route('modulo.show', ['pessoas', $p->id]) }}" class="flex justify-between gap-3 px-4 py-3 text-sm hover:bg-gold-500/5"><span class="font-medium text-navy">{{ $p->nome }}</span><span class="text-slate-500">{{ $p->email }} {{ $p->fone_1 }} <em class="ml-2 text-xs text-gold-700">{{ $p->perfil }}</em></span></a>@empty<p class="p-6 text-center text-slate-400">{{ $q ? 'Nenhuma pessoa encontrada.' : 'Digite algo para buscar.' }}</p>@endforelse</div>
@endsection
