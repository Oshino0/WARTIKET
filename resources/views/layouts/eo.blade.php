<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="eo min-h-screen bg-gray-50 font-sans text-brand-ink antialiased">
  @php
    $u = auth()->user();
    // [route, label, url pattern, manager-only?]  Routes arrive stage by stage; hidden until they exist.
    $groups = [
      'Manajemen Event' => [
        ['eo.dashboard', 'Dashboard', 'eo/dashboard', false],
        ['eo.categories.index', 'Kategori', 'eo/categories*', true],
        ['eo.products.index', 'Produk', 'eo/products*', true],
        ['eo.orders.index', 'Pesanan', 'eo/orders*', true],
        ['eo.payments.index', 'Pembayaran', 'eo/payments*', true],
      ],
      'Operasional Hari-H' => [
        ['eo.ots.index', 'Penjualan OTS', 'eo/ots*', false],
        ['eo.scan.index', 'Scan Barcode', 'eo/scan*', false],
        ['eo.upgrade.index', 'Upgrade Tiket', 'eo/upgrade*', false],
        ['eo.print-template.edit', 'Tampilan Cetak', 'eo/print-template', true],
        ['eo.staff.index', 'Staf Lapangan', 'eo/staff*', true],
      ],
      'Akun' => [
        ['eo.account.edit', 'Akun saya', 'eo/account', false],
      ],
    ];
  @endphp
  <div class="md:flex">
    <aside class="border-b border-violet-100 bg-white md:sticky md:top-0 md:h-screen md:self-start md:overflow-y-auto md:w-60 md:shrink-0 md:border-b-0 md:border-r">
      <div class="flex items-center justify-between gap-4 px-4 py-4">
        <div class="min-w-0">
        <a href="{{ route('eo.dashboard') }}" class="text-xl font-extrabold tracking-tight text-brand">JualTiket <span class="text-sm font-semibold text-gray-400">EO</span></a>
        <p class="mt-1 truncate text-xs text-gray-500">{{ $u->ownerEoId() === $u->id ? $u->organization_name : \App\Models\User::find($u->eo_id)?->organization_name }}</p>
        </div>
        <button type="button" class="btn btn-ghost md:!hidden" aria-expanded="false" aria-controls="eo-menu" data-menu-toggle>Menu</button>
      </div>
      <div id="eo-menu" class="hidden md:block">
      <div class="flex justify-end px-4 pb-2 md:hidden"><button type="button" class="btn btn-ghost" data-menu-close>Tutup ✕</button></div>
      <nav class="space-y-1 px-4 pb-4" aria-label="EO">
        @foreach ($groups as $title => $links)
          <p class="px-4 pt-4 text-xs font-semibold uppercase text-gray-400">{{ $title }}</p>
          @foreach ($links as [$route, $label, $pattern, $managerOnly])
            @continue(($managerOnly && ! $u->isEo()) || ! \Illuminate\Support\Facades\Route::has($route))
            <a href="{{ route($route) }}" class="block rounded-xl px-4 py-3 text-sm md:py-2 font-medium {{ request()->is($pattern) ? 'bg-brand-surface text-brand' : 'text-gray-600 hover:bg-gray-50' }}">{{ $label }}</a>
          @endforeach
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
