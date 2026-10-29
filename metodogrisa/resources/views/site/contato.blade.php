@extends('layouts.app')
@section('title', 'Contato')
@section('content')
<x-hero sobre="Fale conosco" titulo="Contato" />
<section class="mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-5">
    <div class="space-y-5 lg:col-span-2">
        <h2 class="font-serif text-2xl font-semibold text-navy">Instituto Método Grisa</h2>
        @php($c = config('grisa.contato'))
        @foreach ([['Sede / Endereço', $c['endereco']], ['Contato', $c['whatsapp']], ['Envie seu e-mail para', $c['email']], ['Ligue para nossa central', $c['central']], ['Horário de funcionamento', $c['dias'].', '.$c['horario'].' · Sábado e domingo: fechado']] as [$t, $v])
            <div class="rounded-2xl border border-slate-200 p-5"><p class="text-xs font-bold uppercase tracking-widest text-gold-700">{{ $t }}</p><p class="mt-1 text-navy">{{ $v }}</p></div>
        @endforeach
        <iframe title="Mapa" class="h-64 w-full rounded-2xl border-0" loading="lazy" src="https://www.google.com/maps?q={{ urlencode($c['endereco']) }}&output=embed"></iframe>
    </div>
    <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-lg lg:col-span-3">
        <h2 class="mb-6 font-serif text-2xl font-semibold text-navy">Entre em contato pelo formulário</h2>
        <x-form-contato tipo="contato" />
    </div>
</section>
@endsection
