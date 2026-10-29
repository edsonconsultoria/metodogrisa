<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['pedido_id', 'produto_id', 'nome', 'preco', 'quantidade'])]
class PedidoItem extends Model
{
    protected $table = 'site_pedido_itens';

}
