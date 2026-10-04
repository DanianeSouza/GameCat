<?php

namespace App\Http\Controllers;

use App\Queries\PesquisaRapidaQuery;
use App\Services\PesquisasRecentesService;
use App\Support\PesquisasRecentes;
use App\Support\Plataformas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pesquisa rápida (Ctrl+K) em todas as páginas e histórico de pesquisa.
 * A pesquisa é pública (JSON, 60 pedidos/minuto); o histórico só existe
 * para quem tem sessão iniciada.
 */
class PesquisaController extends Controller
{
    public function rapida(Request $request, PesquisaRapidaQuery $pesquisa): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $texto = (string) $request->query('q', '');
        $resultado = $pesquisa->procurar($texto);

        // Caixa vazia: mostra também as pesquisas recentes do utilizador
        if (trim($texto) === '' && $request->user()) {
            $resultado['recentes'] = PesquisasRecentes::listar($request->user()->id);
        }

        return response()->json($resultado);
    }

    /** Sugestões enquanto se escreve nas caixas de pesquisa das listas (jogos, estúdios, editoras, plataformas). */
    public function sugestoes(Request $request, PesquisaRapidaQuery $pesquisa): JsonResponse
    {
        $dados = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:jogos,estudios,editoras,plataformas'],
            'familia' => ['nullable', 'string', Rule::in(array_keys(Plataformas::FAMILIAS))],
        ]);

        return response()->json(['sugestoes' => $pesquisa->sugerir($dados['tipo'] ?? 'jogos', (string) ($dados['q'] ?? ''), $dados['familia'] ?? null)]);
    }

    /** Guarda uma pesquisa feita na caixa rápida (o catálogo guarda sozinho). */
    public function guardar(Request $request, PesquisasRecentesService $historico): JsonResponse
    {
        $dados = $request->validate(['termo' => ['required', 'string', 'max:100']]);
        $historico->guardar($request->user()->id, $dados['termo']);

        return response()->json(['recentes' => PesquisasRecentes::listar($request->user()->id)]);
    }

    public function limpar(Request $request, PesquisasRecentesService $historico)
    {
        $historico->limpar($request->user()->id);

        return $request->expectsJson()
            ? response()->json(['recentes' => []])
            : back()->with('message', 'Histórico de pesquisa apagado.');
    }
}
