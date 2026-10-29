@extends('layouts.admin')
@section('title', 'Pendências de documentos')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Pendências de documentos dos alunos</h1>
<form method="GET" class="mt-4 flex gap-3 text-sm"><select name="turma" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2"><option value="">Todas as turmas</option>@foreach ($turmas as $t)<option value="{{ $t->id }}" @selected($turma == $t->id)>{{ $t->nome }}</option>@endforeach</select><button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4">Imprimir</button></form>
<p class="mt-3 text-sm text-slate-500">{{ $linhas->count() }} aluno(s) com pendências</p>
<div class="mt-3 overflow-x-auto rounded-2xl border border-slate-200 bg-white"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-xs uppercase text-slate-400"><tr><th class="p-3">Aluno</th><th>Turma</th><th>Contato</th><th>Pendências</th></tr></thead><tbody>
@foreach ($linhas as $a)<tr class="border-t border-slate-100"><td class="p-3 font-medium text-navy"><a href="{{ route('modulo.show', ['pessoas', $a->aluno]) }}" class="hover:underline">{{ $a->nome }}</a></td><td>{{ $a->turma_nome }}</td><td>{{ $a->fone_1 }} {{ $a->email }}</td><td><span class="text-xs text-red-600">{{ implode(', ', $a->pendentes) }}</span> <a href="{{ route('modulo.edit', ['alunos', $a->id]) }}" class="ml-2 text-xs underline">editar</a></td></tr>@endforeach</tbody></table></div>
@endsection
