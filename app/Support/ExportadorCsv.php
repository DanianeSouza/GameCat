<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportação de listas para CSV (jogos e utilizadores, área de admin).
 *
 * Usa streamDownload: o ficheiro é escrito diretamente para o browser,
 * sem ficheiros temporários no servidor e sem pacotes extra.
 *
 * Segurança: protege contra "injeção de fórmulas" (CSV injection). Se um
 * utilizador se registar com o nome "=HYPERLINK(...)", o Excel trataria
 * esse texto como fórmula ao abrir o ficheiro. Qualquer célula que comece
 * por = + - @ (ou tab/enter) leva um apóstrofo à frente e passa a ser
 * texto simples.
 */
class ExportadorCsv
{
    /**
     * Ponto e vírgula: o Excel em português usa a vírgula nas casas
     * decimais e por isso separa as colunas com ";". Com "," o ficheiro
     * abria com tudo numa só coluna (parecia "código").
     */
    public const SEPARADOR = ';';

    /**
     * @param  string  $nomeFicheiro  ex.: "jogos.csv"
     * @param  array<int, string>  $cabecalho  primeira linha (nomes das colunas)
     * @param  iterable<int, array<int, mixed>>  $linhas  uma lista de valores por linha
     */
    public static function descarregar(string $nomeFicheiro, array $cabecalho, iterable $linhas): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $saida = fopen('php://output', 'w');

            // BOM UTF-8: faz o Excel mostrar bem os acentos (é, ç, ã…)
            fwrite($saida, "\xEF\xBB\xBF");

            fputcsv($saida, $cabecalho, self::SEPARADOR, '"', '');
            foreach ($linhas as $linha) {
                fputcsv($saida, array_map([self::class, 'celulaSegura'], $linha), self::SEPARADOR, '"', '');
            }

            fclose($saida);
        }, $nomeFicheiro, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            // O streamDownload já manda "attachment": descarrega sempre como ficheiro
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Neutraliza valores que o Excel/LibreOffice interpretariam como fórmula. */
    public static function celulaSegura(mixed $valor): mixed
    {
        if (is_string($valor) && $valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valor;
        }

        return $valor;
    }
}
