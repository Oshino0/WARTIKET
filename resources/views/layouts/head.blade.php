<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@hasSection('title')@yield('title') – JualTiket @else JualTiket @endif</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="/favicon-32.png" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="icon" type="image/png" href="/icon-192.png" sizes="192x192">
<link rel="icon" type="image/png" href="/icon-512.png" sizes="512x512">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css'])
<style>
  body {
    background-color: #faf9ff;
    background-image:
      radial-gradient(ellipse 80% 50% at 50% -20%, rgba(167, 139, 250, 0.18), transparent),
      radial-gradient(ellipse 60% 40% at 100% 0%, rgba(109, 40, 217, 0.06), transparent),
      radial-gradient(ellipse 50% 30% at 0% 100%, rgba(167, 139, 250, 0.08), transparent);
    background-attachment: fixed;
  }

  .perf {
    position: relative;
    margin: 0 16px;
    border-top: 2px dashed #DDD6FE;
  }
  .perf::before,
  .perf::after {
    content: "";
    position: absolute;
    top: -13px;
    width: 24px;
    height: 24px;
    border-radius: 9999px;
    background: #faf9ff;
    border: 1px solid #EDE9FE;
  }
  .perf::before {
    left: -28px;
  }
  .perf::after {
    right: -28px;
  }

  .cover-zoom img {
    transition: transform 0.45s ease;
  }
  .group:hover .cover-zoom img {
    transform: scale(1.04);
  }

  @media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
      scroll-behavior: auto !important;
    }
    .group:hover .cover-zoom img {
      transform: none;
    }
  }
</style>
{{-- Glass theme: plain static files, no build step. filemtime busts the cache after edits. --}}
<link rel="stylesheet" href="{{ asset('css/glass.css') }}?v={{ filemtime(public_path('css/glass.css')) }}">
<script src="{{ asset('js/glass.js') }}?v={{ filemtime(public_path('js/glass.js')) }}" defer></script>
