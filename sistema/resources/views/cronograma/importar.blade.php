@extends('layouts.admin')
@section('title', 'Importar cronograma do Word')
@section('conteudo')
<div><h1 class="font-serif text-3xl font-semibold text-navy">Importar cronograma do Word</h1>
<p class="text-sm text-slate-500">Envie o documento da coordenação. Você confere tudo na próxima tela antes de gravar.</p></div>

<form method="POST" action="{{ route('cronograma.previa') }}" enctype="multipart/form-data" class="mt-5 max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
    @csrf
    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Arquivo Word (.docx)
        <input type="file" name="arquivo" accept=".docx" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm normal-case tracking-normal text-ink">
    </label>
    @error('arquivo')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    <div class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
        <p class="font-semibold text-navy">Formato esperado</p>
        <ul class="mt-1 list-disc pl-5">
            <li>Um quadro por dia, com a data acima (ex.: "Sábado – 07 de novembro de 2026").</li>
            <li>Colunas: Horários e, para cada turma (1, 2, 3 ou mais), Tema e Prof. — com o título "Turma 2026 – 6º encontro".</li>
            <li>O sistema cria a etapa (ex.: "Etapa 11/2026"), vincula as turmas, copia os links do Zoom/EAD e o coordenador da etapa anterior de cada turma e cadastra as aulas.</li>
        </ul>
    </div>
    <div class="flex gap-3"><button class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900 shadow">Ler documento</button><a href="{{ route('modulo.index', 'etapas') }}" class="py-2 text-sm text-slate-500 underline">Cancelar</a></div>
</form>
@endsection
