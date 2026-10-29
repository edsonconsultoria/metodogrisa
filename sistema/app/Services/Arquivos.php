<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Anexos no formato legado: JSON [{name,file,size,type}] ou caminho simples; gravados na pasta uploads do EAD. */
class Arquivos
{
    public static function salvar(UploadedFile $f, ?string $pasta = null, ?string $prefixoUrl = null): array
    {
        $ext = strtolower($f->getClientOriginalExtension());
        abort_unless(in_array($ext, config('sistema.extensoes'), true), 422, 'Tipo de arquivo não permitido: .'.$ext);
        $destino = $pasta ?? config('sistema.uploads_path');
        if (! is_dir($destino)) {
            @mkdir($destino, 0755, true);
        }
        $base = Str::slug(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'arquivo';
        $nome = date('Ymd_His').'_'.bin2hex(random_bytes(4)).'_'.$base.'.'.$ext;
        $tamanho = $f->getSize();
        $tipo = $f->getClientMimeType();
        $f->move($destino, $nome);

        return ['name' => $f->getClientOriginalName(), 'file' => $nome, 'size' => $tamanho, 'type' => $tipo];
    }

    public static function lista(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        $j = json_decode($raw, true);
        if (is_array($j)) {
            return array_values(array_filter($j, fn ($i) => is_array($i) && ! empty($i['file'])));
        }

        return [['name' => basename($raw), 'file' => $raw, 'size' => 0, 'type' => '']];
    }

    public static function url(string $arquivo, ?string $base = null): string
    {
        if (preg_match('#^https?://#i', $arquivo)) {
            return $arquivo;
        }

        return rtrim($base ?? config('sistema.uploads_url'), '/').'/'.implode('/', array_map('rawurlencode', explode('/', ltrim($arquivo, '/'))));
    }
}
