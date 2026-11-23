<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>AcademyOS password reset</title>
    <style>
        body { font: 16px system-ui; max-width: 440px; margin: 10vh auto; padding: 20px; }
        label { display: block; margin: 1rem 0; }
        input { box-sizing: border-box; display: block; width: 100%; padding: 10px; margin-top: 0.5rem; }
    </style>
</head>
<body>
    <h1>{{ isset($token) ? 'Choose a new password' : 'Reset your password' }}</h1>
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    @foreach ($errors->all() as $error)
        <p role="alert">{{ $error }}</p>
    @endforeach
    <form method="POST" action="{{ route(isset($token) ? 'password.update' : 'password.email') }}">
        @csrf
        @isset($token)
            <input type="hidden" name="token" value="{{ $token }}">
        @endisset
        <label>Email
            <input type="email" name="email" value="{{ old('email', $email ?? '') }}" autocomplete="username" required>
        </label>
        @isset($token)
            <label>New password
                <input type="password" name="password" autocomplete="new-password" minlength="12" required>
            </label>
            <label>Confirm new password
                <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            </label>
        @endisset
        <button type="submit">{{ isset($token) ? 'Update password' : 'Send reset link' }}</button>
    </form>
    <p><a href="{{ route('login') }}">Back to sign in</a></p>
</body>
</html>
