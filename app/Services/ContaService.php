<?php

namespace App\Services;

use App\Models\User;
use App\Support\Auditoria;
use App\Support\Avatares;
use App\Support\Imagens;
use App\Support\Ficheiros;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Conta do utilizador: entrada com a Google, foto de perfil, eliminação
 * da conta e mudança de papel (esta última feita por um administrador).
 */
class ContaService
{
    private const PASTA_AVATARES = 'avatars';

    /**
     * Conta a usar num login com a Google (o email já vem verificado pela Google).
     *
     *  - não existe: cria uma conta Normal, já verificada, com uma password
     *    aleatória (a pessoa entra sempre pelo botão da Google);
     *  - existe mas nunca foi verificada: protege contra "pré-sequestro de
     *    conta" (auditoria M5) — alguém pode tê-la criado com o email da
     *    vítima e uma password que conhece. Confirmamos o email, trocamos a
     *    password e cancelamos os tokens da API, para o atacante perder o acesso.
     */
    public function contaDaGoogle(string $email, ?string $nome): User
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = new User();
            $user->forceFill([
                'name' => $nome ?: 'Utilizador Google',
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
                // O botão da Google avisa que continuar = aceitar os Termos
                'termos_aceites_em' => now(),
            ])->save();

            return $user;
        }

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill([
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(40)),
            ])->save();
            $user->tokens()->delete();
        }

        return $user;
    }

    /** Guarda a foto nova e apaga a anterior do disco. */
    public function trocarAvatar(int $utilizadorId, UploadedFile $foto): void
    {
        // Lido da base de dados (e não do utilizador em memória) para ter
        // sempre o valor atual
        $antiga = DB::table('users')->where('id', $utilizadorId)->value('avatar');

        // Um avatar predefinido não tem ficheiro para apagar
        Ficheiros::substituir($foto, Avatares::ficheiro($antiga), self::PASTA_AVATARES, fn (?string $caminho) => DB::table('users')
            ->where('id', $utilizadorId)
            ->update(['avatar' => $caminho, 'updated_at' => now()]));
    }

    /** Escolhe um dos avatares predefinidos (a foto carregada antes é apagada). */
    public function escolherAvatarPredefinido(int $utilizadorId, string $id): void
    {
        $antiga = DB::table('users')->where('id', $utilizadorId)->value('avatar');

        DB::table('users')->where('id', $utilizadorId)->update(['avatar' => Avatares::valor($id), 'updated_at' => now()]);

        if ($ficheiro = Avatares::ficheiro($antiga)) {
            Imagens::apagar($ficheiro);
        }
    }

    /** Remove a foto ou o avatar (volta a aparecer a inicial do nome). */
    public function removerAvatar(int $utilizadorId): void
    {
        $foto = DB::table('users')->where('id', $utilizadorId)->value('avatar');

        if ($foto) {
            DB::table('users')->where('id', $utilizadorId)->update(['avatar' => null, 'updated_at' => now()]);
            if ($ficheiro = Avatares::ficheiro($foto)) {
                Storage::delete($ficheiro);
            }
        }
    }

    /**
     * Apaga a conta. A base de dados apaga em cascata reviews, favoritos,
     * seguidores, etc.; a foto tem de ser apagada à mão.
     */
    public function eliminar(User $user): void
    {
        $foto = $user->avatar;

        $user->tokens()->delete();
        $user->delete();

        if ($ficheiro = Avatares::ficheiro($foto)) {
            Storage::delete($ficheiro);
        }
    }

    /**
     * Todos os dados pessoais de um utilizador, para o direito de acesso e
     * de portabilidade do RGPD (artigos 15.º e 20.º): a pessoa descarrega
     * um ficheiro JSON, legível e reutilizável noutro serviço.
     *
     * Ficam de fora, de propósito, os segredos de segurança (hash da
     * password, segredo e códigos do 2FA, chaves das passkeys, tokens):
     * não são "dados sobre a pessoa" e num ficheiro descarregado seriam um risco.
     *
     * @return array<string, mixed>
     */
    public function dadosPessoais(User $user): array
    {
        $id = $user->id;
        $data = fn ($valor) => $valor ? Carbon::parse($valor)->toIso8601String() : null;

        return [
            'exportado_em' => now()->toIso8601String(),
            'servico' => config('app.name'),
            'conta' => [
                'nome' => $user->name,
                'email' => $user->email,
                'papel' => $user->rotuloPapel(),
                'foto_de_perfil' => Avatares::url($user->avatar),
                'email_confirmado_em' => $data($user->email_verified_at),
                'autenticacao_dois_fatores' => $user->hasEnabledTwoFactorAuthentication(),
                'conta_criada_em' => $data($user->created_at),
                'termos_aceites_em' => $data($user->termos_aceites_em),
            ],
            'reviews' => DB::table('reviews')->join('jogos', 'reviews.jogo_id', 'jogos.id')->where('reviews.user_id', $id)
                ->orderBy('reviews.created_at')->get()
                ->map(fn ($r) => ['jogo' => $r->nome, 'estrelas' => $r->rating, 'comentario' => $r->comentario, 'escrita_em' => $data($r->created_at)])->all(),
            'respostas' => DB::table('respostas_review')->where('user_id', $id)->orderBy('created_at')->get()
                ->map(fn ($r) => ['review' => $r->review_id, 'texto' => $r->comentario, 'escrita_em' => $data($r->created_at)])->all(),
            'pesquisas_recentes' => DB::table('pesquisas_recentes')->where('user_id', $id)->orderByDesc('updated_at')->get()
                ->map(fn ($p) => ['termo' => $p->termo, 'em' => $data($p->updated_at)])->all(),
            'favoritos' => DB::table('favoritos')->join('jogos', 'favoritos.jogo_id', 'jogos.id')->where('favoritos.user_id', $id)
                ->orderBy('favoritos.created_at')->get()
                ->map(fn ($f) => ['jogo' => $f->nome, 'desde' => $data($f->created_at)])->all(),
            'estudios_seguidos' => DB::table('seguidores_estudio')->join('estudios', 'seguidores_estudio.estudio_id', 'estudios.id')
                ->where('seguidores_estudio.user_id', $id)->get()
                ->map(fn ($e) => ['estudio' => $e->nome, 'desde' => $data($e->created_at)])->all(),
            'utilizadores_seguidos' => DB::table('seguidores_utilizador')->join('users', 'seguidores_utilizador.seguido_id', 'users.id')
                ->where('seguidores_utilizador.seguidor_id', $id)->get()
                ->map(fn ($u) => ['utilizador' => $u->name, 'desde' => $data($u->created_at)])->all(),
            'denuncias_feitas' => DB::table('denuncias')->where('user_id', $id)->orderBy('created_at')->get()
                ->map(fn ($d) => ['review' => $d->review_id, 'motivo' => $d->motivo, 'feita_em' => $data($d->created_at)])->all(),
            'passkeys' => DB::table('passkeys')->where('user_id', $id)->get()
                ->map(fn ($p) => ['nome' => $p->name, 'criada_em' => $data($p->created_at), 'ultimo_uso' => $data($p->last_used_at)])->all(),
            'tokens_api' => $user->tokens()->get()
                ->map(fn ($t) => ['nome' => $t->name, 'criado_em' => $data($t->created_at), 'expira_em' => $data($t->expires_at), 'ultimo_uso' => $data($t->last_used_at)])->all(),
        ];
    }

    /**
     * @return bool false se o utilizador já não existe
     */
    public function alterarPapel(int $utilizadorId, int $papel): bool
    {
        $atualizado = DB::table('users')->where('id', $utilizadorId)->update(['user_type' => $papel]);

        if (! $atualizado && ! DB::table('users')->where('id', $utilizadorId)->exists()) {
            return false;
        }

        Auditoria::registar('utilizador.papel_alterado', "Utilizador #{$utilizadorId} passou a " . (User::ROTULOS_PAPEL[$papel] ?? $papel));

        return true;
    }
}
