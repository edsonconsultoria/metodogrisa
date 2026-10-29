@extends('layouts.admin')
@section('title', 'Backup')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Backup do banco de dados</h1>
<p class="mt-2 max-w-2xl text-sm text-slate-600">Gera um arquivo .sql com a estrutura e todos os dados (inclui alunos, financeiro, provas e a loja). Guarde-o em local seguro: contém dados pessoais.</p>
<form method="POST" action="{{ route('backup') }}" class="mt-5">@csrf<button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Gerar e baixar backup</button></form>
@endsection
