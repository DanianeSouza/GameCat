<?php

namespace App\Services\Rawg;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Cliente HTTP da API RAWG (https://rawg.io/apidocs).
 *
 * Só faz pedidos e devolve os dados em bruto (arrays); a conversão para o
 * formato do catálogo é feita em ImportadorRawg. Separar as duas coisas
 * permite testar o importador sem internet (Http::fake nos testes).
 */
class RawgCliente
{
    /** Máximo que a RAWG devolve por página. */
    private const POR_PAGINA = 40;

    public function __construct(
        private ?string $chave = null,
        private ?string $url = null,
    ) {
        $this->chave ??= config('services.rawg.key');
        $this->url ??= config('services.rawg.url');
    }

    /**
     * Jogos mais populares primeiro, opcionalmente de uma só família de
     * plataformas ("parent platform" da RAWG: 1 PC, 2 PlayStation, 3 Xbox,
     * 4 iOS, 7 Nintendo, 8 Android — ver App\Support\Plataformas).
     * Faz os pedidos de página em página até juntar $quantidade jogos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jogos(int $quantidade, ?int $familiaRawg = null, array $filtros = []): array
    {
        $jogos = [];
        $pagina = 1;

        while (count($jogos) < $quantidade) {
            // $filtros: outros parâmetros da RAWG (dates, tags, metacritic, ordering…)
            $resposta = $this->pedir('games', array_filter($filtros + [
                'parent_platforms' => $familiaRawg,
                'ordering' => '-added',
                'page_size' => min(self::POR_PAGINA, $quantidade),
                'page' => $pagina,
            ]));

            $jogos = array_merge($jogos, $resposta['results'] ?? []);

            if (empty($resposta['next'])) {
                break; // não há mais páginas
            }
            $pagina++;
        }

        return array_slice($jogos, 0, $quantidade);
    }

    /**
     * Detalhe de um jogo: traz a descrição, os estúdios (developers) e as
     * editoras (publishers), que a lista não inclui.
     *
     * @return array<string, mixed>
     */
    public function detalheJogo(int $rawgId): array
    {
        return $this->pedir("games/{$rawgId}");
    }

    /**
     * Links do jogo em cada loja: [{store_id, url}, ...].
     *
     * @return array<int, array<string, mixed>>
     */
    public function lojasJogo(int $rawgId): array
    {
        return $this->pedir("games/{$rawgId}/stores")['results'] ?? [];
    }

    /**
     * Trailers do jogo: [{id, name, preview, data: {480, max}}, ...].
     *
     * @return array<int, array<string, mixed>>
     */
    public function trailers(int $rawgId): array
    {
        return $this->pedir("games/{$rawgId}/movies")['results'] ?? [];
    }

    /**
     * Screenshots oficiais do jogo: [{id, image}, ...]. Usado para corrigir
     * galerias com imagens que não eram do jogo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function screenshots(int $rawgId): array
    {
        return $this->pedir("games/{$rawgId}/screenshots")['results'] ?? [];
    }

    /**
     * Procura jogos pelo nome (para ligar à RAWG os jogos criados à mão ou
     * vindos do catálogo antigo, que não têm rawg_id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function procurar(string $nome, int $quantos = 5): array
    {
        return $this->pedir('games', ['search' => $nome, 'search_precise' => 'true', 'page_size' => $quantos])['results'] ?? [];
    }

    /**
     * A chave vai no URL dos pedidos (?key=...) e as exceções de rede trazem
     * o URL na mensagem: antes de mostrar ou registar uma mensagem, a chave
     * é trocada por ***.
     */
    public static function semChave(string $mensagem): string
    {
        $chave = (string) config('services.rawg.key');

        return $chave !== '' ? str_replace($chave, '***', $mensagem) : $mensagem;
    }

    /** Tamanho máximo de uma imagem descarregada (as capas da RAWG rondam 1-10 MB). */
    public const MAX_BYTES_IMAGEM = 15 * 1024 * 1024;

    /**
     * Conteúdo binário de uma imagem (capa ou screenshot).
     * Só descarrega por https do servidor de imagens da RAWG, para um URL
     * estranho na resposta da API não pôr o servidor a pedir outros sites
     * (SSRF), e recusa ficheiros enormes.
     */
    public function descarregarImagem(string $url): ?string
    {
        $partes = parse_url($url);
        if (($partes['scheme'] ?? '') !== 'https' || ! in_array($partes['host'] ?? '', ['media.rawg.io'], true)) {
            return null;
        }

        try {
            $resposta = Http::timeout(30)->retry(2, 500, throw: false)->get($url);
        } catch (ConnectionException) {
            return null; // sem rede: o jogo fica sem esta imagem
        }

        if (! $resposta->successful() || strlen($resposta->body()) > self::MAX_BYTES_IMAGEM) {
            return null;
        }

        return $resposta->body();
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @return array<string, mixed>
     */
    private function pedir(string $caminho, array $parametros = []): array
    {
        if (! $this->chave) {
            throw new \RuntimeException('Falta a chave da RAWG: define RAWG_API_KEY no ficheiro .env.');
        }

        $resposta = $this->http()->get($caminho, $parametros + ['key' => $this->chave]);

        if ($resposta->status() === 401) {
            throw new \RuntimeException('A RAWG recusou a chave (401). Confirma o RAWG_API_KEY no .env.');
        }

        // Outros erros (500, sem internet…) lançam exceção com o código HTTP
        return $resposta->throw()->json();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->url)
            ->acceptJson()
            ->timeout(30)
            // Repete até 2 vezes em falhas temporárias (rede, 429, 5xx)
            ->retry(2, 1000, fn ($erro) => ! ($erro instanceof RequestException) || $erro->response->status() >= 429, throw: false);
    }
}
