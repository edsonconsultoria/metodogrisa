@extends('layouts.app')
@section('title', 'Fora do horário')
@section('conteudo')
<div class="mx-auto max-w-lg rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm">
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gold-500/20 text-gold-700"><svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg></div>
    <h1 class="mt-5 font-serif text-2xl font-semibold text-navy">Fora do horário</h1>
    <p class="mt-3 text-slate-600">Esta prova está agendada para <strong>{{ \Carbon\Carbon::parse($prova->data)->format('d/m/Y') }}</strong>, das <strong>{{ substr($prova->inicio, 0, 5) }}</strong> às <strong>{{ substr($prova->termino, 0, 5) }}</strong>.</p>
    <a href="{{ route('provas.index') }}" class="mt-6 inline-block rounded-full bg-navy px-7 py-3 text-sm font-semibold text-white">Voltar às provas</a>
</div>
@endsection
