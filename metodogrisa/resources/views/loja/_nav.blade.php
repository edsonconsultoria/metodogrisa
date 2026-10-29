<div class="border-b border-slate-200 bg-mist/50">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-4 py-3 text-sm sm:px-6">
        <a href="{{ route('loja.index') }}" class="rounded-full px-4 py-1.5 {{ request()->routeIs('loja.index') ? 'bg-navy text-white' : 'text-navy hover:bg-white' }}">Home da loja</a>
        <a href="{{ route('loja.categoria', 'livros') }}" class="rounded-full px-4 py-1.5 {{ request()->is('loja/categoria/livros') ? 'bg-navy text-white' : 'text-navy hover:bg-white' }}">Livros</a>
        <a href="{{ route('loja.categoria', 'cd-audios') }}" class="rounded-full px-4 py-1.5 {{ request()->is('loja/categoria/cd-audios') ? 'bg-navy text-white' : 'text-navy hover:bg-white' }}">CD Áudios Dr. Pedro A. Grisa</a>
    </div>
</div>
