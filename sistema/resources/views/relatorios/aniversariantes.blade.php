@extends('layouts.admin')
@section('title', 'Aniversariantes')
@section('conteudo')
<h1 class="font-serif text-3xl font-semibold text-navy">Aniversariantes</h1>
<form method="GET" class="mt-4 flex gap-3 text-sm"><select name="mes" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2">@foreach (range(1, 12) as $n)<option value="{{ $n }}" @selected($mes == $n)>{{ \Illuminate\Support\Carbon::create(2000, $n, 1)->locale('pt_BR')->translatedFormat('F') }}</option>@endforeach</select>
<select name="perfil" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2"><option value="">Todos os perfis</option>@foreach (['ALUNO' => 'Alunos', 'PROFESSOR' => 'Professores'] as $v => $t)<option value="{{ $v }}" @selected(request('perfil') === $v)>{{ $t }}</option>@endforeach</select><button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4">Imprimir</button></form>
<div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-xs uppercase text-slate-400"><tr><th class="p-3">Dia</th><th>Nome</th><th>Idade</th><th>Contato</th></tr></thead><tbody>
@forelse ($pessoas as $p)<tr class="border-t border-slate-100"><td class="p-3 font-semibold text-gold-700">{{ date('d/m', strtotime($p->nascimento)) }}</td><td><a href="{{ route('modulo.show', ['pessoas', $p->id]) }}" class="hover:underline">{{ $p->nome }}</a></td><td>{{ date('Y') - (int) date('Y', strtotime($p->nascimento)) }}</td><td>{{ $p->fone_1 }} {{ $p->email }}</td></tr>@empty<tr><td colspan="4" class="p-6 text-center text-slate-400">Ninguém neste mês.</td></tr>@endforelse</tbody></table></div>
@endsection
