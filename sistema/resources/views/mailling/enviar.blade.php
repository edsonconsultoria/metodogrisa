@extends('layouts.admin')
@section('title', 'Enviar campanha')
@section('conteudo')
<a href="{{ route('modulo.show', ['mailling', $c->id]) }}" class="text-sm text-gold-700 hover:underline">← Campanha</a>
<h1 class="mt-2 font-serif text-3xl font-semibold text-navy">Enviar: {{ $c->assunto }}</h1>
<form method="POST" action="{{ route('mailling.enfileirar', $c->id) }}" class="mt-6 max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6" x-data="{ o: 'alunos' }">@csrf
    <label class="block text-sm font-medium text-navy">Destinatários
        <select name="origem" x-model="o" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">
            <option value="alunos">Todos os alunos ativos</option><option value="turma">Alunos de uma turma</option><option value="interessados">Interessados (leads)</option><option value="lista">Uma lista de mailling</option><option value="emails">E-mails digitados</option></select></label>
    <label x-show="o === 'turma'" x-cloak class="block text-sm font-medium text-navy">Turma<select name="turma_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">@foreach ($turmas as $t)<option value="{{ $t->id }}">{{ $t->nome }}</option>@endforeach</select></label>
    <label x-show="o === 'lista'" x-cloak class="block text-sm font-medium text-navy">Lista<select name="lista_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">@foreach ($listas as $l)<option value="{{ $l->id }}">{{ $l->nome_da_lista }}</option>@endforeach</select></label>
    <label x-show="o === 'emails'" x-cloak class="block text-sm font-medium text-navy">E-mails (separados por vírgula, espaço ou linha)<textarea name="emails" rows="4" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></textarea></label>
    <div class="rounded-xl bg-slate-50 p-4 text-sm"><p class="mb-1 text-xs font-semibold uppercase text-slate-400">Prévia da mensagem</p><div class="conteudo-rico">{!! \App\Support\Html::limpo($c->mensagem) !!}</div></div>
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Colocar na fila de envio</button>
</form>
@endsection
