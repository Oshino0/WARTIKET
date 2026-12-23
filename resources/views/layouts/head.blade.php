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
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: {
          sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
        },
        colors: {
          brand: {
            DEFAULT: '#6D28D9',
            accent: '#A78BFA',
            surface: '#F5F3FF',
            ink: '#1F2937',
            soft: '#EDE9FE',
          },
        },
        boxShadow: {
          card: '0 1px 2px rgba(109,40,217,0.04), 0 8px 24px rgba(109,40,217,0.06)',
          'card-hover': '0 4px 12px rgba(109,40,217,0.08), 0 16px 40px rgba(109,40,217,0.1)',
          soft: '0 2px 12px rgba(15,23,42,0.04)',
        },
      },
    },
  };
</script>
<style type="text/tailwindcss">
  @layer components {
    .btn {
      @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:cursor-not-allowed disabled:opacity-50;
    }
    .btn-primary {
      @apply bg-brand text-white shadow-sm hover:bg-violet-800 hover:shadow;
    }
    .btn-ghost {
      @apply border border-violet-200 bg-white text-brand hover:bg-brand-surface;
    }
    .btn-danger {
      @apply border border-red-200 bg-white text-red-700 hover:bg-red-50;
    }
    .input {
      @apply w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-brand-ink outline-none shadow-sm focus:border-brand focus:ring-2 focus:ring-brand/25;
    }
    .th {
      @apply px-4 py-3 text-left text-xs font-semibold text-gray-500;
    }
    .td {
      @apply px-4 py-3 text-sm;
    }
    .section-title {
      @apply text-xl font-extrabold tracking-tight text-brand-ink sm:text-2xl;
    }
  }
</style>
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
    top: -11px;
    width: 20px;
    height: 20px;
    border-radius: 9999px;
    background: #faf9ff;
    border: 1px solid #EDE9FE;
  }
  .perf::before {
    left: -27px;
  }
  .perf::after {
    right: -27px;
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
