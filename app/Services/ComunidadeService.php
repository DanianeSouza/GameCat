<?php

namespace App\Services;

use App\Models\User;
use App\Queries\DenunciasQuery;
use App\Support\Auditoria;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Participação dos utilizadores nas fichas dos jogos: reviews, respostas
 * e denúncias.
 *
 * As PERMISSÕES (quem pode apagar, quem pode denunciar) são verificadas
 * antes, nos controllers, com os Gates do PermissoesServiceProvider.
 * Aqui só se aplicam as regras de negócio.
 */
class ComunidadeService
{
    /**
     * Cria a review do utilizador para o jogo ou atualiza a que já existe
     * (uma review por utilizador e jogo).
     *
     * A tabela tem unique(user_id, jogo_id): num duplo clique, o segundo
     * pedido que tentar inserir é recusado pela base de dados e passa a
     * atualizar (auditoria B3).
     *
     * @param  array{rating: int, comentario?: ?string}  $dados
     */
    public function guardarReview(int $jogoId, int $utilizadorId, array $dados): void
    {
        $chave = ['jogo_id' => $jogoId, 'user_id' => $utilizadorId];
        $valores = [
            'rating' => $dados['rating'],
            'comentario' => $dados['comentario'] ?? null,
            'updated_at' => now(),
        ];

        if (DB::table('reviews')->where($chave)->update($valores)) {
            return;
        }

        try {
            DB::table('reviews')->insert($chave + $valores + ['created_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            DB::table('reviews')->where($chave)->update($valores);
        }
    }

    /**
     * Apaga a review e as denúncias dela. Só fica na auditoria quando é
     * moderação (apagar a review de OUTRA pessoa).
     */
    public function apagarReview(object $review, User $quemApaga): void
    {
        DB::table('reviews')->where('id', $review->id)->delete();
        DB::table('denuncias')->where('review_id', $review->id)->delete();
        DenunciasQuery::limparCache();

        if ((int) $review->user_id !== (int) $quemApaga->id) {
            Auditoria::registar('review.apagada_por_moderacao', "Review #{$review->id}, de user #{$review->user_id}");
        }
    }

    /** Publica uma resposta a uma review. */
    public function publicarResposta(int $reviewId, int $utilizadorId, string $comentario): void
    {
        DB::table('respostas_review')->insert([
            'review_id' => $reviewId,
            'user_id' => $utilizadorId,
            'comentario' => $comentario,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Apaga a resposta; fica na auditoria quando é moderação. */
    public function apagarResposta(object $resposta, User $quemApaga): void
    {
        DB::table('respostas_review')->where('id', $resposta->id)->delete();

        if ((int) $resposta->user_id !== (int) $quemApaga->id) {
            Auditoria::registar('resposta.apagada_por_moderacao', "Resposta #{$resposta->id}, de user #{$resposta->user_id}");
        }
    }

    /**
     * Regista a denúncia, se esta pessoa ainda não denunciou esta review.
     *
     * @return bool false se já tinha denunciado antes
     */
    public function denunciar(int $reviewId, int $utilizadorId, ?string $motivo): bool
    {
        $chave = ['review_id' => $reviewId, 'user_id' => $utilizadorId];

        // insertOrIgnore: duas denúncias ao mesmo tempo não dão erro 500
        // (a chave única review_id + user_id trava a segunda)
        $inseridas = DB::table('denuncias')->insertOrIgnore($chave + ['motivo' => $motivo, 'created_at' => now(), 'updated_at' => now()]);
        if (! $inseridas) {
            return false;
        }
        DenunciasQuery::limparCache();

        return true;
    }

    /** Mantém a review e tira-a da fila de moderação. */
    public function ignorarDenuncias(int $reviewId): void
    {
        DB::table('denuncias')->where('review_id', $reviewId)->delete();
        DenunciasQuery::limparCache();

        Auditoria::registar('denuncia.ignorada', "Review #{$reviewId}");
    }
}
