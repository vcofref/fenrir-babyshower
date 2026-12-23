<?php

namespace App\Notifications;

use App\Support\CelebrationMail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class VerifyAccountEmail extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url)
    {
        $minutes = config('auth.verification.expire', 60);

        return CelebrationMail::notification('Verifica tu correo — Fenrir Baby Shower', [
            'heading' => 'Tu espacio para celebrar está por comenzar.', 'eyebrow' => 'QUÉ BONITO TENERTE AQUÍ',
            'intro' => '¡Hola! Ulfito te da la bienvenida a esta dulce espera.',
            'text' => 'Antes de preparar cada detalle, confirma que este correo es tuyo. Así cuidamos tu cuenta y el espacio privado de tu celebración.',
            'actionText' => 'Sí, este es mi correo', 'actionUrl' => $url,
            'notice' => "Este enlace vence en {$minutes} minutos. Si no creaste esta cuenta, puedes ignorar este mensaje.",
        ]);
    }
}
