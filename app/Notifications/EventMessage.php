<?php

namespace App\Notifications;

use App\Support\CelebrationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventMessage extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $subject, public string $text, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return CelebrationMail::notification($this->subject, [
            'heading' => 'Hay un lugar para ti en esta dulce espera.', 'eyebrow' => 'LOS MEJORES MOMENTOS SE COMPARTEN',
            'intro' => 'Te invitamos a ser parte de una bienvenida llena de amor.', 'text' => $this->text,
            'actionText' => 'Ver mi invitación', 'actionUrl' => $this->url,
            'notice' => 'Esta invitación es privada. Para entrar, verifica tu cuenta y el código que recibirás en tu correo. Si no reconoces esta invitación, puedes ignorarla.',
        ]);
    }
}
