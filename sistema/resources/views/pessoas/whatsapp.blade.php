@extends('layouts.admin')
@section('title', 'Enviar senha por WhatsApp')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Enviar senha por WhatsApp</h1>
<p class="mt-2 text-slate-600">{{ $pessoa->nome }}</p>
<div class="mt-5 max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
@if (isset($whatsapp))
    <p>A senha provisória foi gerada. Abra o WhatsApp e envie a mensagem para a pessoa cadastrada.</p>
    <p class="text-sm text-slate-500">Ao entrar, ela precisará cadastrar uma nova senha para continuar.</p>
    <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="inline-block rounded-full bg-emerald-700 px-6 py-3 font-semibold text-white">Abrir mensagem no WhatsApp</a>
@elseif ($telefone)
    <p>Telefone de destino: <strong>{{ $telefone }}</strong></p>
    <p class="text-sm text-slate-500">Será gerada uma senha provisória que substitui a atual. A troca será obrigatória no próximo acesso.</p>
    <form method="POST" action="{{ route('pessoas.whatsapp.gerar', $pessoa->id) }}">@csrf<button class="rounded-full bg-emerald-700 px-6 py-3 font-semibold text-white">Gerar senha e preparar mensagem</button></form>
@else
    <p class="text-red-600">Cadastre um telefone brasileiro válido com DDD antes de enviar o acesso.</p>
    <a href="{{ route('modulo.edit', ['pessoas', $pessoa->id]) }}" class="text-navy underline">Editar cadastro</a>
@endif
</div>
<a href="{{ route('modulo.index', 'pessoas') }}" class="mt-5 inline-block text-sm text-gold-700">Voltar para pessoas</a>
@endsection
