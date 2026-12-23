<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationCode extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Tu código de acceso — Fenrir Baby Shower')
            ->greeting('¡Hola!')->line('Usa este código para validar tu invitación:')
            ->line($this->code)->line('Vence en 10 minutos y puede usarse una sola vez. No lo compartas.')
            ->salutation('Equipo Fenrir Baby Shower');
    }
}
