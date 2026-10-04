<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Utilizador da aplicação.
 *
 * Implementa MustVerifyEmail: uma conta nova só consegue aceder ao
 * dashboard depois de confirmar o email (ver rotas com o middleware
 * "verified" em routes/web.php).
 *
 * TwoFactorAuthenticatable e PasskeyAuthenticatable vêm do Laravel
 * Fortify — usados para o 2FA e os passkeys, ativados na página de Perfil
 * (ver profile/edit.blade.php).
 *
 * user_type distingue os três papéis possíveis: USER_ADMIN (1), USER_NORMAL
 * (2) e USER_MODERATOR (3) — ver EnsureUserIsAdmin.php e
 * EnsureUserIsModerator.php para onde isto é usado. Um moderador só tem
 * acesso à fila de denúncias (admin/denuncias); a gestão de utilizadores e
 * o CRUD de estúdios/jogos continuam exclusivos do admin.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden([
    'password',
    'remember_token',
    // Segredos do 2FA: nunca podem sair do servidor (por exemplo, numa
    // resposta JSON da API). Ver auditoria, problema A3.
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    // PasskeyUser (contrato) + PasskeyAuthenticatable (implementação): sem o
    // contrato, registar ou confirmar uma passkey dava erro 500.
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable, PasskeyAuthenticatable, HasApiTokens;

    const USER_ADMIN     = 1;
    const USER_NORMAL    = 2;
    const USER_MODERATOR = 3;

    /**
     * Campos do utilizador que podem ser mostrados publicamente pela API
     * (GET /api/me). Lista explícita de propósito: se um dia a tabela
     * ganhar uma coluna sensível, ela não aparece na API sem querer.
     */
    /**
     * Hash bcrypt de uma password que ninguém conhece. O login compara com
     * este quando o email não existe, para demorar o mesmo que com uma conta
     * real (senão o tempo de resposta revelava que emails estão registados).
     */
    public const HASH_FICTICIO = '$2y$12$MtSrtk9n0YCJWnrSgLn2ReMz3APZxqRtu5cxEbVihI9PcMrhU.A9K';

    const CAMPOS_API = ['id', 'name', 'email', 'avatar', 'user_type', 'email_verified_at', 'created_at'];

    /**
     * Nome legível de cada papel, usado nos chips, no perfil e no CSV.
     * Centralizado aqui para não haver listas diferentes espalhadas pelas vistas.
     */
    const ROTULOS_PAPEL = [
        self::USER_ADMIN => 'Administrador',
        self::USER_NORMAL => 'Normal',
        self::USER_MODERATOR => 'Moderador',
    ];

    /** Administrador: gere estúdios, jogos, utilizadores e vê a auditoria. */
    public function isAdmin(): bool
    {
        return (int) $this->user_type === self::USER_ADMIN;
    }

    /** Moderador: trata denúncias e apaga reviews/respostas de outros. */
    public function isModerator(): bool
    {
        return (int) $this->user_type === self::USER_MODERATOR;
    }

    /** Pode moderar conteúdo (denúncias, reviews, respostas): admin ou moderador. */
    public function podeModerar(): bool
    {
        return $this->isAdmin() || $this->isModerator();
    }

    /** Conta suspensa por um administrador (ou apagada a pedido): não pode entrar. */
    public function estaSuspenso(): bool
    {
        return $this->suspenso_em !== null || $this->anonimizado_em !== null;
    }

    /** Nome do papel do utilizador ("Administrador", "Moderador" ou "Normal"). */
    public function rotuloPapel(): string
    {
        return self::ROTULOS_PAPEL[(int) $this->user_type] ?? 'Normal';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'termos_aceites_em' => 'datetime',
            'suspenso_em' => 'datetime',
            'anonimizado_em' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
