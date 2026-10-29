<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Portal') | Sistema Administrativo Método Grisa</title>
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Poppins', 'sans-serif'], serif: ['"Playfair Display"', 'serif'] },
            colors: { ink: '#1D1D36', navy: { DEFAULT: '#001D44', 900: '#00122b', 800: '#001D44', 700: '#0a2a5c' }, gold: { 300: '#f8e68a', 400: '#f7dc5e', 500: '#F5D536', 600: '#d4af37', 700: '#b8921e' }, mist: '#E8E6E6' },
            backgroundImage: { 'gold-grad': 'linear-gradient(135deg,#b8921e 0%,#F5D536 50%,#d4af37 100%)' },
        } } }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}.conteudo-rico img{max-width:100%;height:auto}.conteudo-rico p{margin-bottom:.6rem}.conteudo-rico table{border-collapse:collapse}.conteudo-rico td,.conteudo-rico th{border:1px solid #cbd5e1;padding:.25rem .5rem}</style>
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('busca', (modulo, id, texto) => ({
            id, texto, itens: [], aberto: false,
            async procurar() {
                if (this.texto.length < 2) { this.itens = []; return; }
                const r = await fetch(`${@json(url('/m'))}/${modulo}/opcoes?q=${encodeURIComponent(this.texto)}`, { headers: { Accept: 'application/json' } });
                this.itens = await r.json(); this.aberto = true;
            },
        }));
    });
</script>
@stack('head')
</head>
@yield('corpo')
</html>
