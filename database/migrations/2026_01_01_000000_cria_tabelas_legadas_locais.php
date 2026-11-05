<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Réplica local (SQLite) das tabelas legadas do EAD, usada apenas em desenvolvimento e testes.
 * Em produção o portal lê o MySQL real do EAD e esta migration nunca é executada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        Schema::create('101_pessoas', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome', 50)->nullable();
            $t->string('email', 50)->nullable();
            $t->string('fone_1', 50)->nullable();
            $t->string('cidade', 50)->nullable();
            $t->string('estado', 50)->nullable();
            $t->string('cpf_cnpj', 50)->nullable();
            $t->date('nascimento')->nullable();
            $t->tinyInteger('eh_usuario')->default(0);
            $t->string('login')->nullable();
            $t->string('senha_hash')->nullable();
            $t->string('perfil')->nullable();
            $t->dateTime('alteracao')->nullable();
        });
        Schema::create('104_turmas', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome', 50);
            $t->date('inicio')->nullable();
            $t->date('termino')->nullable();
            $t->text('observacao')->nullable();
            $t->integer('faculdade')->nullable();
            $t->text('documentos')->nullable();
        });
        Schema::create('104_alunos', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('turma');
            $t->integer('aluno');
            $t->string('status', 50)->nullable();
            $t->string('tipo', 50)->nullable();
        });
        Schema::create('104_etapas', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome', 50);
            $t->date('dia_1')->nullable();
            $t->date('dia_2')->nullable();
        });
        Schema::create('104_etapas_turmas', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('etapa');
            $t->integer('turma');
            $t->string('etapa_da_turma', 50)->nullable();
            $t->text('link_ead')->nullable();
            $t->text('link_zoom_dia_1')->nullable();
            $t->text('link_zoom_dia_2')->nullable();
        });
        Schema::create('104_professores', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('pessoa')->nullable();
            $t->string('apelido', 50)->nullable();
            $t->string('titulacao', 50)->nullable();
        });
        Schema::create('104_cronograma', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('etapa')->nullable();
            $t->integer('turma')->nullable();
            $t->date('data')->nullable();
            $t->time('inicio')->nullable();
            $t->time('termino')->nullable();
            $t->string('aula', 150)->nullable();
            $t->integer('professor_1')->nullable();
            $t->integer('professor_2')->nullable();
            $t->integer('professor_3')->nullable();
            $t->integer('professor_4')->nullable();
            $t->integer('coordenador')->nullable();
            $t->text('arquivos')->nullable();
            $t->string('link_para_aula')->nullable();
            $t->string('sem_video', 1)->nullable();
        });
        Schema::create('104_provas', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('turma');
            $t->string('tipo')->nullable();
            $t->date('data')->nullable();
            $t->time('inicio')->nullable();
            $t->time('termino')->nullable();
        });
        Schema::create('104_provas_alunos', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('prova');
            $t->integer('aluno');
            $t->tinyInteger('concluida')->default(0);
            $t->decimal('nota', 5, 2)->nullable();
            $t->tinyInteger('autorizacao_especial')->default(0);
        });
        Schema::create('104_questoes', function (Blueprint $t) {
            $t->increments('id');
            $t->string('tipo', 50)->nullable();
            $t->text('enunciado')->nullable();
        });
        Schema::create('104_questoes_opcoes', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('questao');
            $t->text('resposta')->nullable();
            $t->tinyInteger('correta')->default(0);
        });
        Schema::create('104_provas_questoes', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('prova');
            $t->integer('questao');
        });
        Schema::create('104_provas_respostas', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('prova');
            $t->integer('aluno');
            $t->integer('questao');
            $t->text('resposta')->nullable();
        });
    }

    public function down(): void
    {
    }
};
