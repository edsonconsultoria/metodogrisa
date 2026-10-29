<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Dados fictícios só para desenvolvimento/testes locais (SQLite). Nunca roda no MySQL de produção. */
class DemoSeeder extends Seeder
{
    private function ins(string $tabela, array $linhas): void
    {
        foreach ($linhas as $l) {
            DB::table($tabela)->insert($l);
        }
    }

    public function run(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }
        $h = Hash::make('senha123');
        $this->ins('101_pessoas', [
            ['id' => 1, 'nome' => 'Admin Fictício', 'email' => 'admin@teste.local', 'login' => 'admin', 'senha_hash' => $h, 'perfil' => 'ADMIN', 'eh_usuario' => 1],
            ['id' => 2, 'nome' => 'Super Fictício', 'email' => 'super@teste.local', 'login' => 'super', 'senha_hash' => $h, 'perfil' => 'SUPERADMIN', 'eh_usuario' => 1],
            ['id' => 3, 'nome' => 'Prof Fictício', 'email' => 'prof@teste.local', 'login' => 'prof', 'senha_hash' => $h, 'perfil' => 'PROFESSOR', 'eh_usuario' => 1],
            ['id' => 4, 'nome' => 'Maria Aluna', 'email' => 'maria@teste.local', 'login' => 'maria', 'senha_hash' => $h, 'perfil' => 'ALUNO', 'eh_usuario' => 1, 'nascimento' => '1990-'.date('m').'-15', 'fone_1' => '(48) 90000-0001', 'cidade' => 'Florianópolis', 'estado' => 'SC'],
            ['id' => 5, 'nome' => 'João Aluno', 'email' => 'joao@teste.local', 'login' => 'joao', 'senha_hash' => $h, 'perfil' => 'ALUNO', 'eh_usuario' => 1],
        ]);
        $this->ins('104_faculdades', [['id' => 1, 'nome' => 'FGE', 'email' => 'fge@teste.local']]);
        $this->ins('104_turmas', [['id' => 1, 'nome' => 'Turma 2026', 'inicio' => '2026-01-10', 'termino' => '2028-03-10', 'faculdade' => 1]]);
        $this->ins('104_etapas', [['id' => 1, 'nome' => 'Etapa 1', 'dia_1' => date('Y-m-d', strtotime('+10 days')), 'dia_2' => date('Y-m-d', strtotime('+11 days'))]]);
        $this->ins('104_horario_padrao', [['id' => 1, 'dia' => 1, 'inicio' => '09:00', 'termino' => '12:00'], ['id' => 2, 'dia' => 1, 'inicio' => '14:00', 'termino' => '18:00'], ['id' => 3, 'dia' => 2, 'inicio' => '09:00', 'termino' => '12:00']]);
        $this->ins('104_etapas_turmas', [['id' => 1, 'etapa' => 1, 'turma' => 1, 'etapa_da_turma' => 'Etapa 1 - Fundamentos']]);
        $this->ins('104_professores', [['id' => 1, 'pessoa' => 3, 'apelido' => 'Prof Fictício', 'titulacao' => 'Esp.']]);
        $this->ins('104_disciplinas', [['id' => 1, 'nome' => 'Hipnose', 'carga_horaria' => 40, 'professor' => 1], ['id' => 2, 'nome' => 'Parapsicologia', 'carga_horaria' => 60, 'professor' => 1]]);
        $this->ins('104_alunos', [['id' => 1, 'turma' => 1, 'aluno' => 4, 'status' => 'Ativo', 'cpf' => 'S'], ['id' => 2, 'turma' => 1, 'aluno' => 5, 'status' => 'Ativo']]);
        $this->ins('104_cronograma', [
            ['id' => 1, 'turma' => 1, 'etapa' => 1, 'data' => date('Y-m-d', strtotime('-30 days')), 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Aula passada sem gravação', 'professor_1' => 1, 'link_para_aula' => ''],
            ['id' => 2, 'turma' => 1, 'etapa' => 1, 'data' => date('Y-m-d', strtotime('+3 days')), 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Aula futura', 'professor_1' => 1],
        ]);
        $this->ins('104_questoes', [['id' => 1, 'tipo' => 'multipla', 'enunciado' => '<p>Questão 1?</p>']]);
        $this->ins('104_questoes_opcoes', [['id' => 1, 'questao' => 1, 'resposta' => 'A', 'correta' => 1], ['id' => 2, 'questao' => 1, 'resposta' => 'B', 'correta' => 0]]);
        $this->ins('104_provas', [['id' => 1, 'turma' => 1, 'tipo' => 'Prova 1', 'data' => date('Y-m-d'), 'inicio' => '00:00', 'termino' => '23:59']]);
        $this->ins('fin_contas', [['id' => 1, 'nome' => 'Conta principal', 'tipo_conta' => 'corrente', 'status' => 'ativo']]);
        $this->ins('fin_categorias', [['id' => 1, 'nome' => 'Mensalidades', 'tipo' => 'receita', 'status' => 'ativo'], ['id' => 2, 'nome' => 'Aluguel', 'tipo' => 'despesa', 'status' => 'ativo']]);
        $this->ins('fin_lancamentos_caixa', [
            ['id' => 1, 'conta_id' => 1, 'categoria_id' => 1, 'descricao' => 'Mensalidade Maria', 'tipo' => 'receita', 'valor' => 500, 'data_vencimento' => date('Y-m-d', strtotime('-5 days')), 'status' => 'pendente'],
            ['id' => 2, 'conta_id' => 1, 'categoria_id' => 2, 'descricao' => 'Aluguel sala', 'tipo' => 'despesa', 'valor' => 200, 'data_vencimento' => date('Y-m-d'), 'data_movimento' => date('Y-m-d'), 'status' => 'pago'],
            ['id' => 3, 'conta_id' => 1, 'categoria_id' => 1, 'descricao' => 'Mensalidade João', 'tipo' => 'receita', 'valor' => 500, 'data_vencimento' => date('Y-m-d'), 'data_movimento' => date('Y-m-d'), 'status' => 'pago'],
        ]);
        $this->ins('101_mailling', [['id' => 1, 'data' => date('Y-m-d'), 'assunto' => 'Novidades', 'mensagem' => '<p>Olá!</p>']]);
        $this->ins('101_mailling_lista', [['id' => 1, 'nome_da_lista' => 'Alunos', 'sql' => "SELECT email FROM `101_pessoas` WHERE perfil = 'ALUNO'"]]);
        $this->ins('104_documentos_modelos', [['id' => 1, 'nome' => 'Declaração', 'ativo' => 1, 'conteudo_html' => '<p>Declaramos que <b>{{nome}}</b> estuda conosco. {{data_extenso}}. {{curso}}</p>']]);
        $this->ins('104_documentos_modelos_variaveis', [['id' => 1, 'modelo_id' => 1, 'variavel' => 'curso', 'origem' => 'fixo', 'valor' => 'Parapsicologia Clínica', 'ativo' => 1]]);
        $this->ins('site_produtos', [
            ['id' => 1, 'categoria' => 'livros', 'slug' => 'livro-a', 'nome' => 'LIVRO A', 'preco' => 50, 'estoque' => 5, 'destaque' => 1, 'ativo' => 1],
            ['id' => 2, 'categoria' => 'cd-audios', 'slug' => 'cd-b', 'nome' => 'CD B', 'preco' => 25, 'ativo' => 1],
        ]);
        $this->ins('site_pedidos', [['id' => 1, 'nome' => 'Cliente Loja', 'email' => 'cli@teste.local', 'telefone' => '48999999999', 'cep' => '88000000', 'endereco' => 'Rua X', 'cidade' => 'Floripa', 'uf' => 'SC', 'forma_pagamento' => 'pix', 'total' => 100, 'status' => 'novo', 'created_at' => now(), 'updated_at' => now()]]);
        $this->ins('site_pedido_itens', [['pedido_id' => 1, 'produto_id' => 1, 'nome' => 'LIVRO A', 'preco' => 50, 'quantidade' => 2]]);
        $this->ins('site_contatos', [['id' => 1, 'tipo' => 'contato', 'nome' => 'Visitante', 'email' => 'vis@teste.local', 'telefone' => '48911111111', 'mensagem' => 'Quero saber mais', 'status' => 'novo', 'created_at' => now(), 'updated_at' => now()]]);
    }
}
