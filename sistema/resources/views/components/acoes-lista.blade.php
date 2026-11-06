<div class="acoes-lista inline-block text-left" data-acoes-lista>
    <button type="button" data-acoes-toggle aria-expanded="false" aria-label="Ações do registro"
        class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-navy hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-gold-600">
        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
    </button>
    <div data-acoes-painel hidden aria-label="Ações do registro"
        class="menu-acoes fixed z-50 min-w-[10rem] rounded-xl border border-slate-200 bg-white p-1 text-left text-sm font-normal normal-case tracking-normal shadow-xl">
        {{ $slot }}
    </div>
</div>
