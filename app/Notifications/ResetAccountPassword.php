<?php

namespace App\Notifications;

use App\Support\CelebrationMail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class ResetAccountPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function toMail($notifiable)
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return CelebrationMail::notification('Recupera tu acceso — Fenrir Baby Shower', [
            'heading' => 'Volvamos a tu espacio de celebraciones.', 'eyebrow' => 'ESTAMOS AQUÍ PARA AYUDARTE',
            'intro' => 'A veces, entre tantos preparativos, una contraseña se nos puede olvidar.',
            'text' => 'Recibimos una solicitud para cambiar la contraseña de tu cuenta. Si la hiciste tú, este botón te llevará a elegir una nueva.',
            'actionText' => 'Elegir una nueva contraseña', 'actionUrl' => $url,
            'notice' => "El enlace vence en {$minutes} minutos y solo puede usarse una vez. Si no solicitaste el cambio, ignora este correo: tu contraseña seguirá igual.",
        ]);
    }
}
