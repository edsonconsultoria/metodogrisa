<?php

namespace Tests\Feature;

use App\Models\Pessoa;
use App\Services\SenhaProvisoria;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcessoWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private string $marcadores;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->marcadores = sys_get_temp_dir().'/grisa-senhas-'.bin2hex(random_bytes(8));
        config(['auth.senhas_provisorias_path' => $this->marcadores]);
    }

    protected function tearDown(): void
    {
        if (isset($this->marcadores)) File::deleteDirectory($this->marcadores);
        parent::tearDown();
    }

    public function test_preparar_nao_altera_senha_e_gerar_exige_admin_e_destinatario_elegivel(): void
    {
        $hash = Pessoa::findOrFail(4)->senha_hash;
        $this->actingAs(Pessoa::findOrFail(1))->get('/pessoas/4/acesso-whatsapp')->assertOk();
        $this->assertSame($hash, Pessoa::findOrFail(4)->senha_hash);
        $this->actingAs(Pessoa::findOrFail(3))->post('/pessoas/4/acesso-whatsapp')->assertForbidden();
        $this->actingAs(Pessoa::findOrFail(1))->post('/pessoas/3/acesso-whatsapp')->assertForbidden();
        $this->post('/pessoas/5/acesso-whatsapp')->assertSessionHasErrors('telefone');
        $this->assertSame($hash, Pessoa::findOrFail(4)->senha_hash);
    }

    public function test_senha_provisoria_e_whatsapp_e_obrigacao_de_troca(): void
    {
        $resposta = $this->actingAs(Pessoa::findOrFail(1))->post('/pessoas/4/acesso-whatsapp')->assertOk();
        $resposta->assertHeader('Referrer-Policy', 'no-referrer');
        $url = $resposta->viewData('whatsapp');
        $this->assertStringStartsWith('https://wa.me/5548900000001?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        preg_match('/Senha provisória: ([^\n]+)/u', $query['text'], $matches);
        $aluno = Pessoa::findOrFail(4);
        $this->assertTrue(Hash::check($matches[1], $aluno->senha_hash));
        $this->assertTrue(app(SenhaProvisoria::class)->pendente($aluno));
        $this->assertStringNotContainsString($matches[1], file_get_contents($this->marcadores.'/4.json'));
        DB::table('101_pessoas')->where('id', 1)->update(['senha_hash' => $aluno->senha_hash]);
        app(SenhaProvisoria::class)->marcar(1, $aluno->senha_hash);
        $this->actingAs(Pessoa::findOrFail(1))->get('/')->assertRedirect(route('perfil'));
        $this->post('/perfil/senha', ['senha_atual' => $matches[1], 'nova_senha' => $matches[1], 'nova_senha_confirmation' => $matches[1]])->assertSessionHasErrors('nova_senha');
        $this->post('/perfil/senha', ['senha_atual' => $matches[1], 'nova_senha' => 'NovaSenha987!', 'nova_senha_confirmation' => 'NovaSenha987!'])->assertRedirect();
        $this->assertFalse(app(SenhaProvisoria::class)->pendente(Pessoa::findOrFail(1)));
    }
}
