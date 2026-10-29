<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tipo', 'nome', 'email', 'telefone', 'mensagem'])]
class Contato extends Model
{
    protected $table = 'site_contatos';

}
