<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo fiscal (NFS-e Padrão Nacional). Aditivo: só cria o que ainda não existe. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nf_config')) {
            Schema::create('nf_config', function (Blueprint $t) {
                $t->id();
                $t->string('cnpj', 14);
                $t->string('razao_social');
                $t->string('inscricao_municipal', 20)->nullable();
                $t->string('cod_municipio', 7)->default('4205407');
                $t->string('municipio', 80)->default('Florianópolis');
                $t->string('uf', 2)->default('SC');
                $t->string('cep', 8)->nullable();
                $t->string('logradouro')->nullable();
                $t->string('numero', 20)->nullable();
                $t->string('complemento', 80)->nullable();
                $t->string('bairro', 80)->nullable();
                $t->string('fone', 20)->nullable();
                $t->string('email')->nullable();
                $t->unsignedTinyInteger('op_simp_nac')->default(3);      // 1 não optante · 2 MEI · 3 ME/EPP
                $t->unsignedTinyInteger('reg_ap_trib_sn')->default(1);   // 1 federais e municipal pelo Simples
                $t->unsignedTinyInteger('reg_esp_trib')->default(0);
                $t->string('serie', 5)->default('70000');
                $t->unsignedBigInteger('proximo_numero')->default(1);
                $t->unsignedTinyInteger('ambiente')->default(2);         // 2 homologação até o certificado ser validado
                $t->string('c_trib_nac', 6)->default('041501');
                $t->string('descricao_padrao')->default('Consulta');
                $t->decimal('p_trib_fed', 5, 2)->default(0);
                $t->decimal('p_trib_est', 5, 2)->default(0);
                $t->decimal('p_trib_mun', 5, 2)->default(0);
                $t->longText('certificado')->nullable();                 // .pfx criptografado com a APP_KEY
                $t->text('certificado_senha')->nullable();
                $t->date('certificado_validade')->nullable();
                $t->string('certificado_titular')->nullable();
                $t->timestamps();
            });
            // Dados do prestador conforme a NFS-e nº 49 (02/10/2026).
            DB::table('nf_config')->insert([
                'cnpj' => '44450776000189', 'razao_social' => 'INSTITUTO CESAR ANTONIO GRISA DE PARAPSICOLOGIA EM TREINAMENTO E DESENVOLVIMENTO PROFISSIONAL LTDA',
                'inscricao_municipal' => '5985390', 'cep' => '88015400', 'logradouro' => 'RUA VITOR KONDER', 'numero' => '125', 'bairro' => 'CENTRO',
                'fone' => '4899601200', 'email' => 'METODOGRISA@GMAIL.COM', 'proximo_numero' => 43, 'p_trib_fed' => 13.45, 'p_trib_mun' => 2.78,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if (! Schema::hasTable('nf_notas')) {
            Schema::create('nf_notas', function (Blueprint $t) {
                $t->id();
                $t->unsignedTinyInteger('ambiente');
                $t->string('serie', 5);
                $t->unsignedBigInteger('n_dps');
                $t->string('id_dps', 45)->nullable();
                $t->string('status', 12)->default('pendente')->index();  // pendente · emitida · rejeitada · cancelada
                $t->date('competencia');
                $t->unsignedInteger('tomador_pessoa_id')->nullable()->index();
                $t->unsignedBigInteger('pedido_id')->nullable()->index();
                $t->string('tomador_doc', 14)->nullable();
                $t->string('tomador_nome')->nullable();
                $t->string('tomador_email')->nullable();
                $t->string('tomador_fone', 20)->nullable();
                $t->string('tomador_cep', 8)->nullable();
                $t->string('tomador_logradouro')->nullable();
                $t->string('tomador_numero', 20)->nullable();
                $t->string('tomador_complemento', 80)->nullable();
                $t->string('tomador_bairro', 80)->nullable();
                $t->string('tomador_cod_municipio', 7)->nullable();
                $t->string('c_trib_nac', 6);
                $t->text('descricao');
                $t->decimal('valor', 12, 2);
                $t->string('chave_acesso', 50)->nullable()->unique();
                $t->unsignedBigInteger('numero_nfse')->nullable();
                $t->dateTime('dh_emissao')->nullable();
                $t->longText('xml_dps')->nullable();
                $t->longText('xml_nfse')->nullable();
                $t->text('retorno')->nullable();
                $t->string('cancel_motivo')->nullable();
                $t->dateTime('cancelada_em')->nullable();
                $t->unsignedInteger('user_id')->nullable();
                $t->timestamps();
                $t->unique(['ambiente', 'serie', 'n_dps']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_notas');
        Schema::dropIfExists('nf_config');
    }
};
