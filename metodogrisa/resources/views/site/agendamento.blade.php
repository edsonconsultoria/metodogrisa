@extends('layouts.app')
@section('title', 'Agendamento de terapia')
@section('content')
<x-hero sobre="Atendimento individual e de casal" titulo="Agendamento de terapia" sub="Presencial ou online." />
<section class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
    <div class="grid gap-6 md:grid-cols-2">
        @foreach ([['César A. Grisa', 'Diretor Geral'], ['Juliana F. Paiva', 'Coordenadora']] as [$n, $c])
            <div class="rounded-3xl border border-slate-200 p-8 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-navy font-serif text-3xl text-gold-500">{{ mb_substr($n, 0, 1) }}</div>
                <h2 class="font-serif text-2xl text-navy">{{ $n }}</h2><p class="text-sm text-gold-700">{{ $c }}</p>
                <a href="{{ route('sobre') }}" class="mt-4 inline-block rounded-full border border-navy px-6 py-2 text-sm font-semibold text-navy hover:bg-navy hover:text-white">Saiba mais</a>
            </div>
        @endforeach
    </div>
    <div class="mx-auto mt-14 max-w-2xl rounded-3xl border border-slate-200 bg-white p-8 shadow-lg">
        <h2 class="mb-6 text-center font-serif text-2xl font-semibold text-navy">Deixe sua mensagem</h2>
        <x-form-contato tipo="agendamento" />
    </div>
</section>
@endsection
