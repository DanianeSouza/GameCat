<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Otimização de imagens com a extensão GD do PHP (sem pacotes extra).
 *
 * Algumas capas da RAWG têm 5-10 MB e 4000+ px de largura. Num cartão de
 * 400 px isso é desperdício e torna o site lento. Aqui cada imagem é
 * reduzida para no máximo LARGURA_MAXIMA px e regravada em JPEG.
 */
class Imagens
{
    /** Chega para um fundo de ecrã inteiro em monitores Full HD. */
    public const LARGURA_MAXIMA = 1600;

    public const QUALIDADE_JPEG = 82;

    /** Imagens maiores do que isto (em píxeis) não são abertas pelo GD. */
    public const MAX_PIXEIS = 40_000_000;

    /**
     * Abre uma imagem com o GD, mas primeiro lê só o cabeçalho para saber o
     * tamanho: uma "bomba" de 30 000 x 30 000 píxeis (poucos KB comprimida)
     * pediria gigabytes de memória e mataria o pedido. Essas ficam por abrir.
     */
    public static function abrir(?string $conteudo): \GdImage|false
    {
        $info = $conteudo ? @getimagesizefromstring($conteudo) : false;
        if (! $info || $info[0] * $info[1] > self::MAX_PIXEIS) {
            return false;
        }

        return @imagecreatefromstring($conteudo);
    }

    /**
     * Reduz e recomprime a imagem (no disco por omissão), se valer a pena.
     *
     * @return bool true se o ficheiro foi alterado
     */
    public static function otimizar(string $caminho): bool
    {
        // Só JPEG: um PNG regravado como JPEG perdia a transparência e
        // ficava com a extensão errada
        if (! preg_match('/\.jpe?g$/i', $caminho) || ! function_exists('imagecreatefromstring') || ! Storage::exists($caminho)) {
            return false;
        }

        $original = Storage::get($caminho);
        $imagem = self::abrir($original);
        if (! $imagem) {
            return false; // formato que o GD não lê: fica como está
        }

        $largura = imagesx($imagem);
        $altura = imagesy($imagem);

        if ($largura > self::LARGURA_MAXIMA) {
            $novaAltura = (int) round($altura * self::LARGURA_MAXIMA / $largura);
            $reduzida = imagescale($imagem, self::LARGURA_MAXIMA, $novaAltura, IMG_BICUBIC);
            imagedestroy($imagem);
            $imagem = $reduzida;
        }

        // JPEG progressivo: aparece logo desfocado e vai ganhando nitidez
        imageinterlace($imagem, true);
        ob_start();
        imagejpeg($imagem, null, self::QUALIDADE_JPEG);
        $otimizada = ob_get_clean();
        imagedestroy($imagem);

        // Só substitui se poupar pelo menos 10%: assim correr o comando outra vez
        // não volta a comprimir (e a degradar) imagens que já foram otimizadas
        if (strlen($otimizada) > strlen($original) * 0.9) {
            return false;
        }

        Storage::put($caminho, $otimizada);

        return true;
    }

    /**
     * Volta a gravar uma imagem enviada por um utilizador, só com os píxeis.
     * As fotos do telemóvel trazem metadados EXIF (modelo, data e muitas
     * vezes a localização GPS) que ficavam públicos no disco "public".
     * Funciona com JPEG, PNG (mantém a transparência) e WebP.
     */
    public static function limparMetadados(?string $caminho): void
    {
        if (! $caminho || ! function_exists('imagecreatefromstring') || ! Storage::exists($caminho)) {
            return;
        }

        $imagem = self::abrir(Storage::get($caminho));
        if (! $imagem) {
            return;
        }

        ob_start();
        match (strtolower(pathinfo($caminho, PATHINFO_EXTENSION))) {
            'png' => (function () use ($imagem) {
                imagesavealpha($imagem, true);
                imagepng($imagem, null, 6);
            })(),
            'webp' => function_exists('imagewebp') ? imagewebp($imagem, null, 90) : imagejpeg($imagem, null, 90),
            default => imagejpeg($imagem, null, 90),
        };
        $limpa = ob_get_clean();
        imagedestroy($imagem);

        if ($limpa !== '' && $limpa !== false) {
            Storage::put($caminho, $limpa);
        }
    }

    /**
     * Cor de destaque de uma imagem, em hexadecimal (#rrggbb), usada no
     * brilho de fundo da ficha do jogo. É a média da imagem com a
     * saturação e o brilho ajustados: a média pura costuma dar castanhos
     * e cinzentos sem vida.
     */
    public static function corDominante(?string $caminho): ?string
    {
        if (! $caminho || ! function_exists('imagecreatefromstring') || ! Storage::exists($caminho)) {
            return null;
        }

        $imagem = self::abrir(Storage::get($caminho));
        if (! $imagem) {
            return null;
        }

        // Reduzir a 1x1 píxel com reamostragem = média de todas as cores
        $pixel = imagecreatetruecolor(1, 1);
        imagecopyresampled($pixel, $imagem, 0, 0, 0, 0, 1, 1, imagesx($imagem), imagesy($imagem));
        $rgb = imagecolorat($pixel, 0, 0);
        imagedestroy($imagem);
        imagedestroy($pixel);

        [$h, $s, $l] = self::paraHsl(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);

        // Mais viva e com brilho médio, para se ver bem sobre o fundo escuro
        return self::paraHex($h, max($s, 0.55), min(max($l, 0.45), 0.6));
    }

    /** @return array{0: float, 1: float, 2: float} matiz (0-1), saturação, luminosidade */
    private static function paraHsl(int $r, int $g, int $b): array
    {
        [$r, $g, $b] = [$r / 255, $g / 255, $b / 255];
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            return [0.0, 0.0, $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match ($max) {
            $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h / 6, $s, $l];
    }

    private static function paraHex(float $h, float $s, float $l): string
    {
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $canal = function (float $t) use ($p, $q): int {
            $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);
            $v = match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };

            return (int) round($v * 255);
        };

        return sprintf('#%02x%02x%02x', $canal($h + 1 / 3), $canal($h), $canal($h - 1 / 3));
    }

    /** Largura das miniaturas: chega para um cartão de ~400 px em ecrãs de alta densidade (2x). */
    public const LARGURA_MINIATURA = 800;

    public const QUALIDADE_MINIATURA = 82;

    /**
     * Onde fica a miniatura de uma imagem: na subpasta "mini", em WebP
     * (ex.: jogos/abc.jpg → jogos/mini/abc.webp).
     */
    public static function caminhoMiniatura(string $caminho): string
    {
        $pasta = trim(dirname($caminho), './');

        return ($pasta === '' ? '' : $pasta . '/') . 'mini/' . pathinfo($caminho, PATHINFO_FILENAME) . '.webp';
    }

    /**
     * Cria a miniatura WebP de uma imagem (se ainda não existir).
     * Os cartões passam a descarregar ~40 KB em vez de ~250 KB por capa,
     * e a imagem fica mais nítida porque o browser já não tem de a reduzir
     * de 1600 px para o tamanho do cartão.
     *
     * @return string|null caminho da miniatura, ou null se não deu para criar
     */
    public static function criarMiniatura(?string $caminho): ?string
    {
        if (! $caminho || ! function_exists('imagewebp') || ! Storage::exists($caminho)) {
            return null;
        }

        $destino = self::caminhoMiniatura($caminho);
        if (Storage::exists($destino)) {
            return $destino;
        }

        $imagem = self::abrir(Storage::get($caminho));
        if (! $imagem) {
            return null;
        }

        // PNG com paleta de cores (256 cores) não pode ser gravado em WebP
        if (! imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }

        $largura = imagesx($imagem);
        if ($largura > self::LARGURA_MINIATURA) {
            $reduzida = imagescale($imagem, self::LARGURA_MINIATURA, (int) round(imagesy($imagem) * self::LARGURA_MINIATURA / $largura), IMG_BICUBIC);
            imagedestroy($imagem);
            $imagem = $reduzida;
        }

        ob_start();
        imagewebp($imagem, null, self::QUALIDADE_MINIATURA);
        Storage::put($destino, ob_get_clean());
        imagedestroy($imagem);

        return $destino;
    }

    /**
     * URL para mostrar a imagem num cartão: a miniatura se existir, senão
     * o original (assim nada parte enquanto as miniaturas não forem criadas).
     */
    public static function urlMiniatura(?string $caminho): ?string
    {
        if (! $caminho) {
            return null;
        }

        $miniatura = self::caminhoMiniatura($caminho);

        return asset('storage/' . (Storage::exists($miniatura) ? $miniatura : $caminho));
    }

    /** Apaga uma imagem e a sua miniatura. */
    public static function apagar(?string $caminho): void
    {
        if ($caminho) {
            Storage::delete([$caminho, self::caminhoMiniatura($caminho)]);
        }
    }
}
