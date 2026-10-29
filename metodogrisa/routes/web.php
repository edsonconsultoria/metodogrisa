<?php

use App\Http\Controllers\CarrinhoController;
use App\Http\Controllers\LojaController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/sobre-nos', 'sobre')->name('sobre');
    Route::get('/cursos', 'cursos')->name('cursos');
    Route::get('/dr-pedro-a-grisa', 'biografia')->name('biografia');
    Route::get('/contato', 'contato')->name('contato');
    Route::post('/contato', 'enviar')->middleware('throttle:6,1')->name('contato.enviar');
    Route::get('/agendamento-de-terapia', 'agendamento')->name('agendamento');
    Route::get('/webinar', 'webinar')->name('webinar');
});

Route::prefix('loja')->name('loja.')->controller(LojaController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/categoria/{categoria}', 'categoria')->whereIn('categoria', ['livros', 'cd-audios'])->name('categoria');
    Route::get('/produto/{produto}', 'show')->name('produto');
    Route::get('/informacoes/{pagina}', 'institucional')->name('info');
});

Route::prefix('carrinho')->name('carrinho.')->controller(CarrinhoController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/adicionar/{produto}', 'adicionar')->name('adicionar');
    Route::patch('/atualizar/{produto}', 'atualizar')->name('atualizar');
    Route::delete('/remover/{produto}', 'remover')->name('remover');
    Route::get('/finalizar', 'checkout')->name('checkout');
    Route::post('/finalizar', 'finalizar')->middleware('throttle:10,1')->name('finalizar');
    Route::get('/pedido/{pedido}', 'sucesso')->name('sucesso');
});
