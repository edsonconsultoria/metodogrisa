<?php

namespace Tests\Feature;

use App\Models\Pessoa;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function aluno(int $id = 1): static
    {
        return $this->actingAs(Pessoa::findOrFail($id));
    }

    public function test_visitante_vai_para_login(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/aulas')->assertRedirect('/entrar');
    }

    public function test_login_com_senha_do_portal_antigo(): void
    {
        $this->post('/entrar', ['login' => 'maria', 'senha' => 'aluno123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/sair')->assertRedirect('/entrar');
    }

    public function test_login_por_email_e_erros(): void
    {
        $this->post('/entrar', ['login' => 'maria@teste.local', 'senha' => 'aluno123'])->assertRedirect('/');
        auth()->logout();
        $this->post('/entrar', ['login' => 'maria', 'senha' => 'errada'])->assertSessionHasErrors('login');
        $this->post('/entrar', ['login' => 'sem', 'senha' => 'aluno123'])->assertSessionHasErrors('login'); // sem senha cadastrada
        $this->post('/entrar', ['login' => 'naoexiste', 'senha' => 'x'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_painel_e_aulas_so_da_propria_turma(): void
    {
        $this->aluno()->get('/')->assertOk()->assertSee('Olá, Maria!')->assertSee('Turma 2026');
        $this->aluno()->get('/aulas')->assertOk()->assertSee('Introdução à Parapsicologia')->assertDontSee('outra turma');
        // aula da turma 2 (id 5) não pode ser aberta pelo aluno 1
        $this->aluno()->get('/aulas/5')->assertNotFound();
        $this->aluno()->get('/aulas/1')->assertOk()->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ')->assertSee('Slides aula 1.pdf');
        $this->aluno()->get('/aulas?turma=2')->assertOk()->assertDontSee('outra turma'); // turma alheia ignorada
    }

    public function test_aula_agendada_mostra_links_zoom(): void
    {
        $this->aluno()->get('/aulas/4')->assertOk()->assertSee('Zoom — dia 1')->assertSee('Esta aula ainda vai acontecer');
    }

    public function test_documentos_e_demais_paginas(): void
    {
        $this->aluno()->get('/documentos')->assertOk()->assertSee('Cronograma 2026.pdf')->assertSee('https://eadmetodogrisa.com.br/uploads/20260308_112917_b42d611f_Cronograma.pdf', false);
        foreach (['/manual', '/perfil', '/provas'] as $u) {
            $this->aluno()->get($u)->assertOk();
        }
    }

    public function test_lista_de_provas_estados(): void
    {
        $this->aluno()->get('/provas')->assertOk()->assertSee('Disponível agora')->assertSee('Concluída')->assertSee('Agendada')->assertSee('5,00');
    }

    public function test_prova_sanitiza_html_e_nao_vaza_gabarito(): void
    {
        $r = $this->aluno()->get('/provas/1')->assertOk();
        $r->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('onerror', false);
        $r->assertDontSee('Certa'.PHP_EOL.'correta'); // sem marcação de correta
    }

    public function test_prova_de_outro_aluno_e_negada(): void
    {
        $this->aluno()->get('/provas/4')->assertNotFound();
    }

    public function test_prova_futura_fora_do_horario(): void
    {
        $this->aluno()->get('/provas/3')->assertOk()->assertSee('Fora do horário');
    }

    public function test_responder_e_finalizar_calcula_nota(): void
    {
        $corretas = DB::table('104_questoes_opcoes')->where('correta', 1)->pluck('id', 'questao'); // questao => opcao correta
        // salva 3 respostas via autosave (2 certas, 1 errada) e deixa 1 em branco
        $errada = DB::table('104_questoes_opcoes')->where('questao', 3)->where('correta', 0)->value('id');
        foreach ([1 => $corretas[1], 2 => $corretas[2], 3 => $errada] as $q => $o) {
            $this->aluno()->postJson('/provas/resposta', ['prova_id' => 1, 'questao_id' => $q, 'resposta_id' => $o])->assertOk()->assertJson(['ok' => true]);
        }
        // opção de outra questão é rejeitada
        $this->aluno()->postJson('/provas/resposta', ['prova_id' => 1, 'questao_id' => 1, 'resposta_id' => $corretas[2]])->assertStatus(422);
        // prova que o aluno não possui
        $this->aluno()->postJson('/provas/resposta', ['prova_id' => 3, 'questao_id' => 1, 'resposta_id' => 1])->assertStatus(422);

        // na hora de finalizar, questão 4 marcada no POST (certa) tem prioridade
        $this->aluno()->post('/provas/finalizar', ['pa_id' => 1, 'respostas' => [4 => $corretas[4]]])->assertRedirect('/provas/1');
        $pa = DB::table('104_provas_alunos')->find(1);
        $this->assertSame(1, (int) $pa->concluida);
        $this->assertEqualsWithDelta(7.5, (float) $pa->nota, 0.001); // 3 acertos de 4 => 7,5
        $this->assertSame(4, DB::table('104_provas_respostas')->where('prova', 1)->where('aluno', 1)->count());

        // concluída: não aceita mais respostas nem nova finalização, e mostra o resultado
        $this->aluno()->postJson('/provas/resposta', ['prova_id' => 1, 'questao_id' => 1, 'resposta_id' => $corretas[1]])->assertStatus(422);
        $this->aluno()->get('/provas/1')->assertOk()->assertSee('7,50')->assertSee('3 / 4');
        $this->aluno()->post('/provas/finalizar', ['pa_id' => 1, 'respostas' => []])->assertRedirect('/provas');
        $this->assertEqualsWithDelta(7.5, (float) DB::table('104_provas_alunos')->find(1)->nota, 0.001);
    }

    public function test_resultado_de_prova_encerrada_mostra_correcao(): void
    {
        $this->aluno()->get('/provas/2')->assertOk()->assertSee('Você acertou')->assertSee('Você errou');
    }

    public function test_aluno_nao_acessa_teste_de_admin(): void
    {
        $this->aluno()->get('/provas/1/teste')->assertForbidden();
    }

    public function test_admin_simula_sem_gravar_no_banco(): void
    {
        $antes = DB::table('104_provas_respostas')->count();
        $this->aluno(2)->get('/provas')->assertOk()->assertSee('Testar provas');
        $this->aluno(2)->get('/provas/1/teste?reiniciar=1')->assertOk();
        $this->aluno(2)->postJson('/provas/resposta', ['prova_id' => 1, 'questao_id' => 1, 'resposta_id' => 1])->assertOk()->assertJson(['simulado' => true]);
        $this->aluno(2)->post('/provas/finalizar', ['prova_id' => 1, 'respostas' => [1 => 1]])->assertRedirect('/provas/1/teste');
        $this->aluno(2)->get('/provas/1/teste')->assertOk()->assertSee('teste');
        $this->assertSame($antes, DB::table('104_provas_respostas')->count());
        $this->assertSame(0, (int) DB::table('104_provas_alunos')->where('aluno', 2)->count());
    }

    public function test_alterar_senha(): void
    {
        $this->aluno()->post('/perfil/senha', ['senha_atual' => 'errada', 'nova_senha' => 'novasenha', 'nova_senha_confirmation' => 'novasenha'])->assertSessionHasErrors('senha_atual');
        $this->aluno()->post('/perfil/senha', ['senha_atual' => 'aluno123', 'nova_senha' => 'novasenha', 'nova_senha_confirmation' => 'novasenha'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('novasenha', DB::table('101_pessoas')->find(1)->senha_hash));
    }

    public function test_redefinicao_por_link_assinado_uso_unico(): void
    {
        $p = Pessoa::find(1);
        $url = URL::temporarySignedRoute('senha.redefinir', now()->addHour(), ['id' => 1, 'v' => substr(sha1($p->senha_hash), 0, 12)]);
        $this->get($url)->assertOk()->assertSee('Crie sua nova senha');
        $this->post($url, ['senha' => 'outrasenha', 'senha_confirmation' => 'outrasenha'])->assertRedirect('/entrar');
        $this->assertTrue(Hash::check('outrasenha', DB::table('101_pessoas')->find(1)->senha_hash));
        $this->get($url)->assertForbidden(); // link já usado
        $this->get('/redefinir-senha/1')->assertForbidden(); // sem assinatura
    }

    public function test_esqueci_senha_nao_revela_email(): void
    {
        $this->post('/esqueci-a-senha', ['email' => 'nao@existe.com'])->assertSessionHas('status');
    }

    public function test_perfil_removido_perde_acesso_na_sessao(): void
    {
        $this->aluno()->get('/')->assertOk();
        DB::table('101_pessoas')->where('id', 1)->update(['senha_hash' => '']);
        $this->aluno()->get('/')->assertRedirect('/entrar');
    }
}
