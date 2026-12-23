<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EventMessage;
use App\Notifications\InvitationCode;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Support\Facades\Mail;

class EmailTemplateTest extends AccessTestCase
{
    public function test_emails_render_ulfito_inline_and_preserve_links_codes_and_plain_text(): void
    {
        config(['mail.default' => 'array']);
        $user = User::factory()->create();
        $notifications = [new VerifyAccountEmail, new ResetAccountPassword('demo-token'), new InvitationCode('012345'),
            new EventMessage('Una invitación', '<script>alert("test")</script> Con cariño.', 'https://example.test/invitation?a=1&b=2')];
        foreach ($notifications as $notification) {
            $mail = $notification->toMail($user);
            $sent = Mail::send($mail->view, $mail->viewData, fn ($message) => $message->to('preview@example.test')->subject($mail->subject));
            $email = $sent->getSymfonySentMessage()->getOriginalMessage();
            $this->assertStringContainsString('Ulfito', $email->getHtmlBody());
            $this->assertStringContainsString('cid:', $email->getHtmlBody());
            $this->assertNotEmpty($email->getTextBody());
            if (isset($mail->viewData['actionUrl'])) {
                $this->assertStringContainsString($mail->viewData['actionUrl'], $email->getTextBody());
            }
            if ($notification instanceof InvitationCode) {
                $this->assertStringContainsString('012345', $email->getHtmlBody());
                $this->assertStringContainsString('10 minutos', $email->getTextBody());
            }
            if ($notification instanceof EventMessage) {
                $this->assertStringNotContainsString('<script>', $email->getHtmlBody());
                $this->assertStringContainsString('&lt;script&gt;', $email->getHtmlBody());
            }
        }
    }
}
