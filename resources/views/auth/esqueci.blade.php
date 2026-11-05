@extends('layouts.guest')
@section('title', 'Recuperar senha')
@section('conteudo')
<form method="POST" action="{{ route('senha.enviar') }}" class="space-y-5">
    @csrf
    <h2 class="font-serif text-2xl font-semibold text-navy">Recuperar senha</h2>
    <p class="text-sm text-slate-600">Informe o e-mail do seu cadastro. Enviaremos um link para você criar uma nova senha.</p>
    <x-campo nome="email" rotulo="E-mail" tipo="email" auto="email" />
    <button class="w-full rounded-full bg-gold-grad px-6 py-3.5 font-semibold text-navy-900 shadow">Enviar link</button>
    <p class="text-center text-sm"><a href="{{ route('login') }}" class="text-navy underline">Voltar ao login</a></p>
</form>
@endsection
