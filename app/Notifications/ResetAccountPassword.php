<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function toMail($notifiable)
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)->subject('Recupera tu acceso — Fenrir Baby Shower')
            ->greeting('¡Hola!')->line('Recibimos una solicitud para cambiar tu contraseña.')
            ->action('Cambiar mi contraseña', $url)->line('Este enlace vence en 60 minutos y solo puede usarse una vez. Si no lo solicitaste, ignora este mensaje.')
            ->salutation('Equipo Fenrir Baby Shower');
    }
}
