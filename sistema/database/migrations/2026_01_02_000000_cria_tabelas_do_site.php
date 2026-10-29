<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabelas do site/loja (metodogrisa.com.br). Aditivo: só cria o que ainda não existe. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_produtos')) {
            Schema::create('site_produtos', function (Blueprint $t) {
                $t->id();
                $t->string('categoria', 30)->index();
                $t->string('slug')->unique();
                $t->string('nome');
                $t->string('sku', 30)->nullable();
                $t->decimal('preco', 10, 2);
                $t->string('imagem')->nullable();
                $t->text('descricao')->nullable();
                $t->boolean('destaque')->default(false);
                $t->boolean('ativo')->default(true);
                $t->integer('estoque')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('site_pedidos')) {
            Schema::create('site_pedidos', function (Blueprint $t) {
                $t->id();
                $t->string('nome');
                $t->string('email');
                $t->string('telefone', 30);
                $t->string('cep', 12);
                $t->string('endereco');
                $t->string('cidade');
                $t->string('uf', 2);
                $t->string('forma_pagamento', 20)->default('pix');
                $t->decimal('total', 10, 2);
                $t->decimal('frete', 10, 2)->default(0);
                $t->string('status', 20)->default('novo')->index();
                $t->string('rastreio', 60)->nullable();
                $t->text('observacoes')->nullable();
                $t->text('observacoes_internas')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('site_pedido_itens')) {
            Schema::create('site_pedido_itens', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('pedido_id')->index();
                $t->unsignedBigInteger('produto_id')->index();
                $t->string('nome');
                $t->decimal('preco', 10, 2);
                $t->unsignedSmallInteger('quantidade');
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('site_contatos')) {
            Schema::create('site_contatos', function (Blueprint $t) {
                $t->id();
                $t->string('tipo', 20)->default('contato')->index();
                $t->string('nome');
                $t->string('email');
                $t->string('telefone', 30)->nullable();
                $t->text('mensagem')->nullable();
                $t->string('status', 20)->default('novo')->index();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
    }
};
