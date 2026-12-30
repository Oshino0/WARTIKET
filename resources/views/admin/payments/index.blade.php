@extends('layouts.admin')
@section('title', 'Pembayaran')
@section('content')
  @php $rp = fn ($v) => \App\Support\Money::rp($v); $money = fn ($v) => \App\Support\Money::signed($v); @endphp
  <div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl font-bold">Pembayaran</h1>
    <a href="{{ route('admin.payments.export', request()->except(['page', 'per_page'])) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>

  <div data-live="summary">
    <dl class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
      @foreach ([
        ['Gross', $rp($summary['amount']), [$summary['count'].' pembayaran, sesuai filter', $summary['skipped'] ? ' · '.$summary['skipped'].' tidak dihitung' : '']],
        ['Fee (online + Midtrans + OTS)', $money($summary['platform'] - $summary['admin_midtrans']), ['Online ', $money($summary['platform_online']), ' · Midtrans ', $money(-$summary['admin_midtrans']), ' · OTS ', $money($summary['platform_ots'])]],
        ['Bersih', $money($summary['net']), ['Fee + tiket event platform ', $rp($summary['net'] - $summary['platform'] + $summary['admin_midtrans'])]],
      ] as [$label, $value, $hint])
        <div class="rounded-2xl border border-violet-100 bg-white p-4"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd><p class="text-xs text-gray-500">@foreach ($hint as $part){{ $part }}@endforeach</p></div>
      @endforeach
    </dl>
  </div>

  <nav class="mt-4 flex gap-6 border-b border-violet-100" aria-label="Pembayaran">
    <a href="{{ route('admin.payments.index') }}" class="tab tab-active" aria-current="page">Mutasi</a>
    <a href="{{ route('admin.withdrawals.index') }}" class="tab">Daftar withdraw</a>
  </nav>

  <form method="GET" class="mt-4 flex flex-wrap items-end gap-2" role="search">
    <input name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Order ID, nama, email, telepon" aria-label="Cari pembayaran" class="input max-w-xs">
    <select name="eo" class="input max-w-[13rem]" aria-label="EO">
      <option value="">Semua EO</option>
      <option value="platform" @selected(request('eo') === 'platform')>Event platform</option>
      @foreach ($eos as $eo)<option value="{{ $eo->id }}" @selected(request('eo') === (string) $eo->id)>{{ $eo->organization_name ?: $eo->name }}</option>@endforeach
    </select>
    <select name="source" class="input max-w-[11rem]" aria-label="Sumber">
      <option value="">Semua sumber</option>
      @foreach (\App\Services\Statement::SOURCES as $value => $label)<option value="{{ $value }}" @selected(request('source') === $value)>{{ $label }}</option>@endforeach
    </select>
    <select name="channel" class="input max-w-[11rem]" aria-label="Channel">
      <option value="">Semua channel</option>
      @foreach (\App\Services\Statement::CHANNELS as $value => $label)<option value="{{ $value }}" @selected(request('channel') === $value)>{{ $label }}</option>@endforeach
    </select>
    <label class="text-xs text-gray-500">Dari tanggal bayar<input type="date" name="from" value="{{ request('from') }}" class="input"></label>
    <label class="text-xs text-gray-500">Sampai<input type="date" name="to" value="{{ request('to') }}" class="input"></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="review" value="1" @checked(request()->boolean('review'))> Perlu ditinjau</label>
    <input type="hidden" name="per_page" value="{{ request('per_page', \App\Support\PerPage::DEFAULT) }}">
    <button class="btn btn-primary">Terapkan</button>
  </form>
  @include('admin.payments._table')
@endsection
