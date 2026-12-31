<link rel="icon" type="image/webp" href="{{ route('brand.asset', ['file' => 'square'], false) }}">
<link rel="apple-touch-icon" href="{{ route('brand.asset', ['file' => 'touch'], false) }}">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#0b142b">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="vapid-public-key" content="{{ config('pwa.vapid_public_key') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Simplify">
<meta http-equiv="X-UA-Compatible" content="IE=edge"><meta name="msapplication-TileColor" content="#0b142b"><meta name="msapplication-TileImage" content="/icons/icon-192.png"><meta name="application-name" content="Simplify Connect"><script defer src="/pwa.js?v=3"></script>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('academyos-theme')==='light'?'light':'dark'}catch(e){document.documentElement.dataset.theme='dark'}</script>
<link rel="stylesheet" href="{{ route('brand.asset', ['file' => 'stylesheet'], false) }}?v=106-{{ @filemtime(resource_path('brand/simplify-connect.css')) }}">
<script defer src="{{ route('brand.asset', ['file' => 'session-script'], false) }}?v=106-{{ @filemtime(resource_path('brand/session-refresh.js')) }}"></script>
