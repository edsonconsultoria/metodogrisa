<?php

use App\Http\Controllers\AulaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProvaController;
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
    Route::get('/', [PainelController::class, 'index'])->name('painel');

    Route::get('/aulas', [AulaController::class, 'index'])->name('aulas.index');
    Route::get('/aulas/{id}', [AulaController::class, 'show'])->whereNumber('id')->name('aulas.show');
    Route::get('/documentos', [AulaController::class, 'documentos'])->name('documentos');

    Route::get('/provas', [ProvaController::class, 'index'])->name('provas.index');
    Route::post('/provas/resposta', [ProvaController::class, 'responder'])->name('provas.responder');
    Route::post('/provas/finalizar', [ProvaController::class, 'finalizar'])->name('provas.finalizar');
    Route::get('/provas/{prova}/teste', [ProvaController::class, 'teste'])->whereNumber('prova')->name('provas.teste');
    Route::get('/provas/{pa}', [ProvaController::class, 'show'])->whereNumber('pa')->name('provas.show');

    Route::view('/manual', 'manual')->name('manual');
    Route::get('/perfil', [PerfilController::class, 'show'])->name('perfil');
    Route::post('/perfil/senha', [PerfilController::class, 'senha'])->name('perfil.senha');
});
