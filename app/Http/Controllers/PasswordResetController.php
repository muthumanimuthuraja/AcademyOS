<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController
{
    private const LINK_STATUS = 'If an account exists for that address, a reset link will be sent.';

    public function requestForm()
    {
        return view('auth.password-reset');
    }

    public function sendLink(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:254']]);
        try {
            Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        return back()->with('status', self::LINK_STATUS);
    }

    public function resetForm(Request $request, string $token)
    {
        $email = $request->query('email');

        return response()
            ->view('auth.password-reset', ['token' => $token, 'email' => is_string($email) ? $email : ''])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => [
                'bail', 'required', 'string', 'confirmed', PasswordRule::min(12),
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password may not exceed 72 bytes.');
                    }
                },
            ],
        ]);

        $status = DB::transaction(function () use ($credentials) {
            // Serialize use of the database-backed token on engines with row locks.
            DB::table('password_reset_tokens')->where('email', $credentials['email'])->lockForUpdate()->first();

            return Password::reset($credentials, function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                DB::afterCommit(fn () => event(new PasswordReset($user)));
            });
        }, attempts: 3);

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
        }

        return redirect()->route('login')->with('status', 'Password updated. Sign in with your new password.');
    }
}
