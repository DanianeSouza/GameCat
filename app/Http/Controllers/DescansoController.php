<?php

namespace App\Http\Controllers;

use App\Queries\RankingQuery;
use App\Services\RankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Zona de descanso: a página (pública, com uma atividade para visitantes)
 * e o ranking dos jogos (só com sessão iniciada).
 */
class DescansoController extends Controller
{
    public function index()
    {
        return view('descanso');
    }

    public function ranking(Request $request, string $jogo, RankingQuery $ranking): JsonResponse
    {
        abort_unless(array_key_exists($jogo, RankingQuery::JOGOS), 404);

        return response()->json($ranking->ranking($jogo, $request->user()->id));
    }

    /** Uma partida começou: o servidor anota a hora (não confia no relógio do browser). */
    public function comecar(Request $request)
    {
        $dados = $request->validate(['jogo' => ['required', Rule::in(array_keys(RankingQuery::JOGOS))]]);
        $request->session()->put('partidas.' . $dados['jogo'], now()->getTimestampMs() / 1000);

        return response()->noContent();
    }

    /** Guarda o resultado de uma partida e devolve o ranking atualizado. */
    public function guardar(Request $request, RankingQuery $ranking, RankingService $pontuacoes): JsonResponse
    {
        $dados = $request->validate([
            'jogo' => ['required', Rule::in(array_keys(RankingQuery::JOGOS))],
            'pontos' => ['required', 'integer', 'min:1'],
        ]);
        // Valores impossíveis (feitos à mão) são recusados
        $request->validate(['pontos' => ['integer', 'max:' . RankingQuery::JOGOS[$dados['jogo']]]], ['pontos.max' => 'Pontuação inválida.']);

        // A pontuação tem de caber no tempo jogado desde o início da partida
        // (cada partida só conta uma vez: o início é apagado aqui)
        $inicio = $request->session()->pull('partidas.' . $dados['jogo']);
        $ritmo = RankingQuery::RITMO[$dados['jogo']];
        $segundos = $inicio ? now()->getTimestampMs() / 1000 - (float) $inicio : null;
        if ($segundos === null
            || $segundos < $ritmo['minimo_segundos']
            || $dados['pontos'] > $ritmo['por_segundo'] * $segundos + 50) {
            throw ValidationException::withMessages(['pontos' => 'Esta partida não contou para o ranking.']);
        }

        $pontuacoes->guardar($request->user()->id, $dados['jogo'], $dados['pontos']);

        return response()->json($ranking->ranking($dados['jogo'], $request->user()->id));
    }
}
