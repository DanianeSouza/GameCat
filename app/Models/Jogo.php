<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * Modelo Eloquent do Jogo.
 *
 * Os controllers usam sobretudo DB::table('jogos') (query builder)
 * diretamente; este modelo serve principalmente para validações como
 * "exists:jogos,id" e para a pesquisa full-text com o Laravel Scout
 * (trait Searchable), que exige Eloquent.
 */
class Jogo extends Model
{
    use Searchable;

    /**
     * Classificações PEGI oficiais. O formulário de jogo só deixa escolher
     * estes valores e a validação recusa qualquer outro (auditoria B4).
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
