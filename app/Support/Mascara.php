<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Esconde parte de dados pessoais antes de os mostrar no ecrã
 * (minimização de dados, RGPD).
 */
class Mascara
{
    /** "joana.silva@gmail.com" → "jo*********@gmail.com" */
    public static function email(string $email): string
    {
        $local = Str::before($email, '@');
        $dominio = Str::after($email, '@');

        return Str::mask($local, '*', min(2, strlen($local))) . '@' . $dominio;
    }
}
