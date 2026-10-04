<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\RegrasEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registo de uma conta nova (formulário /register), chamado pelo Fortify.
 * Toda a conta nova começa com o papel Normal e tem de aceitar os Termos
 * de Utilização (a data da aceitação fica em users.termos_aceites_em).
 * O email tem de ser real (ver App\Support\RegrasEmail) e as duas
 * passwords iguais.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Valida os dados do formulário de registo e cria o utilizador (papel Normal por omissão).
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $this->validador($input)->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        // Prova da aceitação dos Termos (não é "fillable", por isso fica à parte)
        $user->forceFill(['termos_aceites_em' => now()])->save();

        return $user;
    }

    /**
     * Regras do formulário de registo. Não há regra "email único": um email
     * repetido é tratado pelo middleware RegistoNeutro (sem dizer no ecrã que
     * o email já tem conta); a base de dados recusa na mesma um duplicado.
     *
     * @param  array<string, mixed>  $input
     */
    public function validador(array $input): \Illuminate\Validation\Validator
    {
        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => RegrasEmail::registo(),
            'password' => $this->passwordRules(),
            'termos' => ['accepted'],
        ], [
            'termos.accepted' => 'Para criar conta tens de aceitar os Termos de Utilização.',
            'password.confirmed' => 'As duas passwords não são iguais.',
        ] + RegrasEmail::mensagens());
    }
}
