<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Famílias de plataformas e as secções do catálogo.
 *
 * Cada plataforma (PlayStation 5, iOS, Nintendo Switch...) pertence a uma
 * família; as famílias agrupam-se em três secções:
 *
 *   Mobile   → Android, iOS
 *   PC       → PC (Windows, macOS, Linux)
 *   Consolas → PlayStation, Xbox, Nintendo
 *
 * A família é deduzida do "slug" da plataforma, por isso funciona com
 * qualquer plataforma que a RAWG devolva (incluindo consolas antigas).
 */
class Plataformas
{
    /**
     * Famílias, pela ordem em que aparecem no site.
     * rawg = id da "parent platform" na RAWG (usado na importação).
     */
    public const FAMILIAS = [
        'android' => ['nome' => 'Android', 'curto' => 'Android', 'seccao' => 'mobile', 'icone' => 'smartphone', 'rawg' => 8],
        'ios' => ['nome' => 'iOS', 'curto' => 'iOS', 'seccao' => 'mobile', 'icone' => 'smartphone', 'rawg' => 4],
        'pc' => ['nome' => 'PC', 'curto' => 'PC', 'seccao' => 'pc', 'icone' => 'monitor', 'rawg' => 1],
        'playstation' => ['nome' => 'PlayStation', 'curto' => 'PS', 'seccao' => 'consolas', 'icone' => 'gamepad-2', 'rawg' => 2],
        'xbox' => ['nome' => 'Xbox', 'curto' => 'Xbox', 'seccao' => 'consolas', 'icone' => 'gamepad-2', 'rawg' => 3],
        'nintendo' => ['nome' => 'Nintendo', 'curto' => 'Switch', 'seccao' => 'consolas', 'icone' => 'gamepad-2', 'rawg' => 7],
        'outra' => ['nome' => 'Outras', 'curto' => 'Outras', 'seccao' => 'outras', 'icone' => 'joystick', 'rawg' => null],
    ];

    public const SECCOES = [
        'mobile' => 'Mobile',
        'pc' => 'PC',
        'consolas' => 'Consolas',
        'outras' => 'Outras',
    ];

    /** Plataformas criadas logo na instalação, para o formulário de jogo ter opções. */
    public const BASE = [
        'android' => 'Android',
        'ios' => 'iOS',
        'pc' => 'PC',
        'macos' => 'macOS',
        'linux' => 'Linux',
        'playstation5' => 'PlayStation 5',
        'playstation4' => 'PlayStation 4',
        'xbox-series-x' => 'Xbox Series S/X',
        'xbox-one' => 'Xbox One',
        'nintendo-switch' => 'Nintendo Switch',
    ];

    /** Família de uma plataforma a partir do slug (ex.: "playstation5" → "playstation"). */
    public static function familiaDe(string $slug): string
    {
        $slug = Str::lower($slug);

        return match (true) {
            $slug === 'android' => 'android',
            $slug === 'ios' => 'ios',
            in_array($slug, ['pc', 'macos', 'macintosh', 'linux', 'apple-ii', 'commodore-amiga'], true) => 'pc',
            str_contains($slug, 'playstation') || str_starts_with($slug, 'ps-') => 'playstation',
            str_contains($slug, 'xbox') => 'xbox',
            str_contains($slug, 'nintendo') || str_contains($slug, 'wii') || str_contains($slug, 'game-boy')
                || str_contains($slug, 'gamecube') || in_array($slug, ['snes', 'nes'], true) => 'nintendo',
            default => 'outra',
        };
    }

    public static function existe(string $familia): bool
    {
        return array_key_exists($familia, self::FAMILIAS);
    }

    public static function nome(string $familia): string
    {
        return self::FAMILIAS[$familia]['nome'] ?? Str::headline($familia);
    }

    /**
     * Famílias agrupadas por secção, sem "Outras" (só para menus).
     *
     * @return array<string, array<string, array<string, mixed>>> secção → família → dados
     */
    public static function porSeccao(bool $incluirOutras = false): array
    {
        $grupos = [];
        foreach (self::FAMILIAS as $familia => $dados) {
            if ($familia === 'outra' && ! $incluirOutras) {
                continue;
            }
            $grupos[$dados['seccao']][$familia] = $dados;
        }

        return $grupos;
    }
}
