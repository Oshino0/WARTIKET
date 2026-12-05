<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="min-h-screen bg-gray-50 font-sans text-brand-ink antialiased">
  @php
    $u = auth()->user();
    // [route, label, url pattern, manager-only?]  Routes arrive stage by stage; hidden until they exist.
    $groups = [
      'Manajemen Event' => [
        ['eo.dashboard', 'Dashboard', 'eo/dashboard', true],
        ['eo.categories.index', 'Kategori', 'eo/categories*', true],
        ['eo.products.index', 'Produk', 'eo/products*', true],
        ['eo.orders.index', 'Pesanan', 'eo/orders*', true],
        ['eo.payments.index', 'Pembayaran', 'eo/payments*', true],
      ],
      'Operasional Hari-H' => [
        ['eo.dashboard', 'Beranda Lapangan', 'eo/dashboard', false],
        ['eo.ots.index', 'Penjualan OTS', 'eo/ots*', false],
        ['eo.scan.index', 'Scan Barcode', 'eo/scan*', false],
        ['eo.upgrade.index', 'Upgrade Tiket', 'eo/upgrade*', false],
        ['eo.staff.index', 'Staf Lapangan', 'eo/staff*', true],
      ],
      'Akun' => [
        ['eo.account.edit', 'Akun saya', 'eo/account', false],
      ],
    ];
  @endphp
  <div class="md:flex">
    <aside class="border-b border-violet-100 bg-white md:min-h-screen md:w-60 md:shrink-0 md:border-b-0 md:border-r">
      <div class="px-4 py-4">
        <a href="{{ route('eo.dashboard') }}" class="text-xl font-extrabold tracking-tight text-brand">JualTiket <span class="text-sm font-semibold text-gray-400">EO</span></a>
        <p class="mt-1 truncate text-xs text-gray-500">{{ $u->ownerEoId() === $u->id ? $u->organization_name : \App\Models\User::find($u->eo_id)?->organization_name }}</p>
      </div>
      <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:block md:space-y-1 md:overflow-visible" aria-label="EO">
        @foreach ($groups as $title => $links)
          <p class="hidden px-3 pt-3 text-xs font-semibold uppercase text-gray-400 md:block">{{ $title }}</p>
          @foreach ($links as [$route, $label, $pattern, $managerOnly])
            @continue(($managerOnly && ! $u->isEo()) || ! \Illuminate\Support\Facades\Route::has($route))
            <a href="{{ route($route) }}" class="block whitespace-nowrap rounded-xl px-3 py-2 text-sm font-medium {{ request()->is($pattern) ? 'bg-brand-surface text-brand' : 'text-gray-600 hover:bg-gray-50' }}">{{ $label }}</a>
          @endforeach
        @endforeach
      </nav>
      <div class="hidden space-y-2 border-t border-violet-100 p-4 text-sm md:block">
        <a href="{{ route('home') }}" class="block text-gray-600 hover:text-brand" target="_blank" rel="noopener">Lihat situs</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="text-gray-600 hover:text-brand">Keluar</button></form>
      </div>
    </aside>
    <main id="main" class="min-w-0 flex-1 p-4 md:p-8">
      @include('layouts.messages')
      @yield('content')
    </main>
  </div>
</body>
</html>
