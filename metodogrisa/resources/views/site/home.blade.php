@extends('layouts.app')
@section('title', 'Início')
@section('content')

<section class="relative overflow-hidden bg-navy-900 text-white">
    <div class="absolute inset-0 opacity-40" style="background:radial-gradient(circle at 85% 10%,#F5D536 0,transparent 30%),radial-gradient(circle at 0% 100%,#0a2a5c 0,transparent 50%)"></div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
        <div>
            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.3em] text-gold-500">Pós-graduação</p>
            <h1 class="font-serif text-4xl font-semibold leading-tight sm:text-5xl">Conheça o <span class="bg-gold-grad bg-clip-text text-transparent">Método Grisa</span></h1>
            <p class="mt-3 text-lg font-light uppercase tracking-widest text-white/80">Parapsicologia e Hipnoterapia</p>
            <p class="mt-6 max-w-xl leading-relaxed text-white/75">Nossos cursos são ministrados por especialistas altamente qualificados e atualizados, comprometidos com o estudo profundo e rigoroso da Parapsicologia. Cada profissional é dedicado a fornecer uma formação de excelência, garantindo um aprendizado enriquecedor e transformador.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contato') }}" class="rounded-full bg-gold-grad px-7 py-3 font-semibold text-navy-900 shadow-lg shadow-gold-500/20 transition hover:brightness-110">+ Informações</a>
                <a href="{{ route('cursos') }}" class="rounded-full border border-white/30 px-7 py-3 font-semibold transition hover:border-gold-500 hover:text-gold-500">Ver cursos</a>
            </div>
        </div>
        <div class="overflow-hidden rounded-3xl border border-gold-500/30 shadow-2xl shadow-black/40">
            <img src="{{ asset('img/site/banner-alto-2027.jpg') }}" alt="Curso de Formação em Parapsicologia Clínica e Hipnoterapia – Método Grisa 2027, 100% online" class="w-full">
        </div>
    </div>
</section>

<section class="bg-gold-grad py-4 text-navy-900">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 text-center sm:flex-row sm:px-6">
        <p class="font-semibold uppercase tracking-wider">Inscrições abertas · Julho 2026</p>
        <a href="{{ route('contato') }}" class="rounded-full bg-navy-900 px-6 py-2 text-sm font-semibold text-white transition hover:bg-navy">Saiba mais</a>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <x-titulo sobre="Funcionamento" titulo="Funcionamento das aulas" />
    <div class="mt-12 grid gap-10 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            <p class="leading-relaxed text-slate-700">O Curso de Formação do Parapsicólogo Clínico – Método Grisa tem duração de <strong>2 anos e 2 meses</strong> e pode ser realizado como curso de ensino livre ou pós-graduação.</p>
            <p class="rounded-2xl border-l-4 border-gold-500 bg-mist/60 p-5 font-medium text-navy">O início das aulas será no dia 13 de JUNHO de 2026.</p>
            <div>
                <h3 class="mb-2 text-sm font-bold uppercase tracking-widest text-gold-700">Carga horária</h3>
                <p class="text-slate-700">390h/aula + 100h de atividades extraclasse, incluindo o trabalho de conclusão, totalizando 490 horas.</p>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-bold uppercase tracking-widest text-gold-700">Público-alvo</h3>
                <p class="leading-relaxed text-slate-700">Graduados em áreas diversas, interessados no autoconhecimento e desenvolvimento pessoal, bem como no desenvolvimento de habilidades na área da Orientação Parapsicológica e Hipnoterapia. A pessoa que não possuir graduação completa necessitará passar por uma pré-seleção e receberá certificado pelo MÉTODO GRISA de Parapsicologia e Hipnoterapia.</p>
            </div>
            <div>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-widest text-gold-700">Como funcionam as aulas</h3>
                <ul class="space-y-3 text-slate-700">
                    @foreach (['Aulas mensais (uma vez por mês) de acordo com calendário pré-estabelecido.', 'As aulas são on-line e serão ministradas por meio da plataforma Zoom, serão gravadas e disponibilizadas na plataforma EaD.', 'O aluno desenvolverá atividades acadêmicas extraclasse no decorrer do curso.'] as $t)
                        <li class="flex gap-3"><span class="mt-1 flex h-5 w-5 flex-none items-center justify-center rounded-full bg-gold-500 text-[10px] font-bold text-navy-900">✓</span>{{ $t }}</li>
                    @endforeach
                </ul>
            </div>
            <a href="{{ route('contato') }}" class="inline-block rounded-full bg-navy px-7 py-3 font-semibold text-white transition hover:bg-gold-500 hover:text-navy-900">+ Informações</a>
        </div>
        <div class="grid grid-cols-3 gap-3 lg:col-span-2">
            @foreach (['aula-1.png', 'aula-2.png', 'aula-3.png'] as $i => $img)
                <img src="{{ asset('img/site/'.$img) }}" alt="Aula do Método Grisa" loading="lazy" class="h-full w-full rounded-2xl object-cover shadow-lg {{ $i === 1 ? 'mt-8' : '' }}">
            @endforeach
        </div>
    </div>
</section>

<section class="bg-mist/50 py-20">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2">
        <img src="{{ asset('img/site/grisa.jpg') }}" alt="Dr. Pedro Antônio Grisa" loading="lazy" class="mx-auto max-h-[34rem] rounded-3xl object-cover shadow-2xl">
        <div>
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.3em] text-gold-700">Biografia</p>
            <h2 class="font-serif text-4xl font-semibold text-navy">Dr. Pedro Antônio Grisa</h2>
            <div class="mt-4 h-1 w-16 rounded bg-gold-grad"></div>
            <p class="mt-6 leading-relaxed text-slate-700">Pedro Antônio Grisa foi um escritor, pesquisador, parapsicólogo clínico, fundador da Parapsicologia Independente ao qual chamou de Sistema Grisa.</p>
            <a href="{{ route('biografia') }}" class="mt-8 inline-block rounded-full bg-navy px-7 py-3 font-semibold text-white transition hover:bg-gold-500 hover:text-navy-900">Ler mais</a>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <x-titulo sobre="Loja oficial" titulo="Obras do Dr. Pedro A. Grisa" sub="Livros e CDs de áudio para aprofundar seu autoconhecimento." />
    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($destaques as $p)<x-produto-card :p="$p" />@endforeach
    </div>
    <div class="mt-10 text-center"><a href="{{ route('loja.index') }}" class="inline-block rounded-full border-2 border-navy px-8 py-3 font-semibold text-navy transition hover:bg-navy hover:text-white">Ver toda a loja</a></div>
</section>

<section class="bg-navy-900 py-20 text-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="text-center">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.3em] text-gold-500">#MomentosMG</p>
            <h2 class="font-serif text-3xl font-semibold sm:text-4xl">Nossas unidades</h2>
            <div class="mx-auto mt-4 h-1 w-16 rounded bg-gold-grad"></div>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                @foreach (['Florianópolis-SC', 'Erechim-RS', 'Volta Redonda-RJ'] as $u)<span class="rounded-full border border-gold-500/40 px-5 py-2 text-sm text-gold-300">{{ $u }}</span>@endforeach
            </div>
        </div>
        <div class="mt-12 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (['galeria-1.png', 'galeria-2.jpg', 'galeria-3.jpg', 'galeria-4.jpg', 'galeria-5.jpg', 'galeria-6.png', 'galeria-7.jpg'] as $g)
                <img src="{{ asset('img/site/'.$g) }}" alt="#MomentosMG" loading="lazy" class="aspect-[3/4] w-full rounded-2xl object-cover transition duration-500 hover:scale-[1.03]">
            @endforeach
            <a href="{{ config('grisa.contato.instagram') }}" target="_blank" rel="noopener" class="flex aspect-[3/4] items-center justify-center rounded-2xl bg-gold-grad p-4 text-center font-semibold text-navy-900">Siga #MétodoGrisa no Instagram</a>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <x-titulo titulo="Parceiros" />
    <div class="mt-10 flex flex-wrap items-center justify-center gap-10">
        @foreach (['parceiro-faial.png' => 'FAIAL', 'parceiro-fge.jpg' => 'FGE', 'parceiro-decolar.png' => 'Decolar'] as $img => $nome)
            <img src="{{ asset('img/site/'.$img) }}" alt="{{ $nome }}" loading="lazy" class="h-24 w-auto object-contain opacity-80 grayscale transition hover:opacity-100 hover:grayscale-0">
        @endforeach
    </div>
</section>

<section class="bg-gold-grad py-14">
    <div class="mx-auto max-w-3xl px-4 text-center">
        <h2 class="font-serif text-3xl font-semibold text-navy-900">Receba notícias</h2>
        <p class="mt-2 text-navy-900/80">Fique por dentro de todas as novidades.</p>
        <a href="{{ route('contato') }}" class="mt-6 inline-block rounded-full bg-navy-900 px-8 py-3 font-semibold text-white transition hover:bg-navy">Clique aqui</a>
    </div>
</section>
@endsection
