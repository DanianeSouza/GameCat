<?php

namespace App\Services;

use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;

/** Alterações a editoras (só administradores), registadas na auditoria. */
class EditoraService
{
    public function criar(string $nome): int
    {
        $id = DB::table('editoras')->insertGetId(['nome' => $nome, 'created_at' => now(), 'updated_at' => now()]);
        Auditoria::registar('editora.criada', "Editora #{$id} ({$nome})");

        return $id;
    }

    public function atualizar(int $id, string $nome): void
    {
        DB::table('editoras')->where('id', $id)->firstOrFail();
        DB::table('editoras')->where('id', $id)->update(['nome' => $nome, 'updated_at' => now()]);
        Auditoria::registar('editora.atualizada', "Editora #{$id} ({$nome})");
    }

    /** Apaga a editora; os jogos ficam, só perdem a ligação a ela. */
    public function apagar(int $id): void
    {
        $editora = DB::table('editoras')->where('id', $id)->firstOrFail();

        DB::transaction(function () use ($id) {
            DB::table('jogo_editora')->where('editora_id', $id)->delete();
            DB::table('editoras')->where('id', $id)->delete();
        });

        Auditoria::registar('editora.apagada', "Editora #{$id} ({$editora->nome})");
    }
}
