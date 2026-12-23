<?php

namespace App\Notifications;

use App\Support\CelebrationMail;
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
        return CelebrationMail::notification('Tu código de acceso — Fenrir Baby Shower', [
            'heading' => 'Un pasito más para acompañar esta espera.', 'eyebrow' => 'TU INVITACIÓN ES SOLO PARA TI',
            'intro' => 'Ya casi estás dentro de esta celebración tan especial.',
            'text' => 'Escribe este código en la pantalla donde solicitaste verificar tu invitación.', 'code' => $this->code,
            'notice' => 'Vence en 10 minutos y puede usarse una sola vez. No lo compartas. Si no lo solicitaste, puedes ignorar este mensaje.',
        ]);
    }
}
