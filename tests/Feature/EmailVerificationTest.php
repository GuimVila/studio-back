<?php

namespace Tests\Feature;

use App\Mail\VerifyAccountEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_unverified_user_and_sends_verification_mail(): void
    {
        Mail::fake();

        $this->postJson('/api/register', [
            'name' => 'Guillem Vila',
            'email' => 'guillem@example.com',
            'password' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('email_verification_sent', true)
            ->assertJsonStructure([
                'user',
                'token',
                'email_verification_sent',
            ]);

        $user = User::where('email', 'guillem@example.com')->firstOrFail();

        $this->assertFalse($user->hasVerifiedEmail());

        Mail::assertSent(VerifyAccountEmail::class, function (VerifyAccountEmail $mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    public function test_signed_verification_link_marks_email_as_verified(): void
    {
        config(['app.frontend_url' => 'https://guillemvila.com']);

        $user = User::factory()->unverified()->create([
            'email' => 'guillem@example.com',
        ]);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $this->get($url)
            ->assertRedirect('https://guillemvila.com/verify-email?status=verified');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_mail_contains_visible_button_and_fallback_link(): void
    {
        $user = User::factory()->unverified()->create([
            'name' => 'Guillem',
            'email' => 'guillem@example.com',
        ]);

        $html = (new VerifyAccountEmail($user))->render();

        $this->assertStringContainsString('Confirmar compte', $html);
        $this->assertStringContainsString('/api/email/verify/' . $user->id . '/', $html);
        $this->assertStringContainsString('Si el botó no funciona', $html);
    }

    public function test_authenticated_user_can_resend_verification_mail(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create();
        $token = $user->createToken('website')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('email_verified', false);

        Mail::assertSent(VerifyAccountEmail::class, function (VerifyAccountEmail $mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }
}
