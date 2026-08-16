<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;

class VerifyAccountEmail extends Mailable
{
    public string $verificationUrl;

    public function __construct(public User $user)
    {
        $this->verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $this->user->getKey(),
                'hash' => sha1($this->user->getEmailForVerification()),
            ]
        );
    }

    public function build()
    {
        return $this
            ->subject('Confirma el teu compte')
            ->view('auth-verify-email')
            ->with([
                'verificationUrl' => $this->verificationUrl,
                'name' => $this->user->name,
            ]);
    }
}
