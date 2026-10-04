<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\JogoApiController;
use App\Http\Controllers\Api\EstudioApiController;

/**
 * Rotas da API REST, autenticadas por token (Laravel Sanctum).
 *
 * POST /api/login é pública e devolve um token; todos os outros endpoints
 * exigem o cabeçalho "Authorization: Bearer <token>" (middleware
 * auth:sanctum). A rota de pesquisa usa o Laravel Scout (driver
 * "database" — ver config/scout.php e SCOUT_DRIVER no .env).
 */

// Limite de 5 tentativas por minuto (por email + IP), para impedir
// adivinhar passwords à força. Ver AppServiceProvider::boot.
Route::post('/login', [AuthApiController::class, 'login'])
    ->middleware('throttle:api-login')
    ->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthApiController::class, 'me'])->name('api.me');

    Route::get('/jogos/pesquisar', [JogoApiController::class, 'pesquisar'])->name('api.jogos.pesquisar');
    Route::get('/jogos/{id}', [JogoApiController::class, 'show'])->name('api.jogos.show');
    Route::get('/jogos', [JogoApiController::class, 'index'])->name('api.jogos.index');

    Route::get('/estudios/{id}', [EstudioApiController::class, 'show'])->name('api.estudios.show');
    Route::get('/estudios', [EstudioApiController::class, 'index'])->name('api.estudios.index');
});
