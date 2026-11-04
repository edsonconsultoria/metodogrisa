@extends('layouts.admin')
@section('title', 'Conferir cronograma')
@section('conteudo')
@php($sel = 'rounded-xl border border-slate-300 px-3 py-1.5 text-sm text-ink')
<div><h1 class="font-serif text-3xl font-semibold text-navy">Conferir antes de gravar</h1>
<p class="text-sm text-slate-500">{{ count($d['aulas']) }} aula(s) em {{ count($d['datas']) }} dia(s) para {{ count($d['turmas']) }} turma(s).</p></div>

@foreach ($d['avisos'] as $av)<p class="mt-3 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800">{{ $av }}</p>@endforeach
@if (count($d['datas']) > 2)<p class="mt-3 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800">O documento tem {{ count($d['datas']) }} dias; a etapa guarda só os dois primeiros (dia 1 e dia 2). Todas as aulas serão cadastradas com suas datas.</p>@endif
@if ($errors->any())<div class="mt-3 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

<form method="POST" action="{{ route('cronograma.confirmar') }}" class="mt-5 space-y-5">
    @csrf
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <label class="block max-w-xs text-xs font-semibold uppercase tracking-wider text-slate-400">Nome da etapa
            <input name="etapa_nome" value="{{ old('etapa_nome', $d['etapa_nome']) }}" maxlength="50" required class="{{ $sel }} mt-1 block w-full normal-case tracking-normal">
        </label>
        <p class="mt-1 text-xs text-slate-400">{{ implode(' e ', array_map(fn ($x) => date('d/m/Y', strtotime($x)), $d['datas'])) }}</p>
        <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($d['turmas'] as $i => $t)
                <div class="rounded-xl border border-slate-200 p-3">
                    <p class="text-sm font-semibold text-navy">{{ $t['rotulo'] }}</p>
                    <label class="mt-2 block text-xs text-slate-400">Turma cadastrada
                        <select name="turma[{{ $i }}]" class="{{ $sel }} mt-1 block w-full"><option value="">— não importar —</option>@foreach ($turmasDb as $tb)<option value="{{ $tb->id }}" @selected((string) old("turma.$i", $t['turma_id']) === (string) $tb->id)>{{ $tb->nome }}</option>@endforeach</select>
                    </label>
                    <label class="mt-2 block text-xs text-slate-400">Etapa da turma
                        <input name="encontro[{{ $i }}]" value="{{ old("encontro.$i", $t['encontro']) }}" maxlength="50" class="{{ $sel }} mt-1 block w-full">
                    </label>
                </div>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-3 py-2">Data</th><th class="px-3 py-2">Horário</th><th class="px-3 py-2">Turma</th><th class="px-3 py-2">Aula</th><th class="px-3 py-2">Professor(es)</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($d['aulas'] as $k => $a)
                <tr>
                    <td class="whitespace-nowrap px-3 py-2">{{ date('d/m/Y', strtotime($a['data'])) }}</td>
                    <td class="whitespace-nowrap px-3 py-2">{{ $a['inicio'] }}–{{ $a['termino'] }}</td>
                    <td class="px-3 py-2">{{ $d['turmas'][$a['turma']]['rotulo'] }}</td>
                    <td class="px-3 py-2">{{ $a['tema'] }}</td>
                    <td class="px-3 py-2">
                        @foreach ($a['profs'] as $j => $nome)
                            @php($v = old("prof.$k.$j", $a['prof_ids'][$j] ?? ''))
                            <select name="prof[{{ $k }}][{{ $j }}]" class="{{ $sel }} mb-1 block {{ $v ? '' : 'border-red-400 bg-red-50' }}"><option value="">{{ $nome }} — escolher…</option>@foreach ($profs as $p)<option value="{{ $p->id }}" @selected((string) $v === (string) $p->id)>{{ $p->apelido }}</option>@endforeach</select>
                        @endforeach
                        @if (! $a['profs'])<select name="prof[{{ $k }}][0]" class="{{ $sel }} border-red-400 bg-red-50"><option value="">Sem professor no documento — escolher…</option>@foreach ($profs as $p)<option value="{{ $p->id }}">{{ $p->apelido }}</option>@endforeach</select>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex items-center gap-3"><button class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900 shadow" onclick="return confirm('Criar a etapa e as aulas?')">Criar etapa e aulas</button><a href="{{ route('cronograma.importar') }}" class="text-sm text-slate-500 underline">Voltar</a></div>
</form>
@endsection
