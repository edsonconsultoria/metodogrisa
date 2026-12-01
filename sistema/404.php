<?php
/*
 * Página 404 da raiz do domínio (sistema legado e entrada dos demais sistemas).
 * Autônoma: usada pelo servidor via ".htaccess" (ErrorDocument 404) e pelo index.php.
 */
http_response_code(404);
$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$base = '';
$uri = (string) parse_url($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$pedido = trim(rawurldecode($uri), '/');
$mapa = [
    'Sistema administrativo (novo)' => [['Entrar no sistema', '/sistema/'], ['Dashboard', '/sistema/'], ['Etapas e cronograma', '/sistema/m/etapas'], ['Turmas', '/sistema/m/turmas'], ['Pessoas', '/sistema/m/pessoas']],
    'Portal do aluno' => [['Portal do aluno', '/aluno/'], ['Aulas', '/aluno/aulas'], ['Provas', '/aluno/provas'], ['Documentos', '/aluno/documentos']],
    'Site do Instituto' => [['Início do site', '/metodogrisa/'], ['Cursos', '/metodogrisa/cursos'], ['Loja', '/metodogrisa/loja'], ['Contato', '/metodogrisa/contato'], ['Agendamento de terapia', '/metodogrisa/agendamento-de-terapia']],
    'Sistema anterior' => [['Entrar (login)', '/login.php'], ['Painel', '/index.php'], ['Pessoas', '/index.php?module=pessoas&action=list'], ['Cursos', '/index.php?module=cursos&action=list'], ['Financeiro', '/index.php?module=financeiro&action=dashboard'], ['Manual', '/index.php?module=manual&action=list']],
    'Inscrições' => [['Inscrição em turma', '/inscricao.php']],
];
$inicio = '/login.php';
$logo = '/sistema/img/logo.png';
$norm = function ($s) {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $s) ?: (string) $s;
    return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($s)));
};
// sugestões: compara o endereço digitado com o caminho e o nome de cada página do mapa
$alvo = $norm($pedido);
$sugestoes = [];
if ($alvo !== '') {
    foreach ($mapa as $grupo => $itens) {
        foreach ($itens as [$nome, $caminho]) {
            $completo = $caminho; $caminho = strtok($caminho, '?');
            similar_text($alvo, $norm($caminho), $p1);
            similar_text($alvo, $norm($nome), $p2);
            $ult = $norm(basename($pedido));
            similar_text($ult, $norm(basename($caminho)), $p3);
            $nota = max($p1, $p2, $p3);
            if ($ult !== '' && (str_contains($norm($nome), $ult) || str_contains($norm($caminho), $ult))) {
                $nota = max($nota, 75);
            }
            if ($nota >= 45) {
                $sugestoes[$completo] = [$nome, $grupo, $nota];
            }
        }
    }
    uasort($sugestoes, fn ($a, $b) => $b[2] <=> $a[2]);
    $sugestoes = array_slice($sugestoes, 0, 3, true);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Página não encontrada | Método Grisa</title>
    <link rel="icon" href="<?= $e($logo) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Poppins', 'sans-serif'], serif: ['"Playfair Display"', 'serif'] },
            colors: { ink: '#1D1D36', navy: { DEFAULT: '#001D44', 900: '#00122b', 800: '#001D44', 700: '#0a2a5c' }, gold: { 300: '#f8e68a', 400: '#f7dc5e', 500: '#F5D536', 600: '#d4af37', 700: '#b8921e' } },
            backgroundImage: { 'gold-grad': 'linear-gradient(135deg,#b8921e 0%,#F5D536 50%,#d4af37 100%)' },
        } } }
    </script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-ink antialiased">
<header class="bg-navy-900 text-white">
    <div class="mx-auto flex max-w-6xl items-center gap-3 px-6 py-4">
        <img src="<?= $e($logo) ?>" alt="" class="h-10 w-10" onerror="this.style.display='none'">
        <span class="font-serif text-lg font-semibold">Método Grisa</span>
    </div>
</header>

<main class="mx-auto max-w-6xl px-6 py-12">
    <section class="text-center">
        <p class="font-serif text-8xl font-bold leading-none text-transparent bg-clip-text bg-gold-grad">404</p>
        <h1 class="mt-4 font-serif text-3xl font-semibold text-navy">Não encontramos esta página</h1>
        <p class="mx-auto mt-2 max-w-xl text-slate-600">O endereço <span class="break-all rounded bg-slate-200 px-2 py-0.5 font-mono text-sm">/<?= $e($pedido) ?></span> não existe ou mudou de lugar. Use o mapa abaixo para chegar ao lugar certo.</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="<?= $e($base.$inicio) ?>" class="rounded-full bg-gold-grad px-6 py-2.5 text-sm font-semibold text-navy-900 shadow">Ir para o início</a>
            <a href="javascript:history.length > 1 ? history.back() : (location.href = '<?= $e($base.$inicio) ?>')" class="rounded-full border border-navy px-6 py-2.5 text-sm font-semibold text-navy hover:bg-navy hover:text-white">Voltar à página anterior</a>
        </div>
    </section>

    <?php if ($sugestoes): ?>
    <section class="mx-auto mt-10 max-w-2xl rounded-2xl border border-gold-600/40 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-gold-700">Você quis dizer…</h2>
        <ul class="mt-3 space-y-2">
            <?php foreach ($sugestoes as $caminho => [$nome, $grupo]): ?>
            <li><a href="<?= $e($base.$caminho) ?>" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm hover:bg-gold-300/40"><span class="font-semibold text-navy"><?= $e($nome) ?></span><span class="text-xs text-slate-500"><?= $e($grupo) ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <section class="mt-12">
        <h2 class="font-serif text-2xl font-semibold text-navy">Mapa do site</h2>
        <p class="text-sm text-slate-500">Todas as áreas disponíveis, agrupadas por assunto.</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($mapa as $grupo => $itens): ?>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="border-b border-gold-600/40 pb-2 text-xs font-semibold uppercase tracking-wider text-gold-700"><?= $e($grupo) ?></h3>
                <ul class="mt-3 space-y-1">
                    <?php foreach ($itens as [$nome, $caminho]): ?>
                    <li><a href="<?= $e($base.$caminho) ?>" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-navy hover:bg-slate-100"><span class="text-gold-600">›</span><?= $e($nome) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    
</main>
</body>
</html>
