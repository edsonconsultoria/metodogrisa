<nav class="space-y-1 px-3 pb-8 text-sm">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 font-medium {{ request()->routeIs('dashboard') ? 'bg-gold-grad text-navy-900' : 'text-white/80 hover:bg-white/5 hover:text-gold-500' }}">Dashboard</a>
    @foreach ($menu as $grupo => $itens)
        <div x-data="{ aberto: {{ $grupo === $grupoAtual ? 'true' : 'false' }} }">
            <button type="button" @click="aberto = !aberto" class="flex w-full items-center justify-between rounded-xl px-4 py-2.5 font-medium text-white/80 hover:bg-white/5 hover:text-gold-500">
                {{ $grupo }}<svg class="h-4 w-4 transition" :class="aberto && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 9l6 6 6-6"/></svg>
            </button>
            <div x-show="aberto" x-cloak class="ml-3 space-y-0.5 border-l border-white/10 pl-3">
                @foreach ($itens as $slug => $titulo)
                    <a href="{{ route('modulo.index', $slug) }}" class="block rounded-lg px-3 py-1.5 {{ $slug === $slugAtual ? 'bg-gold-500/20 font-semibold text-gold-500' : 'text-white/65 hover:text-white' }}">{{ $titulo }}</a>
                @endforeach
                @foreach (\App\Services\Extras::do($grupo, $u) as [$t, $rota])
                    <a href="{{ route($rota) }}" class="block rounded-lg px-3 py-1.5 {{ request()->routeIs($rota) ? 'bg-gold-500/20 font-semibold text-gold-500' : 'text-white/65 hover:text-white' }}">{{ $t }}</a>
                @endforeach
            </div>
        </div>
    @endforeach
    <a href="{{ route('manual') }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 font-medium text-white/80 hover:bg-white/5 hover:text-gold-500">Manual</a>
    <a href="{{ route('perfil') }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 font-medium text-white/80 hover:bg-white/5 hover:text-gold-500">Alterar minha senha</a>
</nav>
