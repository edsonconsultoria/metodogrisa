@extends('layouts.admin')
@section('title', 'Gerar documentos')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Gerar documentos</h1>
<p class="text-sm text-slate-500">Escolha o modelo e uma pessoa ou uma turma inteira (gera um .zip). As variáveis <code>&#123;&#123;nome&#125;&#125;</code>, <code>&#123;&#123;cpf&#125;&#125;</code>, <code>&#123;&#123;email&#125;&#125;</code>, <code>&#123;&#123;data_extenso&#125;&#125;</code> estão sempre disponíveis.</p>
<form method="POST" action="{{ route('docs.gerar.enviar') }}" class="mt-6 max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6" x-data="{ por: 'pessoa' }">@csrf
    <label class="block text-sm font-medium text-navy">Modelo<select name="modelo_id" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">@foreach ($modelos as $m)<option value="{{ $m->id }}" @selected($modelo == $m->id)>{{ $m->nome }}</option>@endforeach</select></label>
    <div class="flex gap-4 text-sm"><label><input type="radio" x-model="por" value="pessoa"> Uma pessoa</label><label><input type="radio" x-model="por" value="turma"> Turma inteira</label></div>
    <div x-show="por === 'pessoa'"><x-crud-campo :c="['nome' => 'pessoa_id', 'rotulo' => 'Pessoa', 'tipo' => 'rel', 'mod' => 'pessoas', 'obrigatorio' => false]" :valor="null" :opcoes="[]" :atual="[0 => '']" /></div>
    <label x-show="por === 'turma'" x-cloak class="block text-sm font-medium text-navy">Turma<select name="turma_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"><option value="">—</option>@foreach ($turmas as $t)<option value="{{ $t->id }}">{{ $t->nome }}</option>@endforeach</select></label>
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow">Gerar</button>
</form>
@endsection
