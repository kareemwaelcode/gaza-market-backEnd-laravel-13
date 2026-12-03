<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'sha256-3o54scuLFSA2Ohs6oKpM60iCOJjwRLVPKqDg1Ot1xw8='; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title>@yield('title') — سوق غزة</title>
<link rel="stylesheet" href="{{ asset('gazaMarket/css/user-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('gazaMarket/auth.css') }}">
@stack('styles')
</head>
<body data-page="@yield('page')">
@yield('content')

  <script src="{{ asset('gazaMarket/js/vendor/lucide.min.js') }}" defer></script>
  <script src="{{ asset('gazaMarket/js/gm-core.js') }}" defer></script>
  <script src="{{ asset('gazaMarket/auth-api.js') }}" defer></script>
  <script src="{{ asset('gazaMarket/dashboard-auth.js') }}" defer></script>
  @stack('scripts')
</body>
</html>