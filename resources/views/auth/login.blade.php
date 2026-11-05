@extends('layouts.guest')
@section('title', 'Entrar')
@section('conteudo')
<form method="POST" action="{{ route('login.entrar') }}" class="space-y-5">
    @csrf
    <h2 class="font-serif text-2xl font-semibold text-navy">Bem-vindo(a)!</h2>
    <x-campo nome="login" rotulo="Login ou e-mail" auto="username" />
    <x-campo nome="senha" rotulo="Senha" tipo="password" auto="current-password" />
    <button class="w-full rounded-full bg-gold-grad px-6 py-3.5 font-semibold text-navy-900 shadow transition hover:brightness-110">Entrar</button>
    <p class="text-center text-sm"><a href="{{ route('senha.esqueci') }}" class="text-navy underline hover:text-gold-700">Esqueci minha senha</a></p>
</form>
@endsection
