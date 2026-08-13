<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="SmartFutureFarmers — weather and farming guidance for small-scale farmers">
  <meta name="theme-color" content="#166534">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'SmartFutureFarmers — Weather for Your Farm')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
  <header class="site-header">
    <div class="site-header__inner">
      <span class="site-header__logo" aria-hidden="true">🌱</span>
      <div>
        <div class="site-header__name">SmartFutureFarmers</div>
        <div class="site-header__tagline">Growing smarter, together</div>
      </div>
    </div>
  </header>

  <main class="container">
    @yield('content')
  </main>

  <footer class="site-footer">
    <p>🌾 SmartFutureFarmers &mdash; supporting small-scale farmers with practical, easy-to-read weather guidance.</p>
  </footer>

  <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
