<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CronogramaImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentosController;
use App\Http\Controllers\EspeciaisController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\MaillingController;
use App\Http\Controllers\NotasFiscaisController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SiteAdminController;
use App\Http\Controllers\SistemaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/entrar', 'form')->name('login');
    Route::post('/entrar', 'entrar')->middleware('throttle:8,1')->name('login.entrar');
    Route::get('/esqueci-a-senha', 'esqueci')->name('senha.esqueci');
    Route::post('/esqueci-a-senha', 'enviarLink')->middleware('throttle:4,1')->name('senha.enviar');
});
Route::get('/redefinir-senha/{id}', [AuthController::class, 'redefinirForm'])->whereNumber('id')->name('senha.redefinir');
Route::post('/redefinir-senha/{id}', [AuthController::class, 'redefinir'])->whereNumber('id')->middleware('throttle:6,1');

Route::middleware(['auth', 'perfil'])->group(function () {
    Route::post('/sair', [AuthController::class, 'sair'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/busca', [SistemaController::class, 'busca'])->name('busca');
    Route::get('/manual', [SistemaController::class, 'manual'])->name('manual');
    Route::get('/perfil', [SistemaController::class, 'perfil'])->name('perfil');
    Route::post('/perfil/senha', [SistemaController::class, 'senha'])->name('perfil.senha');
    Route::prefix('backup')->controller(\App\Http\Controllers\BackupController::class)->group(function () {
        Route::get('/', 'index')->name('backup');
        Route::post('/gerar', 'gerar')->middleware('throttle:5,1')->name('backup.gerar');
        Route::post('/{id}/baixar', 'baixar')->middleware('throttle:20,1')->name('backup.baixar');
        Route::post('/{id}/excluir', 'excluir')->name('backup.excluir');
    });
    Route::post('/pessoas/{id}/acesso', [SistemaController::class, 'enviarAcesso'])->whereNumber('id')->name('pessoas.acesso');

    Route::get('/pessoas/{id}/acesso-whatsapp', [\App\Http\Controllers\AcessoWhatsAppController::class, 'preparar'])->whereNumber('id')->name('pessoas.whatsapp');
    Route::post('/pessoas/{id}/acesso-whatsapp', [\App\Http\Controllers\AcessoWhatsAppController::class, 'gerar'])->whereNumber('id')->middleware('throttle:5,1')->name('pessoas.whatsapp.gerar');

    // Ações especiais ligadas às telas de detalhe
    Route::controller(EspeciaisController::class)->group(function () {
        Route::post('/turmas/{turma}/alunos', 'vincularAlunos')->name('turmas.vincular');
        Route::post('/turmas/{turma}/disciplinas', 'vincularDisciplinas')->name('turmas.disciplinas');
        Route::post('/questoes/{questao}/opcoes', 'novaOpcao')->name('questoes.opcao');
        Route::post('/opcoes/{opcao}/correta', 'marcarCorreta')->name('questoes.correta');
        Route::post('/provas/{prova}/questoes', 'provaQuestoes')->name('provas.questao');
        Route::post('/provas/{prova}/alunos', 'provaAlunos')->name('provas.alunos');
        Route::post('/provas-alunos/{pa}/autorizar', 'autorizar')->name('provas.autorizar');
        Route::post('/provas-alunos/{pa}/reabrir', 'reabrir')->name('provas.reabrir');
        Route::get('/provas/{prova}/relatorio', 'relatorioProva')->name('provas.relatorio');
        Route::post('/etapas-turmas/{id}/gerar-aulas', 'gerarAulas')->name('etapas_turmas.gerar');
    });

    Route::prefix('relatorios')->controller(RelatorioController::class)->group(function () {
        Route::get('/pendencias', 'pendencias')->name('rel.pendencias');
        Route::get('/aulas-por-professor', 'aulas')->name('rel.aulas');
        Route::get('/aniversariantes', 'aniversariantes')->name('rel.aniversariantes');
    });

    Route::prefix('financeiro')->controller(FinanceiroController::class)->group(function () {
        Route::get('/', 'dashboard')->name('fin.dashboard');
        Route::get('/relatorios', 'relatorios')->name('fin.relatorios');
        Route::post('/lancamentos/{id}/baixar', 'baixar')->whereNumber('id')->name('fin.baixar');
    });

    Route::prefix('fiscal')->controller(NotasFiscaisController::class)->group(function () {
        Route::get('/', 'index')->name('fiscal.index');
        Route::get('/nova', 'create')->name('fiscal.create');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('fiscal.store');
        Route::get('/pessoas', 'pessoas')->name('fiscal.pessoas');
        Route::get('/configuracao', 'config')->name('fiscal.config');
        Route::post('/configuracao', 'salvar')->name('fiscal.salvar');
        Route::post('/configuracao/certificado', 'certificado')->name('fiscal.certificado');
        Route::post('/ambiente/producao', 'producao')->name('fiscal.producao');
        Route::post('/importar', 'importar')->middleware('throttle:5,1')->name('fiscal.importar');
        Route::post('/limpar-homologacao', 'limparHomologacao')->name('fiscal.limpar');
        Route::post('/configuracao/instalar', 'instalar')->name('fiscal.instalar');
        Route::get('/{id}', 'show')->whereNumber('id')->name('fiscal.show');
        Route::get('/{id}/danfse', 'danfse')->whereNumber('id')->name('fiscal.danfse');
        Route::get('/{id}/xml', 'xml')->whereNumber('id')->name('fiscal.xml');
        Route::post('/{id}/reconsultar', 'reconsultar')->whereNumber('id')->name('fiscal.reconsultar');
        Route::post('/{id}/cancelar', 'cancelar')->whereNumber('id')->name('fiscal.cancelar');
    });

    Route::prefix('mailling')->controller(MaillingController::class)->group(function () {
        Route::get('/fila', 'fila')->name('mailling.fila');
        Route::post('/fila/processar', 'processar')->name('mailling.processar');
        Route::get('/{id}/enviar', 'enviar')->whereNumber('id')->name('mailling.enviar');
        Route::post('/{id}/enviar', 'enfileirar')->whereNumber('id')->name('mailling.enfileirar');
    });

    Route::prefix('documentos')->controller(DocumentosController::class)->group(function () {
        Route::get('/gerar', 'form')->name('docs.gerar');
        Route::post('/gerar', 'gerar')->name('docs.gerar.enviar');
        Route::get('/{id}/baixar', 'baixar')->whereNumber('id')->name('docs.baixar');
    });

    Route::prefix('site')->controller(SiteAdminController::class)->group(function () {
        Route::get('/resumo', 'resumo')->name('site.resumo');
        Route::post('/instalar', 'instalar')->name('site.instalar');
        Route::post('/pedidos/{id}', 'pedido')->whereNumber('id')->name('site.pedido');
        Route::post('/contatos/{id}', 'contato')->whereNumber('id')->name('site.contato');
    });

    Route::prefix('cronograma/importar')->controller(CronogramaImportController::class)->group(function () {
        Route::get('/', 'form')->name('cronograma.importar');
        Route::post('/previa', 'previa')->middleware('throttle:20,1')->name('cronograma.previa');
        Route::post('/confirmar', 'confirmar')->middleware('throttle:10,1')->name('cronograma.confirmar');
    });

    Route::get('/etapas/{id}/cronograma', [\App\Http\Controllers\EtapasController::class, 'cronograma'])->whereNumber('id')->name('etapas.cronograma');

    // CRUD genérico dos módulos
    Route::prefix('m/{slug}')->controller(ModuloController::class)->group(function () {
        Route::get('/', 'index')->name('modulo.index');
        Route::get('/novo', 'create')->name('modulo.create');
        Route::get('/opcoes', 'opcoes')->name('modulo.opcoes');
        Route::post('/lote', 'lote')->name('modulo.lote');
        Route::post('/', 'store')->name('modulo.store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('modulo.show');
        Route::get('/{id}/editar', 'edit')->whereNumber('id')->name('modulo.edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('modulo.update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('modulo.destroy');
        Route::post('/{id}/copiar', 'copiar')->whereNumber('id')->name('modulo.copiar');
    });
});
