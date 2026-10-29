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
        Schema::create('site_produtos', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 30)->index();
            $table->string('slug')->unique();
            $table->string('nome');
            $table->string('sku', 30)->nullable();
            $table->decimal('preco', 10, 2);
            $table->string('imagem')->nullable();
            $table->text('descricao')->nullable();
            $table->boolean('destaque')->default(false);
            $table->boolean('ativo')->default(true);
            $table->integer('estoque')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
