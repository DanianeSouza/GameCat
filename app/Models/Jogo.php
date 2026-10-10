<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * Modelo Eloquent do Jogo.
 *
 * As leituras e escritas usam o query builder (DB::table) em app/Queries e
 * app/Services; este modelo existe para a pesquisa full-text com o
 * Laravel Scout (trait Searchable), que exige Eloquent, e para as
 * constantes do domínio (PEGI, géneros).
 */
class Jogo extends Model
{
    use Searchable;

    /**
     * Classificações PEGI oficiais: o formulário só mostra estas e a
     * validação recusa qualquer outra.
     */
    const PEGIS = ['3', '7', '12', '16', '18'];

    // As plataformas estão na tabela "plataformas" (um jogo pode ter várias),
    // ligadas pela tabela jogo_plataforma. Ver App\Support\Plataformas.

    protected $fillable = ['nome', 'descricao', 'capa', 'data_lancamento', 'genero', 'pegi', 'estudio_id'];

    /**
     * Campos usados pelo Scout na pesquisa full-text (driver "database"
     * -- pesquisa direto na tabela "jogos", sem precisar de nenhum
     * serviço externo nem de reindexação).
     */
    public function toSearchableArray(): array
    {
        return [
            'nome' => $this->nome,
            'genero' => $this->genero,
        ];
    }
}
