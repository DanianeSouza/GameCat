<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Regras do email no registo: formato estrito (RFC), domínio com extensão
 * (ex.: @gmail.com, @yahoo.com, @escola.pt) e, fora dos testes, domínio que
 * existe mesmo e recebe correio (DNS/MX). Assim evitam-se contas com
 * emails inventados ou mal escritos, que nunca receberiam a verificação.
 */
class RegrasEmail
{
    /** @return array<int, mixed> */
    public static function registo(): array
    {
        $formato = config('seguranca.email_dns') ? 'email:rfc,strict,dns' : 'email:rfc,strict';

        return [
            'required',
            'string',
            'max:255',
            $formato,
            // nome@dominio.extensao, extensão só com letras (2+)
            'regex:/^[^@\s]+@[^@\s]+\.[A-Za-z]{2,}$/',
            Rule::unique(User::class),
        ];
    }

    /** @return array<string, string> */
    public static function mensagens(): array
    {
        return [
            'email.email' => 'Indica um email válido e que exista (ex.: nome@gmail.com).',
            'email.regex' => 'Indica um email válido e que exista (ex.: nome@gmail.com).',
            'email.unique' => 'Já existe uma conta com este email.',
        ];
    }
}
