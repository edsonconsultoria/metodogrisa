<?php

namespace Tests\Feature;

use App\Models\Pessoa;
use App\Services\Modulos;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SistemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config(['sistema.uploads_path' => sys_get_temp_dir().'/uploads_teste', 'sistema.site_produtos_path' => sys_get_temp_dir().'/prod_teste']);
    }

    private function como(int $id): static
    {
        return $this->actingAs(Pessoa::findOrFail($id));
    }

    public function test_login_so_para_equipe(): void
    {
        $this->post('/entrar', ['login' => 'admin', 'senha' => 'senha123'])->assertRedirect('/');
        auth()->logout();
        $this->post('/entrar', ['login' => 'maria', 'senha' => 'senha123'])->assertSessionHasErrors('login'); // aluno não entra no sistema
        $this->post('/entrar', ['login' => 'admin', 'senha' => 'errada'])->assertSessionHasErrors('login');
        $this->get('/m/pessoas')->assertRedirect('/entrar');
    }

    public function test_todos_os_modulos_listam_e_abrem_o_formulario(): void
    {
        foreach (Modulos::slugs() as $slug) {
            $this->assertSame(200, $this->como(2)->get("/m/$slug")->status(), "lista do módulo $slug");
            $m = Modulos::get($slug);
            if (empty($m['somente_leitura']) && empty($m['sem_criar'])) {
                $this->assertSame(200, $this->como(2)->get("/m/$slug/novo")->status(), "formulário do módulo $slug");
            }
        }
    }

    public function test_dashboard_e_telas_especiais(): void
    {
        foreach (['/', '/financeiro', '/financeiro/relatorios', '/mailling/fila', '/documentos/gerar', '/relatorios/pendencias', '/relatorios/aulas-por-professor', '/relatorios/aniversariantes', '/site/resumo', '/manual', '/perfil', '/busca?q=Maria', '/m/aulas?f_sem_gravacao=1'] as $u) {
            $this->como(1)->get($u)->assertOk();
        }
        $this->como(1)->get('/relatorios/aniversariantes?mes='.date('n'))->assertSee('Maria Aluna');
        $this->como(1)->get('/')->assertSee('Mensalidade Maria')->assertSee('Cliente Loja'); // vencidos + pedido novo
    }

    public function test_professor_nao_acessa_modulos_administrativos(): void
    {
        $this->como(3)->get('/m/pessoas')->assertForbidden();
        $this->como(3)->get('/m/fin_contas')->assertForbidden();
        $this->como(3)->get('/m/aulas')->assertOk();
        $this->como(3)->get('/m/provas')->assertOk();
        $this->como(3)->post('/m/aulas', ['turma' => 1, 'aula' => 'Nova aula'])->assertRedirect();
        $this->como(3)->get('/m/log')->assertForbidden();
    }

    public function test_crud_completo_de_pessoa_com_senha_e_validacao(): void
    {
        $this->como(1)->post('/m/pessoas', ['nome' => ''])->assertSessionHasErrors('nome');
        $this->como(1)->post('/m/pessoas', ['nome' => 'Fulana Teste', 'email' => 'fulana@teste.local', 'perfil' => 'ALUNO', 'eh_usuario' => 1, 'login' => 'fulana', 'senha' => 'abc12345', 'nascimento' => '1985-03-20'])->assertRedirect();
        $p = DB::table('101_pessoas')->where('login', 'fulana')->first();
        $this->assertNotNull($p);
        $this->assertTrue(Hash::check('abc12345', $p->senha_hash));
        $this->assertNotNull($p->inclusao);
        // editar sem informar senha mantém o hash
        $this->como(1)->put("/m/pessoas/{$p->id}", ['nome' => 'Fulana Editada', 'perfil' => 'ALUNO'])->assertRedirect();
        $depois = DB::table('101_pessoas')->find($p->id);
        $this->assertSame('Fulana Editada', $depois->nome);
        $this->assertSame($p->senha_hash, $depois->senha_hash);
        $this->como(1)->get("/m/pessoas/{$p->id}")->assertOk()->assertSee('Fulana Editada')->assertDontSee($p->senha_hash);
        $this->como(1)->delete("/m/pessoas/{$p->id}")->assertRedirect('/m/pessoas');
        $this->assertNull(DB::table('101_pessoas')->find($p->id));
        $this->assertGreaterThan(0, DB::table('log')->where('tabela_afetada', '101_pessoas')->count()); // auditoria
    }

    public function test_busca_filtros_ordenacao_exportacao(): void
    {
        $this->como(1)->get('/m/pessoas?q=Maria')->assertOk()->assertSee('Maria Aluna')->assertDontSee('João Aluno');
        $this->como(1)->get('/m/pessoas?f_perfil=PROFESSOR')->assertSee('Prof Fictício')->assertDontSee('Maria Aluna');
        $this->como(1)->get('/m/pessoas?ordenar=nome&dir=desc')->assertOk();
        $this->como(1)->get('/m/pessoas?ordenar=senha_hash;drop')->assertOk(); // coluna inválida é ignorada
        $r = $this->como(1)->get('/m/pessoas?exportar=1')->assertOk();
        $this->assertStringContainsString('Maria Aluna', $r->streamedContent());
        $this->como(1)->getJson('/m/pessoas/opcoes?q=Joa')->assertOk()->assertJsonFragment(['texto' => 'João Aluno']);
    }

    public function test_exclusao_em_lote_e_copia(): void
    {
        DB::table('104_faculdades')->insert([['nome' => 'X1'], ['nome' => 'X2']]);
        $ids = DB::table('104_faculdades')->whereIn('nome', ['X1', 'X2'])->pluck('id')->all();
        $this->como(1)->post('/m/faculdades/lote', ['acao' => 'excluir', 'ids' => $ids])->assertRedirect();
        $this->assertSame(0, DB::table('104_faculdades')->whereIn('id', $ids)->count());
        $this->como(1)->post('/m/etapas_turmas/1/copiar')->assertRedirect();
        $this->assertSame(2, DB::table('104_etapas_turmas')->count());
        $this->como(1)->post('/m/faculdades/1/copiar')->assertForbidden(); // módulo não copiável
    }

    public function test_modulos_somente_leitura_e_sem_criar(): void
    {
        $this->como(2)->post('/m/log', ['descricao' => 'x'])->assertForbidden();
        $this->como(1)->get('/m/site_pedidos/novo')->assertForbidden();
        $this->como(1)->get('/m/documentos_gerados/novo')->assertForbidden();
    }

    public function test_turma_vincula_alunos_e_disciplinas(): void
    {
        $this->como(1)->get('/m/turmas/1')->assertOk()->assertSee('Maria Aluna');
        DB::table('101_pessoas')->insert(['id' => 9, 'nome' => 'Nova Pessoa', 'perfil' => 'ALUNO']);
        $this->como(1)->post('/turmas/1/alunos', ['pessoas' => [9, 9, 4]])->assertRedirect(); // 4 já vinculada, 9 duplicada
        $this->assertSame(3, DB::table('104_alunos')->where('turma', 1)->count());
        $this->como(1)->post('/turmas/1/disciplinas')->assertRedirect();
        $this->assertSame(2, DB::table('104_turmas_disciplinas')->where('turma', 1)->count());
        $this->como(1)->post('/turmas/1/disciplinas')->assertRedirect();
        $this->assertSame(2, DB::table('104_turmas_disciplinas')->where('turma', 1)->count());
        $this->como(3)->post('/turmas/1/alunos', ['pessoas' => [9]])->assertForbidden();
    }

    public function test_provas_questoes_e_alunos(): void
    {
        $this->como(3)->post('/questoes/1/opcoes', ['resposta' => 'C', 'correta' => 1])->assertRedirect();
        $this->assertSame(1, DB::table('104_questoes_opcoes')->where('questao', 1)->where('correta', 1)->count()); // só uma correta
        $nova = DB::table('104_questoes_opcoes')->where('resposta', 'C')->value('id');
        $this->como(3)->post("/opcoes/1/correta")->assertRedirect();
        $this->assertSame(1, (int) DB::table('104_questoes_opcoes')->find(1)->correta);
        $this->assertSame(0, (int) DB::table('104_questoes_opcoes')->find($nova)->correta);
        $this->como(3)->post('/provas/1/questoes', ['questoes' => [1, 1]])->assertRedirect();
        $this->assertSame(1, DB::table('104_provas_questoes')->where('prova', 1)->count());
        $this->como(3)->post('/provas/1/alunos')->assertRedirect();
        $this->assertSame(2, DB::table('104_provas_alunos')->where('prova', 1)->count());
        $pa = DB::table('104_provas_alunos')->where('aluno', 4)->value('id');
        $this->como(3)->post("/provas-alunos/$pa/autorizar")->assertRedirect();
        $this->assertSame(1, (int) DB::table('104_provas_alunos')->find($pa)->autorizacao_especial);
        DB::table('104_provas_alunos')->where('id', $pa)->update(['concluida' => 1, 'nota' => 10]);
        DB::table('104_provas_respostas')->insert(['prova' => 1, 'aluno' => 4, 'questao' => 1, 'resposta' => 1]);
        $this->como(3)->post("/provas-alunos/$pa/reabrir")->assertRedirect();
        $this->assertSame(0, (int) DB::table('104_provas_alunos')->find($pa)->concluida);
        $this->assertSame(0, DB::table('104_provas_respostas')->where('aluno', 4)->count());
        $this->como(3)->get('/m/provas/1')->assertOk()->assertSee('Maria Aluna');
        $r = $this->como(3)->get('/provas/1/relatorio')->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }

    public function test_gerar_aulas_da_etapa(): void
    {
        DB::table('104_etapas')->insert(['id' => 2, 'nome' => 'Etapa 2', 'dia_1' => date('Y-m-d', strtotime('+40 days')), 'dia_2' => date('Y-m-d', strtotime('+41 days'))]);
        DB::table('104_etapas_turmas')->insert(['id' => 2, 'etapa' => 2, 'turma' => 1, 'etapa_da_turma' => 'Etapa 2 - Prática']);
        $this->como(1)->post('/etapas-turmas/2/gerar-aulas')->assertRedirect();
        $this->assertSame(3, DB::table('104_cronograma')->where('etapa', 2)->where('turma', 1)->where('aula', 'like', 'Etapa 2 - Prática - Aula%')->count());
        $this->como(1)->post('/etapas-turmas/2/gerar-aulas')->assertRedirect(); // não duplica
        $this->assertSame(3, DB::table('104_cronograma')->where('etapa', 2)->count());
        $this->como(1)->post('/etapas-turmas/1/gerar-aulas')->assertRedirect(); // etapa 1 já tinha aulas
        $this->assertSame(2, DB::table('104_cronograma')->where('etapa', 1)->count());
        $this->como(3)->post('/etapas-turmas/2/gerar-aulas')->assertForbidden();
    }

    public function test_financeiro(): void
    {
        $this->como(1)->post('/m/fin_lancamentos', ['conta_id' => 1, 'categoria_id' => 1, 'descricao' => 'Nova receita', 'tipo' => 'receita', 'valor' => '1.234,56', 'data_vencimento' => date('Y-m-d'), 'status' => 'pago'])->assertRedirect();
        $l = DB::table('fin_lancamentos_caixa')->where('descricao', 'Nova receita')->first();
        $this->assertEqualsWithDelta(1234.56, (float) $l->valor, 0.001);
        $this->assertNotEmpty($l->data_movimento); // baixa automática
        $this->como(1)->post('/m/fin_lancamentos', ['conta_id' => 1, 'categoria_id' => 1, 'descricao' => 'Negativo', 'tipo' => 'despesa', 'valor' => '-5', 'data_vencimento' => date('Y-m-d'), 'status' => 'pendente'])->assertStatus(422);
        $this->como(1)->post('/financeiro/lancamentos/1/baixar')->assertRedirect();
        $this->assertSame('pago', DB::table('fin_lancamentos_caixa')->find(1)->status);
        $this->como(1)->get('/financeiro?mes='.date('Y-m'))->assertOk()->assertSee('Conta principal');
        $this->como(1)->get('/financeiro?mes=lixo')->assertOk();
    }

    public function test_mailling_fila_e_envio(): void
    {
        Mail::fake();
        $this->como(1)->post('/mailling/1/enviar', ['origem' => 'lista', 'lista_id' => 1])->assertRedirect('/mailling/fila');
        $this->assertSame(2, DB::table('101_mailling_envios')->whereNull('enviado')->count());
        $this->como(1)->post('/mailling/1/enviar', ['origem' => 'emails', 'emails' => "a@x.com, b@x.com\ninvalido, maria@teste.local"])->assertRedirect();
        $this->assertSame(4, DB::table('101_mailling_envios')->whereNull('enviado')->count()); // maria não duplica
        $this->como(1)->post('/mailling/fila/processar')->assertRedirect();
        $this->assertSame(0, DB::table('101_mailling_envios')->whereNull('enviado')->count());
        // consulta de lista maliciosa é recusada
        DB::table('101_mailling_lista')->insert(['id' => 2, 'nome_da_lista' => 'Ruim', 'sql' => 'SELECT email FROM 101_pessoas; DROP TABLE 101_pessoas']);
        $this->como(1)->post('/mailling/1/enviar', ['origem' => 'lista', 'lista_id' => 2])->assertStatus(422);
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('101_pessoas'));
    }

    public function test_gerar_documento_html_com_variaveis(): void
    {
        $r = $this->como(1)->post('/documentos/gerar', ['modelo_id' => 1, 'pessoa_id' => 4])->assertRedirect();
        $g = DB::table('104_documentos_gerados')->first();
        $this->assertNotNull($g);
        $this->assertStringContainsString('Parapsicologia Clínica', $g->vars_json);
        $this->como(1)->get("/documentos/{$g->id}/baixar")->assertOk();
        $z = $this->como(1)->post('/documentos/gerar', ['modelo_id' => 1, 'turma_id' => 1])->assertOk();
        $this->assertSame(3, DB::table('104_documentos_gerados')->count()); // 1 + 2 alunos da turma
        $this->como(3)->get('/documentos/gerar')->assertForbidden();
    }

    public function test_loja_produto_pedido_estoque_e_contatos(): void
    {
        $this->como(1)->post('/m/site_produtos', ['categoria' => 'livros', 'nome' => 'Livro Novo', 'preco' => '39,90', 'slug' => '', 'ativo' => 1, 'destaque' => 0])->assertRedirect();
        $p = DB::table('site_produtos')->where('nome', 'Livro Novo')->first();
        $this->assertSame('livro-novo', $p->slug);
        $this->assertEqualsWithDelta(39.90, (float) $p->preco, 0.001);
        $this->como(1)->post('/m/site_produtos', ['categoria' => 'livros', 'nome' => 'Livro Novo', 'preco' => '10', 'ativo' => 1])->assertRedirect(); // slug repetido recebe sufixo
        $this->assertSame(2, DB::table('site_produtos')->where('slug', 'like', 'livro-novo%')->count());

        Mail::fake();
        $this->como(1)->post('/site/pedidos/1', ['status' => 'enviado', 'frete' => '15,50', 'rastreio' => 'BR123', 'avisar' => 1])->assertRedirect();
        $ped = DB::table('site_pedidos')->find(1);
        $this->assertSame('enviado', $ped->status);
        $this->assertEqualsWithDelta(15.5, (float) $ped->frete, 0.001);
        $this->como(1)->post('/site/pedidos/1', ['status' => 'cancelado'])->assertRedirect();
        $this->assertSame(7, (int) DB::table('site_produtos')->find(1)->estoque); // devolveu 2 ao estoque (5 + 2)
        $this->como(1)->post('/site/pedidos/1', ['status' => 'novo'])->assertRedirect();
        $this->assertSame(5, (int) DB::table('site_produtos')->find(1)->estoque);
        $this->como(1)->get('/m/site_pedidos/1')->assertOk()->assertSee('Livro A')->assertSee('Atualizar pedido');

        $this->como(1)->post('/site/contatos/1', ['acao' => 'interessado'])->assertRedirect();
        $this->assertSame('atendido', DB::table('site_contatos')->find(1)->status);
        $this->assertSame(1, DB::table('101_interessados')->where('email', 'vis@teste.local')->count());
        $this->como(1)->post('/site/contatos/1', ['acao' => 'interessado'])->assertRedirect();
        $this->assertSame(1, DB::table('101_interessados')->where('email', 'vis@teste.local')->count()); // idempotente
    }

    public function test_backup_somente_superadmin(): void
    {
        $this->como(1)->post('/backup')->assertForbidden();
        $r = $this->como(2)->post('/backup')->assertOk();
        $sql = $r->streamedContent();
        $this->assertStringContainsString("INSERT INTO `101_pessoas`", $sql);
    }

    public function test_enviar_acesso_e_senha(): void
    {
        Mail::fake();
        $antes = DB::table('101_pessoas')->find(5)->senha_hash;
        $this->como(1)->post('/pessoas/5/acesso')->assertRedirect();
        $this->assertNotSame($antes, DB::table('101_pessoas')->find(5)->senha_hash);
        $this->como(3)->post('/pessoas/5/acesso')->assertForbidden();
        $this->como(1)->post('/perfil/senha', ['senha_atual' => 'senha123', 'nova_senha' => 'novasenha1', 'nova_senha_confirmation' => 'novasenha1'])->assertSessionHas('status');
    }

    public function test_instalar_loja_exige_superadmin(): void
    {
        $this->como(1)->post('/site/instalar')->assertForbidden();
        $this->como(3)->post('/site/instalar')->assertForbidden();
    }
}
