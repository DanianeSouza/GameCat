<?php

namespace App\Support;

use App\Models\User;

/**
 * Links do menu, partilhados pelo cabeçalho e pela gaveta (partials/cabecalho,
 * partials/gaveta, partials/nav). Assim a lista existe num só sítio.
 *
 * Cada link: nome, rota, ativo (página atual), ícone Lucide e, nos de
 * administração, um número opcional (badge).
 */
class Navegacao
{
    /** @return array<int, array{nome: string, rota: string, ativo: bool, icone: string}> */
    public static function catalogo(?User $utilizador): array
    {
        // Início (a página geral) para todos; o painel pessoal só com sessão
        $links = [['nome' => 'Início', 'rota' => 'home', 'ativo' => request()->routeIs('home'), 'icone' => 'house']];
        if ($utilizador) {
            $links[] = ['nome' => 'Dashboard', 'rota' => 'dashboard', 'ativo' => request()->routeIs('dashboard'), 'icone' => 'layout-dashboard'];
        }

        $links[] = ['nome' => 'Jogos', 'rota' => 'jogos.index', 'ativo' => request()->routeIs('jogos.*'), 'icone' => 'gamepad-2'];
        $links[] = ['nome' => 'Plataformas', 'rota' => 'plataformas.index', 'ativo' => request()->routeIs('plataformas.*'), 'icone' => 'layers'];
        $links[] = ['nome' => 'Estúdios', 'rota' => 'estudios.index', 'ativo' => request()->routeIs('estudios.*'), 'icone' => 'building'];
        $links[] = ['nome' => 'Editoras', 'rota' => 'editoras.index', 'ativo' => request()->routeIs('editoras.*'), 'icone' => 'briefcase'];

        // Estatísticas só para membros; os visitantes têm a zona de descanso (versão curta)
        if ($utilizador) {
            $links[] = ['nome' => 'Estatísticas', 'rota' => 'estatisticas', 'ativo' => request()->routeIs('estatisticas'), 'icone' => 'chart-column'];
        }

        $links[] = ['nome' => 'Zona de descanso', 'rota' => 'descanso', 'ativo' => request()->routeIs('descanso'), 'icone' => 'coffee'];

        return $links;
    }

    /** @return array<int, array{nome: string, rota: string, ativo: bool, icone: string, badge?: int}> */
    public static function administracao(?User $utilizador, int $denunciasPendentes = 0): array
    {
        $ehAdmin = $utilizador?->can('gerir-catalogo') ?? false;
        $podeModerar = $utilizador?->can('moderar') ?? false;
        $links = [];

        if ($ehAdmin) {
            $links[] = ['nome' => 'Utilizadores', 'rota' => 'admin.users.index', 'ativo' => request()->routeIs('admin.users.*'), 'icone' => 'users'];
        }
        if ($podeModerar) {
            $links[] = ['nome' => 'Denúncias', 'rota' => 'admin.denuncias.index', 'ativo' => request()->routeIs('admin.denuncias.*'), 'icone' => 'shield-alert', 'badge' => $denunciasPendentes];
        }
        if ($ehAdmin) {
            $links[] = ['nome' => 'Auditoria', 'rota' => 'admin.auditoria.index', 'ativo' => request()->routeIs('admin.auditoria.*'), 'icone' => 'file-code'];
        }

        return $links;
    }

    /**
     * Onde pesquisa a caixa da gaveta: na lista da página atual (estúdios,
     * editoras) ou, por omissão, nos jogos.
     *
     * @return array{rota: string, nome: string}
     */
    public static function alvoPesquisa(): array
    {
        return match (true) {
            request()->routeIs('estudios.*') => ['rota' => 'estudios.index', 'nome' => 'estudios'],
            request()->routeIs('editoras.*') => ['rota' => 'editoras.index', 'nome' => 'editoras'],
            default => ['rota' => 'jogos.index', 'nome' => 'jogos'],
        };
    }
}
