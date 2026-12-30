@extends('layouts.eo')
@section('title', 'Pembayaran')
@section('content')
  @php $rp = fn ($v) => \App\Support\Money::rp($v); $money = fn ($v) => \App\Support\Money::signed($v); @endphp
  <div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl font-bold">Pembayaran</h1>
    <a href="{{ route('eo.payments.export', request()->except(['page', 'per_page'])) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>

  @if ($tab === 'statement')
  <div data-live="summary">
    <dl class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
      @foreach ([
        ['Gross', $rp($summary['amount']), [$summary['count'].' pembayaran, sesuai filter', $summary['skipped'] ? ' · '.$summary['skipped'].' tidak dihitung' : '']],
        ['Fee (online + Midtrans + OTS)', $money(-($summary['platform'] + $summary['midtrans'])), ['Online ', $money(-$summary['platform_online']), ' · Midtrans ', $money(-$summary['midtrans']), ' · OTS ', $money(-$summary['platform_ots'])]],
        ['Bersih', $money($summary['net']), ['Gross − fee']],
      ] as [$label, $value, $hint])
        <div class="rounded-2xl border border-violet-100 bg-white p-4"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd><p class="text-xs text-gray-500">@foreach ($hint as $part){{ $part }}@endforeach</p></div>
      @endforeach
    </dl>
  </div>
  @endif
  @include('eo.partials.withdraw-form')

  <nav class="mt-6 flex gap-6 border-b border-violet-100" aria-label="Pembayaran">
    <a href="{{ route('eo.payments.index') }}" class="tab {{ $tab === 'statement' ? 'tab-active' : '' }}" @if ($tab === 'statement') aria-current="page" @endif>Mutasi</a>
    <a href="{{ route('eo.payments.index', ['tab' => 'withdrawals']) }}" class="tab {{ $tab === 'withdrawals' ? 'tab-active' : '' }}" @if ($tab === 'withdrawals') aria-current="page" @endif>Daftar withdraw</a>
  </nav>

  @if ($tab === 'statement')
  <form method="GET" class="mt-4 flex flex-wrap items-end gap-2" role="search">
    <input name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Order ID, nama, email, telepon" aria-label="Cari pembayaran" class="input max-w-xs">
    <select name="product_id" class="input max-w-[13rem]" aria-label="Event">
      <option value="">Semua event</option>
      @foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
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
    <input type="hidden" name="per_page" value="{{ request('per_page', \App\Support\PerPage::DEFAULT) }}">
    <button class="btn btn-primary">Terapkan</button>
  </form>
    @include('eo.payments._table')
  @else
    <div data-live="withdrawals">
    @include('partials.result-count', ['paginator' => $withdrawals])
    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar withdraw">
      <table class="data-table">
        <thead><tr><th class="th">Tanggal &amp; waktu</th><th class="th text-right">Jumlah</th><th class="th">Status</th><th class="th">Catatan admin</th></tr></thead>
        <tbody class="divide-y divide-violet-100">
          @forelse ($withdrawals as $withdrawal)
            <tr>
              <td class="td">{{ $withdrawal->created_at->translatedFormat('d M Y, H:i') }}</td>
              <td class="td text-right">{{ $rp($withdrawal->amount) }}</td>
              <td class="td">{{ $withdrawal->label() }}</td>
              <td class="td text-gray-500">{{ $withdrawal->admin_note ?? '–' }}</td>
            </tr>
          @empty
            <tr><td class="td text-center text-gray-500" colspan="4">Belum ada permintaan withdraw.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.table-footer', ['paginator' => $withdrawals])
    </div>
  @endif
@endsection
