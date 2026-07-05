<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\NextSmsService;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    protected NextSmsService $sms;

    public function __construct(NextSmsService $sms)
    {
        $this->sms = $sms;
    }

    /**
     * Send a reset link to the given user via email + SMS.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $broker = $this->broker();
        $user = $broker->getUser(['email' => $request->email]);

        if ($user) {
            $token = $broker->createToken($user);
            $resetUrl = url(route('password.reset', ['token' => $token, 'email' => $user->email], false));

            $user->sendPasswordResetNotification($token);

            if ($user->phone) {
                try {
                    $this->sms->sendPasswordReset($user->phone, $resetUrl);
                } catch (\Throwable $e) {
                    \Log::warning('Password reset SMS failed: ' . $e->getMessage());
                }
            }

            return back()->with('status', __('We have emailed your password reset link!'));
        }

        return back()->withErrors(['email' => __('We can\'t find a user with that email address.')]);
    }
}
