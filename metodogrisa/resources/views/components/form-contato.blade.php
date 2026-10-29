@props(['tipo' => 'contato', 'botao' => 'Enviar', 'mensagem' => true])
<form method="POST" action="{{ route('contato.enviar') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="tipo" value="{{ $tipo }}">
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium text-navy">Nome completo
            <input name="nome" value="{{ old('nome') }}" required class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">
            @error('nome')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium text-navy">Telefone
            <input name="telefone" value="{{ old('telefone') }}" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">
        </label>
    </div>
    <label class="block text-sm font-medium text-navy">E-mail
        <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">
        @error('email')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    @if ($mensagem)
        <label class="block text-sm font-medium text-navy">Mensagem
            <textarea name="mensagem" rows="5" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-gold-600 focus:outline-none focus:ring-2 focus:ring-gold-500/40">{{ old('mensagem') }}</textarea>
        </label>
    @endif
    <button class="rounded-full bg-gold-grad px-8 py-3 font-semibold text-navy-900 shadow transition hover:brightness-110">{{ $botao }}</button>
</form>
