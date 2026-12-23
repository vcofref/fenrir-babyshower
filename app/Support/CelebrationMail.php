<?php

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;

class CelebrationMail
{
    public static function notification(string $subject, array $data): MailMessage
    {
        return (new MailMessage)->subject($subject)->view(['html' => 'emails.message', 'text' => 'emails.message-text'], $data);
    }

    public static function event(array $payload, string $kind): array
    {
        $closing = $kind === 'thankyou';
        if (! $closing && empty($payload['url']) && preg_match('/ Accede de forma privada: (https?:\/\/\S+)$/u', $payload['text'], $match)) {
            $payload['url'] = $match[1];
            $payload['text'] = substr($payload['text'], 0, -strlen($match[0]));
        }

        return ['heading' => $closing ? 'Gracias por ser parte de esta historia.' : ($kind === 'reminder' ? 'Ya se acerca ese día tan especial.' : 'Cuidemos los detalles de la celebración.'),
            'eyebrow' => $closing ? 'LOS MOMENTOS BONITOS SE QUEDAN CONTIGO' : 'UN ENCUENTRO LLENO DE CARIÑO',
            'intro' => $closing ? 'Cada gesto y cada abrazo hicieron más bonita esta espera.' : 'Ulfito te acompaña a preparar este encuentro con tranquilidad.',
            'text' => $payload['text'], 'actionUrl' => $payload['url'] ?? null, 'actionText' => 'Ver mi celebración',
            'notice' => $closing ? 'Este agradecimiento no requiere ninguna acción. El enlace del evento ya no está disponible.' : 'El acceso es privado y puede requerir verificar tu cuenta y tu invitación.'];
    }
}
