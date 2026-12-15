<?php
// app/helpers/html_seguro.php — limpa HTML vindo de editores (Trumbowyg) antes de gravar.
// Mantém só formatação de texto, listas, tabelas, links e imagens; remove scripts, estilos, eventos e URLs perigosas.

if (!function_exists('html_seguro')) {
    function html_seguro(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        static $permitidas = [
            'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [], 'blockquote' => [], 'pre' => [], 'code' => [],
            'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'del' => [], 's' => [], 'strike' => [],
            'sup' => [], 'sub' => [], 'small' => [], 'mark' => [],
            'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
            'ul' => [], 'ol' => [], 'li' => [],
            'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
            'a' => ['href', 'title', 'target'], 'img' => ['src', 'alt', 'title', 'width', 'height'],
        ];
        // Removidas junto com o conteúdo
        static $descartar = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'svg', 'math', 'noscript', 'template'];

        // "<" solto no texto (ex.: "x < y") vira entidade, para o parser não descartá-lo
        $html = preg_replace('/<(?![a-zA-Z\/!])/', '&lt;', $html);

        $doc = new DOMDocument();
        $anterior = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $raiz = $doc->getElementById('__raiz');
        if (!$raiz) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
        }

        $limpar = function (DOMNode $no) use (&$limpar, $permitidas, $descartar, $doc): void {
            foreach (iterator_to_array($no->childNodes) as $filho) {
                if ($filho instanceof DOMComment || $filho instanceof DOMProcessingInstruction) {
                    $no->removeChild($filho);
                    continue;
                }
                if (!$filho instanceof DOMElement) {
                    continue;
                }
                $tag = strtolower($filho->nodeName);
                if (in_array($tag, $descartar, true)) {
                    $no->removeChild($filho);
                    continue;
                }
                $limpar($filho);
                if (!isset($permitidas[$tag])) {
                    // Tag desconhecida: mantém o conteúdo, tira a tag
                    while ($filho->firstChild) {
                        $no->insertBefore($filho->firstChild, $filho);
                    }
                    $no->removeChild($filho);
                    continue;
                }
                foreach (iterator_to_array($filho->attributes) as $attr) {
                    $nome = strtolower($attr->nodeName);
                    if (!in_array($nome, $permitidas[$tag], true)) {
                        $filho->removeAttribute($attr->nodeName);
                        continue;
                    }
                    if ($nome === 'href' || $nome === 'src') {
                        $url = trim(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($attr->nodeValue, ENT_QUOTES, 'UTF-8')));
                        $ok = preg_match('#^(https?:|mailto:|tel:|/|\#|\.{0,2}/?[\w\-]+[\w\-./?=&%]*$)#i', $url)
                            || ($nome === 'src' && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $url));
                        if (!$ok) {
                            $filho->removeAttribute($attr->nodeName);
                        }
                    }
                    if ($nome === 'target') {
                        $filho->setAttribute('target', '_blank');
                        $filho->setAttribute('rel', 'noopener noreferrer');
                    }
                }
            }
        };
        $limpar($raiz);

        $saida = '';
        foreach ($raiz->childNodes as $filho) {
            $saida .= $doc->saveHTML($filho);
        }
        return trim($saida);
    }
}
