@extends('layouts.app')
@section('title', '1º Webinar')
@section('content')
<x-hero sobre="Inscrição" titulo="1º Webinar" />
<section class="mx-auto max-w-2xl px-4 py-20 sm:px-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-lg">
        <h2 class="mb-6 text-center font-serif text-2xl font-semibold text-navy">Eu quero fazer a inscrição</h2>
        <x-form-contato tipo="webinar" botao="Inscrever-me" :mensagem="false" />
    </div>
</section>
@endsection
