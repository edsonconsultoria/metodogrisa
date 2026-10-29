@props(['p'])
<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
    <a href="{{ route('loja.produto', $p) }}" class="relative block aspect-[3/4] overflow-hidden bg-mist">
        <img src="{{ $p->imagem_url }}" alt="{{ $p->nome_formatado }}" loading="lazy" class="h-full w-full object-contain p-4 transition duration-500 group-hover:scale-105">
        @if ($p->destaque)<span class="absolute left-3 top-3 rounded-full bg-gold-500 px-3 py-1 text-[11px] font-bold uppercase text-navy-900">Destaque</span>@endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="mb-2 line-clamp-2 min-h-[2.75rem] text-sm font-semibold leading-snug text-navy">
            <a href="{{ route('loja.produto', $p) }}">{{ $p->nome_formatado }}</a>
        </h3>
        <p class="text-xl font-bold text-navy">R$ {{ number_format($p->preco, 2, ',', '.') }}</p>
        <p class="mb-4 text-xs text-slate-500">ou 12x de R$ {{ $p->parcela }}</p>
        <form method="POST" action="{{ route('carrinho.adicionar', $p) }}" class="mt-auto">
            @csrf
            @if ($p->estoque !== null && $p->estoque <= 0)
                <span class="block w-full rounded-full bg-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-500">Esgotado</span>
            @else
                <button class="w-full rounded-full bg-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-gold-500 hover:text-navy-900">Comprar</button>
            @endif
        </form>
    </div>
</article>
