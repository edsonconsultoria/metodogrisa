@props(['c', 'valor' => null, 'opcoes' => [], 'atual' => []])
@php
    $n = $c['nome'];
    $base = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40';
    $req = $c['obrigatorio'] ? 'required' : '';
@endphp
<label class="block text-sm font-medium text-navy">{{ $c['rotulo'] }}@if ($c['obrigatorio'])<span class="text-red-500"> *</span>@endif</label>
@switch($c['tipo'])
    @case('longo')<textarea name="{{ $n }}" rows="4" {{ $req }} class="{{ $base }}">{{ $valor }}</textarea>@break
    @case('html')
        <div x-data="{ fonte: false, html: @js((string) $valor) }" class="mt-1 rounded-xl border border-slate-300">
            <div class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 p-1.5 text-xs">
                @foreach ([['bold', 'N'], ['italic', 'I'], ['underline', 'S'], ['insertUnorderedList', '• Lista'], ['insertOrderedList', '1. Lista'], ['removeFormat', 'Limpar']] as [$cmd, $t])
                    <button type="button" x-show="!fonte" @mousedown.prevent="document.execCommand('{{ $cmd }}')" class="rounded px-2.5 py-1 font-semibold hover:bg-white">{{ $t }}</button>
                @endforeach
                <button type="button" x-show="!fonte" @mousedown.prevent="let u = prompt('Endereço do link (https://…)'); if (u) document.execCommand('createLink', false, u)" class="rounded px-2.5 py-1 font-semibold hover:bg-white">Link</button>
                <button type="button" @click="fonte = !fonte; if (!fonte) $refs.ed.innerHTML = html" class="ml-auto rounded px-2.5 py-1 font-semibold text-gold-700 hover:bg-white" x-text="fonte ? 'Visual' : 'HTML'"></button>
            </div>
            <div x-ref="ed" x-show="!fonte" contenteditable="true" @input="html = $refs.ed.innerHTML" x-init="$refs.ed.innerHTML = html" class="conteudo-rico min-h-[8rem] p-3 text-sm focus:outline-none"></div>
            <textarea x-show="fonte" x-model="html" rows="8" class="w-full rounded-b-xl p-3 font-mono text-xs focus:outline-none"></textarea>
            <input type="hidden" name="{{ $n }}" :value="html">
        </div>
        @break
    @case('bool')<div class="mt-2"><input type="hidden" name="{{ $n }}" value="0"><input type="checkbox" name="{{ $n }}" value="1" @checked($valor) class="h-5 w-5 rounded border-slate-300 text-gold-600"></div>@break
    @case('sel')
        <select name="{{ $n }}" {{ $req }} class="{{ $base }}">@if (! $c['obrigatorio'] || ! isset($c['opcoes']['']))<option value="">—</option>@endif
            @foreach ($c['opcoes'] as $v => $t)<option value="{{ $v }}" @selected((string) $valor === (string) $v)>{{ $t }}</option>@endforeach</select>@break
    @case('rel')
        @if ($atual || ! $opcoes)
            <div x-data="busca(@js($c['mod']), @js((string) $valor), @js($atual[$valor] ?? ''))" class="relative">
                <input type="hidden" name="{{ $n }}" :value="id">
                <input type="text" x-model="texto" @input.debounce.300ms="procurar()" @focus="aberto = true" placeholder="Digite para buscar…" autocomplete="off" class="{{ $base }}" {{ $req }}>
                <button type="button" x-show="id" @click="id = ''; texto = ''" class="absolute right-3 top-3.5 text-xs text-slate-400">limpar</button>
                <ul x-show="aberto && itens.length" x-cloak @click.outside="aberto = false" class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-lg">
                    <template x-for="i in itens" :key="i.id"><li @click="id = i.id; texto = i.texto; aberto = false" class="cursor-pointer px-3 py-2 hover:bg-gold-500/10" x-text="i.texto"></li></template>
                </ul>
            </div>
        @else
            <select name="{{ $n }}" {{ $req }} class="{{ $base }}"><option value="">—</option>@foreach ($opcoes as $v => $t)<option value="{{ $v }}" @selected((string) $valor === (string) $v)>{{ $t }}</option>@endforeach</select>
        @endif
        @break
    @case('data')<input type="date" name="{{ $n }}" value="{{ $valor ? substr($valor, 0, 10) : '' }}" {{ $req }} class="{{ $base }}">@break
    @case('datahora')<input type="datetime-local" name="{{ $n }}" value="{{ $valor ? date('Y-m-d\TH:i', strtotime($valor)) : '' }}" {{ $req }} class="{{ $base }}">@break
    @case('hora')<input type="time" name="{{ $n }}" value="{{ $valor ? substr($valor, 0, 5) : '' }}" {{ $req }} class="{{ $base }}">@break
    @case('int')<input type="number" step="1" name="{{ $n }}" value="{{ $valor }}" {{ $req }} class="{{ $base }}">@break
    @case('dec')<input type="text" inputmode="decimal" name="{{ $n }}" value="{{ $valor !== null && $valor !== '' ? number_format((float) $valor, 2, ',', '') : '' }}" {{ $req }} class="{{ $base }}">@break
    @case('email')<input type="email" name="{{ $n }}" value="{{ $valor }}" {{ $req }} class="{{ $base }}">@break
    @case('url')<input type="url" name="{{ $n }}" value="{{ $valor }}" placeholder="https://" {{ $req }} class="{{ $base }}">@break
    @case('senha')<input type="password" name="{{ $n }}" autocomplete="new-password" class="{{ $base }}">@break
    @case('cor')<input type="color" name="{{ $n }}" value="{{ $valor ?: '#001D44' }}" class="mt-1 h-10 w-20 rounded border border-slate-300">@break
    @case('arquivos')
        @php($itens = \App\Services\Arquivos::lista($valor))
        @foreach ($itens as $a)<label class="mt-2 flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs"><a href="{{ \App\Services\Arquivos::url($a['file']) }}" target="_blank" class="flex-1 truncate underline">{{ $a['name'] }}</a><input type="checkbox" name="{{ $n }}_remover[]" value="{{ $a['file'] }}"> remover</label>@endforeach
        <input type="file" name="{{ $n }}_novos[]" multiple class="mt-2 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-navy file:px-4 file:py-2 file:text-white">@break
    @case('arquivo')
        @if ($valor)<p class="mt-2 text-xs"><a href="{{ \App\Services\Arquivos::url($valor) }}" target="_blank" class="underline">{{ basename($valor) }}</a> <label class="ml-3"><input type="checkbox" name="{{ $n }}_remover" value="1"> remover</label></p>@endif
        <input type="file" name="{{ $n }}" class="mt-2 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-navy file:px-4 file:py-2 file:text-white">@break
    @case('imagem_site')
        @if ($valor)<img src="{{ \App\Services\Arquivos::url($valor, config('sistema.site_produtos_url')) }}" class="mt-2 h-28 rounded-lg border">@endif
        <input type="file" name="{{ $n }}" accept="image/*" class="mt-2 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-navy file:px-4 file:py-2 file:text-white">@break
    @default<input type="text" name="{{ $n }}" value="{{ $valor }}" {{ $req }} class="{{ $base }}">
@endswitch
@isset($c['ajuda'])<p class="mt-1 text-xs text-slate-400">{{ $c['ajuda'] }}</p>@endisset
@error($n)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
