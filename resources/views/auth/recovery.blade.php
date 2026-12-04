<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Password recovery · Simplify Connect</title>
@include('layouts.portal-styles')
@include('layouts.brand-head')
<style>
body{margin:0;background:#f4f1fa;color:#211b39;font:16px/1.55 system-ui,sans-serif}
.recovery{max-width:450px;margin:8vh auto;padding:2rem;background:white;border-radius:1.25rem;border:1px solid #ddd6ef}
.recovery label{display:block;margin-top:1rem;font-weight:650}
.recovery input{display:block;width:100%;padding:.75rem;border:1px solid #aba2c0;border-radius:.55rem;font:inherit}
.recovery button{margin-top:1rem;background:#46318c;color:white;border:0;border-radius:.55rem;padding:.8rem 1rem;font:inherit;cursor:pointer}
.recovery button:hover,.recovery button:focus-visible{background:#2e1c64}
@media(max-width:540px){.recovery{margin:1rem}}
</style></head>
<body><main class="recovery">
<h1>{{ isset($token) ? 'Choose a new password' : 'Reset your password' }}</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@foreach ($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
<form method="post" action="{{ isset($token) ? route('password.reset.submit') : route('password.email') }}">
    @csrf
    @isset($token)<input type="hidden" name="token" value="{{ $token }}">@endisset
    <label for="email">Verified account email</label>
    <input id="email" name="email" value="{{ old('email', $email ?? '') }}" type="email" autocomplete="email" required>
    @isset($token)
        <label for="password">New password</label><input id="password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    @include('auth.password-visibility')
        <label for="confirmation">Confirm password</label><input id="confirmation" type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required>
    @endisset
    <button>{{ isset($token) ? 'Save new password' : 'Send reset link' }}</button>
</form>
<p>Students without a verified email can request a password reset from their institution administrator.
@if (config('academy.recovery_contact')) <a href="mailto:{{ config('academy.recovery_contact') }}">Contact recovery support</a>. @endif</p>
<p><a href="{{ route('login') }}">Back to sign in</a></p>
</main></body></html>
