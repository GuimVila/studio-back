<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\VerifyAccountEmail;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\RedirectResponse;

class EmailVerificationController extends Controller
{
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        if (! $request->hasValidSignature()) {
            return redirect()->away($frontendUrl . '/verify-email?status=invalid');
        }

        $user = User::find($id);

        if (! $user || ! hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return redirect()->away($frontendUrl . '/verify-email?status=invalid');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->away($frontendUrl . '/verify-email?status=verified');
    }

    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => true,
                'email_verified' => true,
                'message' => 'El correu ja està verificat.',
            ]);
        }

        Mail::to($user->email)->send(new VerifyAccountEmail($user));

        return response()->json([
            'success' => true,
            'email_verified' => false,
            'message' => 'Hem reenviat el correu de verificació.',
        ]);
    }
}
