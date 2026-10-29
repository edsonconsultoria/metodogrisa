@extends('layouts.app')
@section('title', 'Sobre nós')
@section('content')
<x-hero sobre="Instituto" titulo="Método Grisa" sub="Sobre nós" />

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <div class="grid gap-12 lg:grid-cols-3">
        <div class="prose-grisa space-y-0 text-slate-700 lg:col-span-2">
            <p>Somos um Instituto que oferece Cursos, palestras, e atendimento individual e de casal tanto presencial, como online. Formamos Parapsicólogos clínicos e hipnoterapeutas, oferecemos formação em HipnoAlquimia e Transmutação Emocional, além da nova e mais recente formação em psicoterapia do Método Grisa.</p>
            <p>O Instituto Método Grisa, sob a direção de César A. Grisa e a Juliana Ferreira Paiva, foi criado após anos de colaboração com o IPAPPI, instituto esse, fundado em 1984 pelo Dr. Pedro A. Grisa e sua esposa Adelaide Therezinha Pozza Grisa, sendo ambos pais e mentores de seu filho que por muitos anos foi o Diretor e principal colaborador nas pesquisas e construção do assim chamado Sistema Grisa.</p>
            <p>O Professor César exerceu desde sua formação em Psicologia no ano de 1996, um papel de suma importância para o Instituto de seus pais. Foi o primeiro Parapsicólogo desse Instituto a se tornar especialista em Análise Bioeletrográfica ou Kiliangrafia (foto da aura) e profundo conhecedor em Psicanálise, Bioenergética e Psicologia analítica junguiana. Parapsicólogo diplomado, por anos de atuação, por seu pai, passou a dar aulas já em 1996 no CAOP – Curso de Aperfeiçoamento e Orientação Parapsicológica. Em 2006 obteve o título de especialista em Parapsicologia pela UNIVALI. Participou da revisão de todas as obras escritas por seu pai e da construção de áudios, vídeos e documentários. Por muito tempo foi o idealizador e criador de materiais gráficos, capas de livros e de áudios, além de desenvolver as estratégias de marketing para o IPAPPI em todo o tempo que se dedicou para esse Instituto.</p>
            <p>O Dr. Pedro A. Grisa sempre buscou desenvolver uma Parapsicologia Científica Independente e Aplicada, trilhando caminhos mais científicos e matemáticos possíveis, sem se permitir ficar às margens de um conhecimento somente abstrato, teórico e subjetivo. Assim como nosso Mestre e Mentor, sempre buscamos criar caminhos de maior aplicação prática desses conhecimentos, buscando beneficiar o ser humano em todas as suas instâncias e dimensões.</p>
            <p>O Instituto Método Grisa conta com uma equipe renomada de professores e colaboradores e oferece Cursos, palestras, mentoria e em diversas áreas do desenvolvimento humano.</p>
            <p>A Parapsicologia Clínica do Método Grisa entende que todos os fenômenos paranormais, como também os problemas de saúde, são produzidos pela mente humana, sendo essa mente, extrafísica, indo muito além do cérebro e sistema nervoso.</p>
            <p>Somos um Instituto de Parapsicologia Clínica que se fundamenta em um método científico independente, sistêmico, psicanalítico, espiritualista e integrativo.</p>
            <blockquote class="my-8 rounded-2xl border-l-4 border-gold-500 bg-mist/60 p-6 font-serif text-xl italic text-navy">“Somos muito mais que um corpo (cérebro), somos uma Mente (energia) em conexão com o TODO! Somos um espírito habitando um corpo físico e em evolução permanente, em busca de conviver em harmonia e sintonia com as leis cósmicas e universais!”<footer class="mt-3 font-sans text-sm not-italic font-semibold text-gold-700">César A. Grisa</footer></blockquote>
        </div>
        <aside class="space-y-4">
            @foreach (['sobre-1.png', 'sobre-2.png', 'sobre-3.jpg'] as $img)
                <img src="{{ asset('img/site/'.$img) }}" alt="Instituto Método Grisa" loading="lazy" class="max-h-96 w-full rounded-2xl object-cover shadow-lg">
            @endforeach
        </aside>
    </div>
</section>

<section class="bg-navy-900 py-20 text-white">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 md:grid-cols-3">
        <div class="rounded-3xl border border-gold-500/30 bg-white/5 p-8"><h3 class="mb-3 font-serif text-2xl text-gold-500">Missão</h3><p class="leading-relaxed text-white/80">Eliminar os fantasmas mentais, através de uma compreensão plena e holística, contribuindo para uma maior harmonização e evolução do Ser Humano.</p></div>
        <div class="rounded-3xl border border-gold-500/30 bg-white/5 p-8"><h3 class="mb-3 font-serif text-2xl text-gold-500">Visão</h3><p class="leading-relaxed text-white/80">Ser um Instituto referência na área da Parapsicologia Clínica e Hipnoterapia e formar profissionais especialistas na mente Humana em todo o mundo!</p></div>
        <div class="rounded-3xl border border-gold-500/30 bg-white/5 p-8"><h3 class="mb-3 font-serif text-2xl text-gold-500">Valores</h3>
            <ul class="space-y-1 text-white/80">@foreach (['Inovação', 'Qualidade e Excelência', 'Simplicidade e Transparência', 'Humanismo', 'Criatividade', 'Equilíbrio'] as $v)<li>• {{ $v }}</li>@endforeach</ul>
            <p class="mt-3 text-sm leading-relaxed text-white/80">E acima de tudo, muito amor ao que fazemos, respeito a todas as crenças e Fé em Deus!</p></div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <x-titulo sobre="Quem faz o Método Grisa" titulo="Equipe docente" />
    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($equipe as $m)
            <div class="rounded-2xl border border-slate-200 p-6 transition hover:border-gold-500 hover:shadow-lg">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-navy font-serif text-xl text-gold-500">{{ mb_substr(preg_replace('/^(Esp\.|Dra?\.|Me\.|Msc\.)\s*/', '', $m['nome']), 0, 1) }}</div>
                <h3 class="font-semibold text-navy">{{ $m['nome'] }}</h3>
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-700">{{ $m['cargo'] }}</p>
                @isset($m['email'])<p class="mt-3 break-all text-sm text-slate-600"><a href="mailto:{{ $m['email'] }}" class="hover:text-gold-700">{{ $m['email'] }}</a></p>@endisset
                @isset($m['fone'])<p class="text-sm text-slate-600">{{ $m['fone'] }}</p>@endisset
            </div>
        @endforeach
    </div>
</section>
@endsection
