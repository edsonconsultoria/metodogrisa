@extends('layouts.admin')
@section('title', 'Minha senha')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Alterar minha senha</h1>
<form method="POST" action="{{ route('perfil.senha') }}" class="mt-6 max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-6">@csrf
    <x-campo nome="senha_atual" rotulo="Senha atual" tipo="password" auto="current-password" />
    <x-campo nome="nova_senha" rotulo="Nova senha (mín. 6 caracteres)" tipo="password" auto="new-password" />
    <x-campo nome="nova_senha_confirmation" rotulo="Confirme a nova senha" tipo="password" auto="new-password" />
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Salvar</button></form>
@endsection
