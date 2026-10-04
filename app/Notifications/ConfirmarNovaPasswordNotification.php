<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email com o link para confirmar uma nova password (ver PasswordService).
 * Síncrono, como as outras notificações do projeto (sem worker de filas).
 */
class ConfirmarNovaPasswordNotification extends Notification
{
    public function __construct(protected string $codigo)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutos = (int) config('seguranca.confirmar_password_minutos', 60);

        return (new MailMessage)
            ->subject('Confirma a tua nova password · ' . config('app.name'))
            ->greeting('Olá, ' . $notifiable->name . '!')
            ->line('Pediste para mudar a password da tua conta. A nova password só passa a valer depois de confirmares.')
            ->action('Confirmar nova password', route('password.alterar.confirmar', $this->codigo))
            ->line("O link é válido durante {$minutos} minutos e só pode ser usado uma vez.")
            ->line('Se não foste tu, ignora este email: a tua password continua igual. Recomendamos que a mudes assim que puderes.');
    }
}
