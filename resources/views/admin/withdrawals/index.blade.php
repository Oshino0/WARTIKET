@extends('layouts.admin')
@section('title', 'Withdraw EO')
@section('content')
  <div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl font-bold">Permintaan withdraw EO</h1>
    <a href="{{ route('admin.payments.export', ['tab' => 'withdrawals']) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>
  <nav class="mt-4 flex gap-6 border-b border-violet-100" aria-label="Pembayaran">
    <a href="{{ route('admin.payments.index') }}" class="tab">Mutasi</a>
    <a href="{{ route('admin.withdrawals.index') }}" class="tab tab-active" aria-current="page">Daftar withdraw</a>
  </nav>
  <p class="mt-1 text-sm text-gray-500">Tinjau rekening tujuan. Transfer dana dilakukan manual setelah permintaan disetujui.</p>

  <div data-live="withdrawals">
  <div class="table-scroll mt-4">
    <table class="w-full min-w-[60rem]">
      <thead class="bg-brand-surface">
        <tr><th class="th">Tanggal</th><th class="th">EO / Pesanan</th><th class="th text-right">Jumlah</th><th class="th">Rekening tujuan</th><th class="th">Status</th><th class="th">Tindakan</th></tr>
      </thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($withdrawals as $withdrawal)
          <tr>
            <td class="td">{{ $withdrawal->created_at->translatedFormat('d M Y, H:i') }}</td>
            <td class="td">
              <span class="font-medium">{{ $withdrawal->eo->organization_name ?: $withdrawal->eo->name }}</span>
              <span class="block text-xs text-gray-500">{{ $withdrawal->payments->count() }} pembayaran:</span>
              @foreach ($withdrawal->payments as $payment)
                <a class="block text-xs text-brand hover:underline" href="{{ route('admin.orders.show', $payment->order_id) }}">{{ $payment->order->order_number }}</a>
              @endforeach
            </td>
            <td class="td text-right font-medium">{{ \App\Support\Money::rp($withdrawal->amount) }}</td>
            <td class="td">
              <span>{{ $withdrawal->beneficiary_name }}</span>
              <span class="block">{{ $withdrawal->beneficiary_bank }} · {{ $withdrawal->beneficiary_account }}</span>
            </td>
            <td class="td">
              <span>{{ $withdrawal->label() }}</span>
              @if ($withdrawal->admin_note)<span class="block text-xs text-gray-500">{{ $withdrawal->admin_note }}</span>@endif
              @if ($withdrawal->getAttribute('reference_no'))<span class="block text-xs text-gray-500">Referensi lama: {{ $withdrawal->getAttribute('reference_no') }}</span>@endif
              @if ($withdrawal->paid_at)<span class="block text-xs text-gray-500">Ditransfer {{ $withdrawal->paid_at->translatedFormat('d M Y, H:i') }}</span>@endif
            </td>
            <td class="td">
              @if ($withdrawal->status === \App\Models\Withdrawal::PENDING)
                <form action="{{ route('admin.withdrawals.approve', $withdrawal) }}" method="POST" class="space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Catatan (opsional)">
                  <button class="btn btn-primary" type="submit">Setujui</button>
                </form>
                <form action="{{ route('admin.withdrawals.reject', $withdrawal) }}" method="POST" class="mt-4 space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Alasan penolakan" required>
                  <button class="btn btn-ghost text-red-700" type="submit">Tolak</button>
                </form>
              @elseif ($withdrawal->status === \App\Models\Withdrawal::APPROVED)
                <form action="{{ route('admin.withdrawals.complete', $withdrawal) }}" method="POST" class="space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Catatan transfer (opsional)">
                  <button class="btn btn-primary" type="submit">Tandai sudah ditransfer</button>
                </form>
                <form action="{{ route('admin.withdrawals.reject', $withdrawal) }}" method="POST" class="mt-4 space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Alasan batal (belum ditransfer)" required>
                  <button class="btn btn-ghost text-red-700" type="submit">Batalkan</button>
                </form>
              @elseif ($withdrawal->status === \App\Models\Withdrawal::LEGACY_PENDING)
                <p class="mb-2 text-xs text-amber-700">Periksa referensi lama terlebih dahulu; jangan transfer ulang jika sudah diproses.</p>
                <form action="{{ route('admin.withdrawals.complete', $withdrawal) }}" method="POST" class="space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Hasil verifikasi transfer lama" required>
                  <button class="btn btn-primary" type="submit">Tandai sudah dibayar</button>
                </form>
                <form action="{{ route('admin.withdrawals.reject', $withdrawal) }}" method="POST" class="mt-4 space-y-2">
                  @csrf
                  <input class="input w-full" name="admin_note" maxlength="1000" placeholder="Alasan pelepasan saldo" required>
                  <button class="btn btn-ghost text-red-700" type="submit">Tandai gagal</button>
                </form>
              @else
                <span class="text-sm text-gray-400">—</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="6">Belum ada permintaan withdraw.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.table-footer', ['paginator' => $withdrawals])
  </div>
@endsection
