@extends('layouts.app')
@section('title', 'Documentos')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Documentos da turma</h1>
<p class="mt-1 text-slate-500">Apostilas, cronogramas e demais arquivos disponibilizados para a sua turma.</p>
@forelse ($turmas as $t)
    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-serif text-xl font-semibold text-navy">{{ $t->nome }}</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @forelse ($t->arquivos as $f)
                <a href="{{ $f['url'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition hover:border-gold-500">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-navy text-[10px] font-bold uppercase text-gold-500">{{ $f['ext'] ?: 'arq' }}</span>
                    <span class="min-w-0"><span class="block truncate font-medium text-navy">{{ $f['nome'] }}</span>@if ($f['tamanho'])<span class="text-xs text-slate-400">{{ $f['tamanho'] }}</span>@endif</span>
                </a>
            @empty
                <p class="text-sm text-slate-400">Nenhum documento disponível.</p>
            @endforelse
        </div>
    </section>
@empty
    <p class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Você ainda não está vinculado(a) a uma turma ativa.</p>
@endforelse
@endsection
