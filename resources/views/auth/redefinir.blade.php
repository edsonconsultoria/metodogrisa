@extends('layouts.guest')
@section('title', 'Nova senha')
@section('conteudo')
<form method="POST" action="{{ $url }}" class="space-y-5">
    @csrf
    <h2 class="font-serif text-2xl font-semibold text-navy">Crie sua nova senha</h2>
    <x-campo nome="senha" rotulo="Nova senha (mín. 6 caracteres)" tipo="password" auto="new-password" />
    <x-campo nome="senha_confirmation" rotulo="Confirme a nova senha" tipo="password" auto="new-password" />
    <button class="w-full rounded-full bg-gold-grad px-6 py-3.5 font-semibold text-navy-900 shadow">Salvar nova senha</button>
</form>
@endsection
