<?php

namespace App\Hooks;

use App\Services\Arquivos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProdutoSiteHook
{
    public static function antes(array &$dados, ?int $id, Request $r): void
    {
        $slug = Str::slug($dados['slug'] ?: $dados['nome']);
        $existe = DB::table('site_produtos')->where('slug', $slug)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
        $dados['slug'] = $existe ? $slug.'-'.substr(bin2hex(random_bytes(3)), 0, 4) : $slug;
        if ($r->hasFile('imagem')) {
            $dados['imagem'] = Arquivos::salvar($r->file('imagem'), config('sistema.site_produtos_path'))['file'];
        }
    }

    public static function depois(int $id, array $dados, bool $novo, Request $r): void
    {
    }
}
