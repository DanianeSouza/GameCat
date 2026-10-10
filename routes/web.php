<?php

/**
 * Rotas web da aplicação, organizadas por nível de acesso:
 *
 *  - Público: qualquer visitante, sem sessão iniciada.
 *  - Dashboard / grupo "auth, verified": exige sessão iniciada e email confirmado.
 *  - Grupo "auth, verified, admin" (prefixo /admin): só administradores
 *    (ver App\Http\Middleware\EnsureUserIsAdmin, registado como "admin").
 *  - "exigir2fa": com EXIGIR_2FA_PAPEIS=true, admin/moderador precisam de 2FA ativo.
 *  - "throttle:comunidade": limite de escritas (reviews, respostas, denúncias,
 *    imagens) para travar spam e bots (AppServiceProvider).
 *
 * As rotas de login/registo/recuperação de password vêm do Laravel Fortify
 * e não aparecem aqui.
 */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EstudioController;
use App\Http\Controllers\JogoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificacaoEmailController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\DenunciaController;
use App\Http\Controllers\ImagemJogoController;
use App\Http\Controllers\SeguidorEstudioController;
use App\Http\Controllers\RespostaReviewController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SeguidorUtilizadorController;
use App\Http\Controllers\PesquisaController;
use App\Http\Controllers\EstatisticasController;
use App\Http\Controllers\PlataformaController;
use App\Http\Controllers\EditoraController;
use App\Http\Controllers\DescansoController;

// Rota inicial 
Route::get('/', [HomeController::class, 'index'])->name('home');

// Público
Route::get('/estudios', [EstudioController::class, 'index'])->name('estudios.index');
Route::get('/plataformas', [PlataformaController::class, 'index'])->name('plataformas.index');
Route::get('/plataformas/{familia}', [PlataformaController::class, 'show'])->name('plataformas.show');
Route::get('/editoras', [EditoraController::class, 'index'])->name('editoras.index');
Route::get('/editoras/{id}', [EditoraController::class, 'show'])->whereNumber('id')->name('editoras.show');
Route::get('/jogos', [JogoController::class, 'index'])->name('jogos.index');
Route::get('/estudios/{id}/jogos', [JogoController::class, 'porEstudio'])->name('jogos.porEstudio');
Route::get('/jogos/{id}/detalhes', [JogoController::class, 'show'])->name('jogos.show');
Route::get('/descanso', [DescansoController::class, 'index'])->name('descanso');
Route::get('/termos', [HomeController::class, 'termos'])->name('termos');
// Depois de um registo com um email que já tinha conta (ver RegistoNeutro)
Route::view('/registo/enviado', 'auth.registo-enviado')->middleware('guest')->name('registo.enviado');
Route::get('/privacidade', [HomeController::class, 'privacidade'])->name('privacidade');
Route::get('/manifest.webmanifest', [HomeController::class, 'manifest'])->name('manifest');
// Pesquisa rápida (Ctrl+K): JSON, limitada a 60 pedidos/minuto por IP
Route::get('/pesquisa', [PesquisaController::class, 'rapida'])->middleware('throttle:60,1')->name('pesquisa.rapida');
Route::get('/pesquisa/sugestoes', [PesquisaController::class, 'sugestoes'])->middleware('throttle:120,1')->name('pesquisa.sugestoes');
// Link do email de confirmação da nova password (código de uso único)
// Link do email: o GET só mostra a página com o botão; a mudança é feita
// no POST (antivírus e pré-visualizações de email abrem links sozinhos)
Route::get('/password/confirmar/{codigo}', [ProfileController::class, 'mostrarConfirmacaoPassword'])->middleware('throttle:10,1')->name('password.alterar.confirmar');
Route::post('/password/confirmar/{codigo}', [ProfileController::class, 'confirmarNovaPassword'])->middleware('throttle:10,1')->name('password.alterar.aplicar');
Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirecionar'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [SocialAuthController::class, 'callback'])->name('auth.google.callback');

// Confirmação do email: estado (a página de espera pergunta de vez em quando)
// e a página aberta pelo link do email
Route::middleware('auth')->group(function () {
    Route::get('/email/estado', [VerificacaoEmailController::class, 'estado'])->middleware('throttle:30,1')->name('email.estado');
    Route::get('/email/confirmado', [VerificacaoEmailController::class, 'confirmado'])->middleware('verified')->name('email.confirmado');
});

// Dashboard — só autenticados
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// Autenticado normal — reviews, favoritos, o próprio perfil e as páginas só
// para membros (estatísticas, comparar, perfis). Não altera o catálogo.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/jogos/comparar', [JogoController::class, 'comparar'])->name('jogos.comparar');
    // Ranking dos jogos da zona de descanso
    Route::get('/descanso/ranking/{jogo}', [DescansoController::class, 'ranking'])->name('descanso.ranking');
    Route::post('/descanso/partida', [DescansoController::class, 'comecar'])->middleware('throttle:60,1')->name('descanso.partida');
    Route::post('/descanso/pontuacao', [DescansoController::class, 'guardar'])->middleware('throttle:30,1')->name('descanso.pontuacao');
    Route::get('/estatisticas', [EstatisticasController::class, 'index'])->name('estatisticas');
    Route::get('/utilizadores/{id}', [UserController::class, 'perfilPublico'])->middleware('throttle:60,1')->name('users.perfil');
    Route::post('/pesquisas-recentes', [PesquisaController::class, 'guardar'])->middleware('throttle:60,1')->name('pesquisa.guardar');
    Route::delete('/pesquisas-recentes', [PesquisaController::class, 'limpar'])->name('pesquisa.limpar');

    // Passo intermédio antes de "password.confirm" (2FA/passkeys): guarda a
    // página onde o utilizador estava, para o Fortify o devolver lá depois
    // de confirmar a password. Ver ProfileController::confirmarPassword.
    Route::get('/confirmar-password', [ProfileController::class, 'confirmarPassword'])->name('password.confirm.redirect');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Nova password: só passa a valer depois de confirmada no email
    Route::post('/profile/password', [ProfileController::class, 'pedirNovaPassword'])->middleware('throttle:5,1')->name('password.alterar');
    Route::post('/jogos/{id}/reviews', [ReviewController::class, 'store'])->middleware('throttle:comunidade')->name('reviews.store');
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->middleware('exigir2fa')->name('reviews.destroy');
    Route::post('/jogos/{id}/favorito', [FavoritoController::class, 'toggle'])->middleware('throttle:alternar')->name('favoritos.toggle');
    Route::post('/reviews/{id}/denunciar', [DenunciaController::class, 'store'])->middleware('throttle:comunidade')->name('denuncias.store');
    Route::post('/estudios/{id}/seguir', [SeguidorEstudioController::class, 'toggle'])->middleware('throttle:alternar')->name('estudios.seguir');
    Route::post('/reviews/{id}/respostas', [RespostaReviewController::class, 'store'])->middleware('throttle:comunidade')->name('respostas.store');
    Route::delete('/respostas/{id}', [RespostaReviewController::class, 'destroy'])->middleware('exigir2fa')->name('respostas.destroy');
    // RGPD: descarregar os dados pessoais (JSON)
    Route::get('/profile/dados', [ProfileController::class, 'exportarDados'])->middleware('throttle:5,1')->name('profile.dados');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/avatar', [ProfileController::class, 'atualizarAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removerAvatar'])->name('profile.avatar.destroy');
    Route::post('/profile/avatar/predefinido', [ProfileController::class, 'escolherAvatar'])->name('profile.avatar.predefinido');
    Route::post('/utilizadores/{id}/seguir', [SeguidorUtilizadorController::class, 'toggle'])->middleware('throttle:alternar')->name('users.seguir');
});

// Só admin — CRUD completo + gestão de utilizadores
Route::middleware(['auth', 'verified', 'admin', 'exigir2fa'])->prefix('admin')->group(function () {
    Route::get('/estudios/create', [EstudioController::class, 'create'])->name('estudios.create');
    Route::post('/estudios', [EstudioController::class, 'store'])->name('estudios.store');
    Route::get('/estudios/{id}/edit', [EstudioController::class, 'edit'])->name('estudios.edit');
    Route::put('/estudios/{id}', [EstudioController::class, 'update'])->name('estudios.update');
    Route::delete('/estudios/{id}', [EstudioController::class, 'destroy'])->name('estudios.destroy');

    Route::get('/jogos/create', [JogoController::class, 'create'])->name('jogos.create');
    Route::post('/jogos', [JogoController::class, 'store'])->name('jogos.store');
    Route::get('/jogos/{id}/edit', [JogoController::class, 'edit'])->name('jogos.edit');
    Route::put('/jogos/{id}', [JogoController::class, 'update'])->name('jogos.update');
    Route::delete('/jogos/{id}', [JogoController::class, 'destroy'])->name('jogos.destroy');
    Route::post('/jogos/{id}/imagens', [ImagemJogoController::class, 'store'])->name('imagens.store');
    Route::delete('/imagens/{id}', [ImagemJogoController::class, 'destroy'])->name('imagens.destroy');

    Route::get('/plataformas/create', [PlataformaController::class, 'create'])->name('plataformas.create');
    Route::post('/plataformas', [PlataformaController::class, 'store'])->name('plataformas.store');

    Route::get('/editoras/create', [EditoraController::class, 'create'])->name('editoras.create');
    Route::post('/editoras', [EditoraController::class, 'store'])->name('editoras.store');
    Route::get('/editoras/{id}/edit', [EditoraController::class, 'edit'])->name('editoras.edit');
    Route::put('/editoras/{id}', [EditoraController::class, 'update'])->name('editoras.update');
    Route::delete('/editoras/{id}', [EditoraController::class, 'destroy'])->name('editoras.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/users/export', [UserController::class, 'exportarCsv'])->name('admin.users.export');
    Route::put('/users/{id}/role', [UserController::class, 'updateRole'])->name('admin.users.updateRole');
    Route::post('/users/{id}/suspender', [UserController::class, 'suspender'])->name('admin.users.suspender');
    Route::post('/users/{id}/reativar', [UserController::class, 'reativar'])->name('admin.users.reativar');
    Route::post('/users/{id}/link-password', [UserController::class, 'enviarLinkPassword'])->middleware('throttle:10,1')->name('admin.users.linkPassword');
    Route::delete('/users/{id}/dois-fatores', [UserController::class, 'desativarDoisFatores'])->name('admin.users.desativar2fa');
    Route::delete('/users/{id}', [UserController::class, 'anonimizar'])->name('admin.users.anonimizar');

    Route::get('/jogos/export', [JogoController::class, 'exportarCsv'])->name('admin.jogos.export');

    Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('admin.auditoria.index');
});

// Só moderador ou admin — fila de denúncias (moderação de reviews)
Route::middleware(['auth', 'verified', 'moderator', 'exigir2fa'])->prefix('admin')->group(function () {
    Route::get('/denuncias', [DenunciaController::class, 'index'])->name('admin.denuncias.index');
    Route::delete('/denuncias/{reviewId}/ignorar', [DenunciaController::class, 'ignorar'])->name('admin.denuncias.ignorar');
});

// Endereços desconhecidos: página 404 (errors/404.blade.php) com o código 404
Route::fallback(function () {
    abort(404);
});
