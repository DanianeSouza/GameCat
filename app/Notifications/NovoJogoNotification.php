<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificação por email enviada aos seguidores de um estúdio quando este
 * lança um novo jogo. Disparada em JogoService::criar.
 *
 * Não implementa ShouldQueue de propósito: o projeto não tem um worker de
 * filas a correr (QUEUE_CONNECTION=sync por omissão), por isso o envio é
 * síncrono, como o resto da aplicação.
 */
class NovoJogoNotification extends Notification
{
    /**
     * @param  object  $jogo  Linha da tabela "jogos" (id, nome, ...)
     * @param  string  $estudioNome
     */
    public function __construct(protected object $jogo, protected string $estudioNome)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Conteúdo do email: nome do jogo e do estúdio, com link para a ficha. */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Novo jogo de ' . $this->estudioNome . ': ' . $this->jogo->nome)
            ->greeting('Olá, ' . $notifiable->name . '!')
            ->line($this->estudioNome . ', que segues no ' . config('app.name') . ', acabou de lançar um novo jogo.')
            ->line('Jogo: ' . $this->jogo->nome)
            ->action('Ver Jogo', route('jogos.show', $this->jogo->id))
            ->line('Se já não quiseres receber estas notificações, basta deixares de seguir o estúdio na página de Estúdios.');
    }
}
