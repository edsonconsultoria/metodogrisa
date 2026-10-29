<?php

namespace App\Support;

class Html
{
    private const PERMITIDAS = '<p><br><b><strong><i><em><u><s><ul><ol><li><a><img><span><div><sub><sup><table><thead><tbody><tr><td><th><h1><h2><h3><h4><blockquote><pre><code>';

    /**
     * Conteúdo de enunciados/alternativas vem de editor HTML da equipe; removemos scripts, eventos e URLs perigosas.
     */
    public static function limpo(?string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed)\b.*?</\1>#is', '', (string) $html);
        $html = strip_tags($html, self::PERMITIDAS);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/\s(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*\2/i', '', $html);

        return $html;
    }

    public static function youtubeId(?string $url): ?string
    {
        if ($url && preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public static function urlSegura(?string $url): ?string
    {
        $url = trim((string) $url);

        return ($url !== '' && preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) ? $url : null;
    }

    /** Lê o campo "arquivos"/"documentos" (JSON ou texto simples) e devolve lista com nome, url e tamanho. */
    public static function arquivos(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        $itens = json_decode($raw, true);
        if (! is_array($itens)) {
            preg_match_all('/\{"name"\s*:\s*"(.*?)"\s*,\s*"file"\s*:\s*"(.*?)"(.*?)\}/i', $raw, $m, PREG_SET_ORDER);
            $itens = array_map(fn ($x) => ['name' => stripslashes($x[1]), 'file' => stripslashes($x[2]), 'size' => preg_match('/"size"\s*:\s*(\d+)/', $x[3], $z) ? (int) $z[1] : 0], $m);
            if (! $itens) {
                $itens = [['name' => basename($raw), 'file' => $raw]];
            }
        }
        $base = rtrim(config('portal.uploads_url'), '/');
        $saida = [];
        foreach ($itens as $i) {
            $arquivo = trim((string) ($i['file'] ?? ''));
            if ($arquivo === '') {
                continue;
            }
            $url = preg_match('#^https?://#i', $arquivo) ? $arquivo : $base.'/'.implode('/', array_map('rawurlencode', explode('/', ltrim(str_replace('\\', '/', $arquivo), '/'))));
            $saida[] = [
                'nome' => trim((string) ($i['name'] ?? '')) ?: basename($arquivo),
                'url' => $url,
                'tamanho' => self::tamanho((int) ($i['size'] ?? 0)),
                'ext' => strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)),
            ];
        }

        return $saida;
    }

    public static function tamanho(int $bytes): string
    {
        if ($bytes <= 0) {
            return '';
        }
        $u = ['B', 'KB', 'MB', 'GB'];
        $p = min((int) floor(log($bytes, 1024)), 3);

        return number_format($bytes / (1024 ** $p), $p ? 1 : 0, ',', '.').' '.$u[$p];
    }
}
