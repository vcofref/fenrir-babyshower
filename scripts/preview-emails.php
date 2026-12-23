<?php

use App\Models\User;
use App\Notifications\EventMessage;
use App\Notifications\InvitationCode;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use App\Support\CelebrationMail;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Mail;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('project.environment') !== 'dev' || ! app()->environment('local') || config('mail.default') !== 'smtp' || config('mail.mailers.smtp.host') !== 'mailpit') {
    throw new RuntimeException('Email previews require dev/local with SMTP to Mailpit.');
}

$user = new User(['email' => 'preview@example.test']);
$user->forceFill(['_id' => 'preview-only']);
$examples = [
    (new VerifyAccountEmail)->toMail($user),
    (new ResetAccountPassword('not-a-real-token'))->toMail($user),
    (new InvitationCode('012345'))->toMail($user),
    (new EventMessage('Tienes una invitación', 'Hay una familia que quiere compartir contigo la llegada de su bebé.', url('/login')))->toMail($user),
    CelebrationMail::notification('Recordatorio de tu celebración', CelebrationMail::event(['text' => 'Se acerca el día de reunirnos. Revisa la hora y las indicaciones para llegar con tranquilidad.', 'url' => url('/login')], 'reminder')),
    CelebrationMail::notification('Gracias por acompañarnos', CelebrationMail::event(['text' => 'Gracias por ser parte de esta celebración. Su plazo terminó y los datos del evento fueron eliminados.'], 'thankyou')),
];
foreach ($examples as $example) {
    $data = $example->viewData;
    if (! empty($data['actionUrl'])) {
        $data['actionUrl'] = url('/login');
    }
    $data['notice'] = ($data['notice'] ?? '').' Vista previa de diseño: no contiene códigos ni enlaces de acceso válidos.';
    $sent = Mail::send($example->view, $data, fn ($message) => $message->to('preview@example.test')->subject('[Vista previa] '.$example->subject));
    $email = $sent->getSymfonySentMessage()->getOriginalMessage();
    if (! str_contains($email->getHtmlBody(), 'cid:') || ! $email->getTextBody()) {
        throw new RuntimeException('Missing inline image or plain text.');
    }
}
echo "Six email previews delivered only to local Mailpit.\n";
