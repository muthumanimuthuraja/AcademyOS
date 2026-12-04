<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change your password · Simplify Connect</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(145deg,#171936,#302153);font:16px/1.5 system-ui,sans-serif;color:#172033}
        main{width:min(100%,480px);padding:32px;background:#fff;border-radius:20px;box-shadow:0 24px 80px #05051455}
        h1{margin:0 0 8px;font-size:1.8rem}p{color:#626b7b}.field{margin:18px 0}label{display:block;margin-bottom:6px;font-weight:700}
        input{width:100%;min-height:50px;padding:12px;border:1px solid #ccd1dc;border-radius:10px;font:inherit}
        input:focus-visible,button:focus-visible{outline:3px solid #8878ef;outline-offset:2px}
        button{width:100%;min-height:50px;margin-top:10px;border:0;border-radius:10px;background:#5039ba;color:white;font:inherit;font-weight:800;cursor:pointer}
        .error{color:#b4233e}
    </style>
</head>
<body><main>
    <div class="eyebrow">Simplify Connect · Account security</div>
    <h1>Choose your password</h1>
    <p>Your temporary password has worked. Set a private password of at least 12 characters before continuing.</p>
    @if($errors->any())<div class="error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    @include('auth.password-visibility')</div>
        <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <button type="submit">Save password and continue</button>
    </form>
</main></body></html>
