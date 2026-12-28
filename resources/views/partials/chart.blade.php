@php
  $max = max(1, ...array_column($bars, 'amount'), ...array_column($bars, 'fee'));
  $rp = fn ($v) => \App\Support\Money::rp($v);
@endphp
<figure class="mt-4 rounded-2xl border border-violet-100 bg-white p-4">
  <figcaption class="flex flex-wrap items-center justify-between gap-2 text-sm">
    <span class="font-semibold">{{ request('from') || request('to') ? 'Sesuai tanggal filter' : '14 hari terakhir' }}</span>
    <span class="flex gap-4 text-xs text-gray-500">
      <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-emerald-500"></i>Penjualan</span>
      <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-red-500"></i>Fee</span>
      <span>Tertinggi {{ $rp($max > 1 ? $max : 0) }}</span>
    </span>
  </figcaption>
  <div class="mt-4 flex items-end gap-1">
    @foreach ($bars as $bar)
      <div class="min-w-0 flex-1" title="{{ $bar['label'] }} · Penjualan {{ $rp($bar['amount']) }} · Fee {{ $rp($bar['fee']) }}">
        <div class="flex h-32 items-end justify-center gap-px border-b border-gray-200">
          <span class="w-1/3 rounded-t bg-emerald-500" style="height: {{ round($bar['amount'] / $max * 100, 1) }}%"></span>
          <span class="w-1/3 rounded-t bg-red-500" style="height: {{ round($bar['fee'] / $max * 100, 1) }}%"></span>
        </div>
        {{-- Label diselang-seling bila batangnya banyak. --}}
        <p class="mt-1 whitespace-nowrap text-center text-xs text-gray-500 {{ $loop->index % 3 ? 'max-sm:invisible' : '' }}">{{ count($bars) <= 16 || $loop->index % 3 === 0 ? $bar['label'] : "\u{00A0}" }}</p>
      </div>
    @endforeach
  </div>
</figure>
