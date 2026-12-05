<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordRecoveryController
{
    public function requestReset()
    {
        return view('auth.recovery');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        if (config('mail.default') === 'log') {
            throw ValidationException::withMessages([
                'email' => 'Password-reset email is unavailable. Contact your institution administrator.',
            ]);
        }
        $account = User::where('email', $data['email'])->whereNotNull('email_verified_at')->first();
        if ($account && !str_ends_with(strtolower($account->email), '.invalid')) {
            try {
                $status = Password::sendResetLink(['email' => $account->email]);
            } catch (TransportExceptionInterface $error) {
                report($error);
                throw ValidationException::withMessages([
                    'email' => 'Reset email could not be delivered right now. Try again later or contact your institution administrator.',
                ]);
            }
            if ($status === Password::RESET_THROTTLED) {
                throw ValidationException::withMessages(['email' => 'A reset link was requested recently. Wait a minute before trying again.']);
            }
            if ($status !== Password::RESET_LINK_SENT) {
                throw ValidationException::withMessages(['email' => 'Reset email could not be prepared right now. Try again later.']);
            }
        }

        return back()->with('status', 'If the account has an eligible verified email, a reset link will be sent.');
    }

    public function edit(Request $request, string $token)
    {
        return response()->view('auth.recovery', ['token' => $token, 'email' => $request->query('email')])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255', 'token' => 'required|string|max:255',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        Password::broker()->reset($data, static function (User $user, string $password) {
            $user->forceFill([
                'password' => $password, 'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        }) === Password::PASSWORD_RESET
            || throw ValidationException::withMessages(['email' => 'The reset link is invalid or expired. Request a new one.']);

        return redirect()->route('login')->with('status', 'Password reset. Sign in with your new password.');
    }
}
