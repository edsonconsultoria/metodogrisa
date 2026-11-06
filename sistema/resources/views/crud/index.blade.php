@extends('layouts.admin')
@section('title', $m['titulo'])
@section('conteudo')
@php($ctl = app(\App\Http\Controllers\ModuloController::class))
@php($ro = ! empty($m['somente_leitura']))
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="font-serif text-3xl font-semibold text-navy">{{ $m['titulo'] }}</h1><p class="text-sm text-slate-500">{{ number_format($dados->total(), 0, ',', '.') }} registro(s)</p></div>
    <div class="flex flex-wrap gap-2">
        @includeIf('crud.topo.'.$m['slug'])
        <a href="{{ request()->fullUrlWithQuery(['exportar' => 1]) }}" class="rounded-full border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-slate-600 hover:border-gold-600">Exportar CSV</a>
        @if (! $ro && empty($m['sem_criar']))<a href="{{ route('modulo.create', $m['slug']) }}" class="rounded-full bg-gold-grad px-6 py-2 text-sm font-semibold text-navy-900 shadow">+ Novo</a>@endif
    </div>
</div>

<form method="GET" class="mt-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    @if ($m['busca'])<label class="min-w-[14rem] flex-1 text-xs font-semibold uppercase tracking-wider text-slate-400">Buscar<input name="q" value="{{ request('q') }}" placeholder="Digite para buscar…" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm normal-case tracking-normal text-ink"></label>@endif
    @foreach ($filtros as $f => $fil)
        <label class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $fil['rotulo'] }}
            <select name="f_{{ $f }}" class="mt-1 block max-w-[14rem] rounded-xl border border-slate-300 px-3 py-2 text-sm normal-case tracking-normal text-ink"><option value="">Todos</option>@foreach ($fil['opcoes'] as $v => $t)<option value="{{ $v }}" @selected((string) request('f_'.$f) === (string) $v)>{{ \Illuminate\Support\Str::limit($t, 60) }}</option>@endforeach</select>
        </label>
    @endforeach
    <button class="rounded-xl bg-navy px-5 py-2 text-sm font-semibold text-white">Filtrar</button>
    @if (request()->query())<a href="{{ route('modulo.index', $m['slug']) }}" class="py-2 text-sm text-slate-500 underline">Limpar</a>@endif
</form>

<form method="POST" action="{{ route('modulo.lote', $m['slug']) }}" x-data="{ n: 0 }" onsubmit="return confirm('Excluir os registros selecionados? Esta ação não pode ser desfeita.')">
    @csrf
    <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-16 px-3 py-3">Ações</th>
                    @unless ($ro)<th class="w-10 px-3 py-3"><input type="checkbox" @change="document.querySelectorAll('.sel').forEach(c => { c.checked = $event.target.checked }); n = document.querySelectorAll('.sel:checked').length"></th>@endunless
                    @foreach ($m['lista'] as $col)
                        @php($c = $m['campos'][$col] ?? ['rotulo' => ucfirst($col)])
                        <th class="whitespace-nowrap px-3 py-3"><a href="{{ request()->fullUrlWithQuery(['ordenar' => $col, 'dir' => request('ordenar') === $col && request('dir') !== 'desc' ? 'desc' : 'asc']) }}" class="hover:text-gold-700">{{ $c['rotulo'] }} @if (request('ordenar') === $col){{ request('dir') === 'desc' ? '↓' : '↑' }}@endif</a></th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dados as $l)
                    @php($id = $l->{$m['pk']})
                    <tr class="hover:bg-gold-500/5">
                        <td class="px-3 py-2.5"><x-acoes-lista>
                            <a href="{{ route('modulo.show', [$m['slug'], $id]) }}" class="text-navy hover:text-gold-700">Visualizar</a>
                            @unless ($ro)<a href="{{ route('modulo.edit', [$m['slug'], $id]) }}" class="text-navy hover:text-gold-700">Editar</a>@endunless
                            @includeIf('crud.lista.'.$m['slug'])
                        </x-acoes-lista></td>
                        @unless ($ro)<td class="px-3 py-2.5"><input type="checkbox" name="ids[]" value="{{ $id }}" class="sel" @change="n = document.querySelectorAll('.sel:checked').length"></td>@endunless
                        @foreach ($m['lista'] as $col)
                            <td class="max-w-xs truncate px-3 py-2.5 {{ $loop->first ? 'font-medium text-navy' : 'text-slate-600' }}">
                                @if ($loop->first)<a href="{{ route('modulo.show', [$m['slug'], $id]) }}" class="hover:text-gold-700 hover:underline">{{ $ctl->valor($m, $l, $col, $rels) ?: '#'.$id }}</a>@else{{ $ctl->valor($m, $l, $col, $rels) }}@endif
                            </td>
                        @endforeach

                    </tr>
                @empty
                    <tr><td colspan="{{ count($m['lista']) + ($ro ? 1 : 2) }}" class="px-3 py-12 text-center text-slate-400">Nenhum registro encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @unless ($ro)<div x-show="n > 0" x-cloak class="mt-3 flex items-center gap-3 text-sm"><input type="hidden" name="acao" value="excluir"><span class="text-slate-500" x-text="n + ' selecionado(s)'"></span><button class="rounded-full bg-red-600 px-5 py-2 font-semibold text-white">Excluir selecionados</button></div>@endunless
</form>
@if ($m['slug'] === 'etapas' && ! $ro)
    @foreach ($dados as $registro)
        <form id="copiar-etapa-{{ $registro->id }}" method="POST" action="{{ route('modulo.copiar', ['etapas', $registro->id]) }}">@csrf</form>
        <form id="excluir-etapa-{{ $registro->id }}" method="POST" action="{{ route('modulo.destroy', ['etapas', $registro->id]) }}" onsubmit="return confirm('Tem certeza que deseja excluir este registro?')">@csrf @method('DELETE')</form>
    @endforeach
@endif
<div class="mt-5">{{ $dados->links() }}</div>
@endsection
