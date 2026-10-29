@props(['nome', 'rotulo', 'tipo' => 'text', 'auto' => null])
<label class="block text-sm font-medium text-navy">{{ $rotulo }}
    <input type="{{ $tipo }}" name="{{ $nome }}" @if($tipo !== 'password') value="{{ old($nome) }}" @endif @if($auto) autocomplete="{{ $auto }}" @endif required
        class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-ink focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">
    @error($nome)<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
</label>
