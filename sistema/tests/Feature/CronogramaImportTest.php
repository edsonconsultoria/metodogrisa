<?php

namespace Tests\Feature;

use App\Models\Pessoa;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CronogramaImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_importa_word_com_duas_turmas(): void
    {
        $this->seed(DemoSeeder::class);
        foreach (['César', 'Arlete', 'Lair', 'Tere', 'Edson', 'Juliana', 'Vania', 'Noronha', 'Paulo'] as $p) {
            DB::table('104_professores')->insert(['apelido' => $p]);
        }
        $t26 = DB::table('104_turmas')->insertGetId(['nome' => 'Turma 2026']);
        $t25 = DB::table('104_turmas')->insertGetId(['nome' => 'Turma 2025']);
        DB::table('104_etapas_turmas')->insert(['etapa' => 1, 'turma' => $t26, 'etapa_da_turma' => '5º encontro', 'link_ead' => 'https://ead.exemplo/x', 'link_zoom_dia_1' => 'https://zoom.exemplo/1']);
        $admin = Pessoa::findOrFail(DB::table('101_pessoas')->where('login', 'admin')->value('id'));

        $arq = new UploadedFile(base_path('tests/fixtures/cronograma_modelo.docx'), 'c.docx', null, null, true);
        $r = $this->actingAs($admin)->post('/cronograma/importar/previa', ['arquivo' => $arq]);
        $r->assertOk()->assertSee('Etapa 11/2026')->assertSee('Plano de Negócios');

        $d = session('cron_import');
        $this->assertCount(20, $d['aulas']);
        $this->assertSame($t26, $d['turmas'][0]['turma_id']);
        $this->assertSame($t25, $d['turmas'][1]['turma_id']);
        foreach ($d['aulas'] as $a) {
            $this->assertNotNull($a['prof_ids'][0], $a['profs'][0]);
        }

        $prof = [];
        foreach ($d['aulas'] as $k => $a) {
            $prof[$k] = $a['prof_ids'];
        }
        $this->post('/cronograma/importar/confirmar', ['etapa_nome' => 'Etapa 11/2026', 'turma' => [$t26, $t25], 'encontro' => ['6º encontro', '18º encontro'], 'prof' => $prof])
            ->assertRedirect(route('modulo.index', 'aulas'));

        $etapa = DB::table('104_etapas')->where('nome', 'Etapa 11/2026')->first();
        $this->assertSame('2026-11-07', $etapa->dia_1);
        $this->assertSame('2026-11-08', $etapa->dia_2);
        $this->assertSame(20, DB::table('104_cronograma')->where('etapa', $etapa->id)->count());
        $this->assertSame(10, DB::table('104_cronograma')->where('etapa', $etapa->id)->where('turma', $t25)->count());
        $et = DB::table('104_etapas_turmas')->where('etapa', $etapa->id)->where('turma', $t26)->first();
        $this->assertSame('6º encontro', $et->etapa_da_turma);
        $this->assertSame('https://ead.exemplo/x', $et->link_ead);

        // repetir o nome da etapa é recusado
        $this->post('/cronograma/importar', [])->assertStatus(405);
        $this->withSession(['cron_import' => $d])->post('/cronograma/importar/confirmar', ['etapa_nome' => 'Etapa 11/2026', 'turma' => [$t26], 'prof' => $prof])->assertSessionHasErrors('etapa_nome');
    }

    public function test_aluno_nao_importa(): void
    {
        $this->seed(DemoSeeder::class);
        $aluno = Pessoa::findOrFail(DB::table('101_pessoas')->where('login', 'maria')->value('id'));
        $this->actingAs($aluno)->get('/cronograma/importar')->assertStatus(403);
    }
}
