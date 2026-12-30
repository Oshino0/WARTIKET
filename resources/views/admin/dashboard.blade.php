@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
  @php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
  <h1 class="text-2xl font-bold">Dashboard</h1>
  @if ($review)
    <a href="{{ route('admin.orders.index', ['review' => 1]) }}" class="mt-4 block rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">{{ $review }} pembayaran perlu ditinjau</a>
  @endif
  @include('partials.revenue', ['admin' => true])

  <div data-live="fees">
  <h2 class="mt-10 text-lg font-bold">Fee OTS belum dibayar: {{ $rp(array_sum($unpaid)) }}</h2>
  <p class="mt-1 text-sm text-gray-500">Seluruh waktu, termasuk upgrade. Tandai lunas setelah uang dari EO diterima.</p>
  <ul class="mt-4 max-w-3xl divide-y divide-violet-100 rounded-2xl border border-violet-100 bg-white">
    @forelse ($unpaid as $id => $fee)
      <li class="flex flex-wrap items-center justify-between gap-4 p-4">
        <span>{{ $eos[$id]->organization_name ?: $eos[$id]->name }} <strong class="ml-2">{{ $rp($fee) }}</strong></span>
        <form method="POST" action="{{ route('admin.eo-accounts.fees.store', $id) }}" class="flex flex-wrap gap-2" onsubmit="return confirm('Tandai lunas {{ $rp($fee) }}?')">
          @csrf
          <input type="hidden" name="amount" value="{{ $fee }}">
          <input name="note" class="input max-w-[14rem]" maxlength="255" placeholder="Catatan (opsional)" aria-label="Catatan">
          <button class="btn btn-primary">Tandai lunas</button>
        </form>
      </li>
    @empty
      <li class="p-4 text-sm text-gray-500">Tidak ada tagihan.</li>
    @endforelse
  </ul>

  @if ($settlements->isNotEmpty())
    <h2 class="mt-10 text-lg font-bold">Riwayat pelunasan</h2>
    <ul class="mt-4 max-w-3xl divide-y divide-violet-100 rounded-2xl border border-violet-100 bg-white text-sm">
      @foreach ($settlements as $s)
        <li class="flex justify-between gap-4 p-4"><span>{{ $s->created_at->translatedFormat('d M Y, H:i') }} · {{ $s->eo->organization_name ?: $s->eo->name }} {{ $s->note }}</span><strong>{{ $rp($s->amount) }}</strong></li>
      @endforeach
    </ul>
  @endif
  </div>
@endsection
