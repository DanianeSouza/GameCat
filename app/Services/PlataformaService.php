<?php

namespace App\Services;

use App\Support\Auditoria;
use App\Support\CachesCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Plataformas criadas à mão (só administradores), registadas na auditoria. */
class PlataformaService
{
    /** Cria a plataforma numa família (ex.: "Steam Deck" em PC) e devolve o id. */
    public function criar(string $nome, string $familia): int
    {
        // O slug identifica a plataforma nos filtros (?plataforma=steam-deck); tem de ser único
        $base = Str::slug($nome) ?: 'plataforma';
        $slug = $base;
        for ($i = 2; DB::table('plataformas')->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $id = DB::table('plataformas')->insertGetId([
            'nome' => $nome, 'slug' => $slug, 'familia' => $familia,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        CachesCatalogo::limpar();
        Auditoria::registar('plataforma.criada', "Plataforma #{$id} ({$nome}, {$familia})");

        return $id;
    }
}
