<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyAccountEmail extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url)
    {
        return (new MailMessage)->subject('Verifica tu correo — Fenrir Baby Shower')
            ->greeting('¡Hola!')->line('Confirma tu correo para acceder a tu cuenta.')
            ->action('Verificar mi correo', $url)->line('Este enlace vence en 60 minutos. Si no solicitaste esta cuenta, ignora el mensaje.')
            ->salutation('Equipo Fenrir Baby Shower');
    }
}
