<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'email', 'telefone', 'cep', 'endereco', 'cidade', 'uf', 'forma_pagamento', 'total', 'status', 'observacoes'])]
class Pedido extends Model
{
    protected $table = 'site_pedidos';

    public function itens(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }
}
