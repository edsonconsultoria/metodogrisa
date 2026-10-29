<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['categoria', 'slug', 'nome', 'sku', 'preco', 'imagem', 'descricao', 'destaque', 'ativo'])]
class Produto extends Model
{
    protected $table = 'site_produtos';

    protected $casts = ['preco' => 'decimal:2', 'destaque' => 'boolean', 'ativo' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getNomeFormatadoAttribute(): string
    {
        return mb_convert_case(mb_strtolower(preg_replace('/\s+/', ' ', trim($this->nome))), MB_CASE_TITLE);
    }

    public function getImagemUrlAttribute(): string
    {
        return asset('img/produtos/'.$this->imagem);
    }

    public function getParcelaAttribute(): string
    {
        return number_format($this->preco / 12 * 1.0, 2, ',', '.');
    }
}
