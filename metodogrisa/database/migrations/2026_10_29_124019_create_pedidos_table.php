<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('email');
            $table->string('telefone', 30);
            $table->string('cep', 12);
            $table->string('endereco');
            $table->string('cidade');
            $table->string('uf', 2);
            $table->string('forma_pagamento', 20)->default('pix');
            $table->decimal('total', 10, 2);
            $table->decimal('frete', 10, 2)->default(0);
            $table->string('status', 20)->default('novo')->index();
            $table->string('rastreio', 60)->nullable();
            $table->text('observacoes')->nullable();
            $table->text('observacoes_internas')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
