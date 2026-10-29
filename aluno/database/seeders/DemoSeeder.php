<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Dados fictícios apenas para desenvolvimento/testes locais (SQLite). Nunca roda em produção. */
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
        $hash = Hash::make('aluno123');
        $this->ins('101_pessoas', [
            ['id' => 1, 'nome' => 'Maria Fictícia da Silva', 'email' => 'maria@teste.local', 'login' => 'maria', 'senha_hash' => $hash, 'perfil' => 'ALUNO', 'eh_usuario' => 1, 'fone_1' => '(48) 90000-0000', 'cidade' => 'Florianópolis', 'estado' => 'SC'],
            ['id' => 2, 'nome' => 'Admin Fictício', 'email' => 'admin@teste.local', 'login' => 'admin', 'senha_hash' => $hash, 'perfil' => 'ADMIN', 'eh_usuario' => 1],
            ['id' => 3, 'nome' => 'Outro Aluno', 'email' => 'outro@teste.local', 'login' => 'outro', 'senha_hash' => $hash, 'perfil' => 'ALUNO', 'eh_usuario' => 1],
            ['id' => 4, 'nome' => 'Sem Acesso', 'email' => 'sem@teste.local', 'login' => 'sem', 'senha_hash' => '', 'perfil' => 'ALUNO', 'eh_usuario' => 1],
        ]);
        $this->ins('104_turmas', [
            ['id' => 1, 'nome' => 'Turma 2026 - Florianópolis', 'inicio' => '2026-01-10', 'termino' => '2028-03-10', 'documentos' => json_encode([['name' => 'Cronograma 2026.pdf', 'file' => '20260308_112917_b42d611f_Cronograma.pdf', 'size' => 245000], ['name' => 'Apostila', 'file' => 'https://exemplo.local/apostila.pdf']])],
            ['id' => 2, 'nome' => 'Turma 2025 - Erechim', 'inicio' => '2025-03-01', 'termino' => '2027-05-01', 'documentos' => null],
        ]);
        $this->ins('104_alunos', [['turma' => 1, 'aluno' => 1, 'status' => 'Ativo'], ['turma' => 2, 'aluno' => 3, 'status' => 'Ativo']]);
        $this->ins('104_etapas', [['id' => 1, 'nome' => 'Etapa 1'], ['id' => 2, 'nome' => 'Etapa 2']]);
        $this->ins('104_etapas_turmas', [['etapa' => 2, 'turma' => 1, 'etapa_da_turma' => 'Etapa 2 - Hipnose', 'link_zoom_dia_1' => 'https://zoom.us/j/123', 'link_zoom_dia_2' => 'https://zoom.us/j/456']]);
        $this->ins('104_professores', [['id' => 1, 'apelido' => 'César Grisa'], ['id' => 2, 'apelido' => 'Juliana Paiva']]);
        $amanha = date('Y-m-d', strtotime('+3 days'));
        $this->ins('104_cronograma', [
            ['turma' => 1, 'etapa' => 1, 'data' => '2026-02-14', 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Introdução à Parapsicologia', 'professor_1' => 1, 'link_para_aula' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'arquivos' => json_encode([['name' => 'Slides aula 1.pdf', 'file' => 'slides1.pdf', 'size' => 1200000]])],
            ['turma' => 1, 'etapa' => 1, 'data' => '2026-03-14', 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Fundamentos da Hipnose', 'professor_1' => 1, 'professor_2' => 2, 'link_para_aula' => 'https://youtu.be/9bZkp7q19f0'],
            ['turma' => 1, 'etapa' => 1, 'data' => '2026-04-11', 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Aula sem gravação ainda', 'professor_1' => 2, 'link_para_aula' => ''],
            ['turma' => 1, 'etapa' => 2, 'data' => $amanha, 'inicio' => '14:00', 'termino' => '18:00', 'aula' => 'Técnicas de Indução', 'professor_1' => 1, 'link_para_aula' => ''],
            ['turma' => 2, 'etapa' => 1, 'data' => '2026-02-20', 'inicio' => '09:00', 'termino' => '12:00', 'aula' => 'Aula da outra turma (aluno 1 não pode ver)', 'link_para_aula' => 'https://youtu.be/9bZkp7q19f0'],
        ]);
        // Provas: 1 aberta agora (aluno 1), 2 encerrada e já concluída (aluno 1), 3 futura
        $hoje = date('Y-m-d');
        $this->ins('104_provas', [
            ['id' => 1, 'turma' => 1, 'tipo' => 'Prova da Etapa 2', 'data' => $hoje, 'inicio' => '00:00', 'termino' => '23:59'],
            ['id' => 2, 'turma' => 1, 'tipo' => 'Prova da Etapa 1', 'data' => '2026-03-01', 'inicio' => '09:00', 'termino' => '10:00'],
            ['id' => 3, 'turma' => 1, 'tipo' => 'Prova Final', 'data' => date('Y-m-d', strtotime('+30 days')), 'inicio' => '09:00', 'termino' => '10:00'],
        ]);
        $this->ins('104_provas_alunos', [
            ['id' => 1, 'prova' => 1, 'aluno' => 1, 'concluida' => 0],
            ['id' => 2, 'prova' => 2, 'aluno' => 1, 'concluida' => 1, 'nota' => 5.00],
            ['id' => 3, 'prova' => 3, 'aluno' => 1, 'concluida' => 0],
            ['id' => 4, 'prova' => 1, 'aluno' => 3, 'concluida' => 0],
        ]);
        foreach ([1 => 'Qual é o foco da Parapsicologia Clínica?', 2 => 'A mente, segundo o método, é:', 3 => 'Quantas horas tem o curso?', 4 => 'O curso é:'] as $qid => $enun) {
            DB::table('104_questoes')->insert(['id' => $qid, 'tipo' => 'multipla', 'enunciado' => "<p>$enun <b>(questão $qid)</b></p><script>alert(1)</script>"]);
            foreach ([['Certa', 1], ['Errada A', 0], ['Errada B', 0], ['Errada C <img src=x onerror=alert(1)>', 0]] as [$txt, $ok]) {
                DB::table('104_questoes_opcoes')->insert(['questao' => $qid, 'resposta' => $txt, 'correta' => $ok]);
            }
            $this->ins('104_provas_questoes', [['prova' => 1, 'questao' => $qid], ['prova' => 2, 'questao' => $qid]]);
        }
        // prova 2 concluída: acertou as questões 1 e 2 (nota 5 de 4 questões... apenas ilustrativo)
        $this->ins('104_provas_respostas', [['prova' => 2, 'aluno' => 1, 'questao' => 1, 'resposta' => 1], ['prova' => 2, 'aluno' => 1, 'questao' => 2, 'resposta' => 5], ['prova' => 2, 'aluno' => 1, 'questao' => 3, 'resposta' => 10], ['prova' => 2, 'aluno' => 1, 'questao' => 4, 'resposta' => null]]);
    }
}
