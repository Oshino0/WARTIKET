<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="eo min-h-screen bg-gray-50 font-sans text-brand-ink antialiased">
  <a href="#main" class="sr-only rounded bg-white px-4 py-2 focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50">Lewati ke konten</a>
  @php
    $links = [
      ['admin.dashboard', 'Dashboard', 'admin/dashboard'],
      ['admin.categories.index', 'Kategori', 'admin/categories*'],
      ['admin.products.index', 'Produk', 'admin/products*'],
      ['admin.banners.index', 'Banner', 'admin/banners*'],
      ['admin.orders.index', 'Pesanan', 'admin/orders*'],
      ['admin.payments.index', 'Pembayaran', 'admin/payments*'],
      ['admin.withdrawals.index', 'Withdraw EO', 'admin/withdrawals*'],
      ['admin.fees.edit', 'Fee Platform', 'admin/fees*'],
      ['admin.scan.index', 'Scan Barcode', 'admin/scan*'],
      ['admin.accounts.index', 'Akun Admin', 'admin/accounts*'],
      ['admin.eo-accounts.index', 'Akun EO', 'admin/eo-accounts*'],
      ['admin.email.edit', 'Email', 'admin/email*'],
      ['admin.account.edit', 'Akun saya', 'admin/account'],
    ];
  @endphp

  <div class="md:flex">
    <aside class="border-b border-violet-100 bg-white md:sticky md:top-0 md:h-screen md:self-start md:overflow-y-auto md:w-60 md:shrink-0 md:border-b-0 md:border-r">
      <div class="flex items-center justify-between px-4 py-4">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-brand">
          <img src="{{ asset('images/logo.png') }}" alt="JualTiket" class="h-8 w-8 object-contain" width="32" height="32">
          <span>JualTiket <span class="text-sm font-semibold text-gray-400">admin</span></span>
        </a>
        <button type="button" class="btn btn-ghost md:!hidden" aria-expanded="false" aria-controls="admin-menu" data-menu-toggle>Menu</button>
      </div>
      <div id="admin-menu" class="hidden md:block">
      <div class="flex justify-end px-4 pb-2 md:hidden"><button type="button" class="btn btn-ghost" data-menu-close>Tutup ✕</button></div>
      <nav class="space-y-1 px-4 pb-4" aria-label="Admin">
        @foreach ($links as [$route, $label, $pattern])
          <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
             class="block rounded-xl px-4 py-3 md:py-2 text-sm font-medium {{ request()->is($pattern) ? 'bg-brand-surface text-brand' : 'text-gray-600 hover:bg-gray-50' }}">{{ $label }}</a>
        @endforeach
      </nav>
      <div class="space-y-2 border-t border-violet-100 p-4 text-sm">
        <a href="{{ route('home') }}" class="block text-gray-600 hover:text-brand" target="_blank" rel="noopener">Lihat situs</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="text-gray-600 hover:text-brand">Keluar</button></form>
      </div>
      </div>
    </aside>

    <main id="main" class="min-w-0 flex-1 p-4 md:p-8">
      <p data-live-status class="mb-2 text-right text-xs text-gray-500" aria-hidden="true"></p>
      @include('layouts.messages')
      @yield('content')
    </main>
  </div>
  <script src="{{ asset('js/eo-mobile.js') }}?v={{ filemtime(public_path('js/eo-mobile.js')) }}" defer></script>
  <script src="{{ asset('js/live.js') }}?v={{ filemtime(public_path('js/live.js')) }}" defer></script>
</body>
</html>
