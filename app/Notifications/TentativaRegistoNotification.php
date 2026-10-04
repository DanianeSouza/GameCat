<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alguém tentou criar uma conta com um email que já está registado.
 * O site não o diz no ecrã (seria uma forma de descobrir quem tem conta);
 * avisa antes o dono do email, por email (ver RegistoNeutro).
 */
class TentativaRegistoNotification extends Notification
{
    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Já tens conta no ' . config('app.name'))
            ->greeting('Olá, ' . $notifiable->name . '!')
            ->line('Alguém tentou criar uma conta nova com este email, mas já tens uma conta.')
            ->action('Entrar na minha conta', route('login'))
            ->line('Não te lembras da password? Usa "Esqueci-me da password" no ecrã de entrar.')
            ->line('Se não foste tu, podes ignorar este email: a tua conta não mudou.');
    }
}
