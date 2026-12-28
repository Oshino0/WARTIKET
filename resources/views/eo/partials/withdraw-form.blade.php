  <div class="mt-6 rounded-2xl border border-violet-100 bg-white p-4">
    @if (floor($available) >= 1)
      <details @if ($errors->has('amount')) open @endif>
        <summary class="btn btn-primary inline-flex cursor-pointer">Ajukan withdraw · maksimal {{ $rp($available) }}</summary>
        <p class="mt-4 text-sm text-gray-500">Nominal dapat diatur sampai saldo tersedia. Permintaan menunggu persetujuan admin.</p>
        <form action="{{ route('eo.withdrawals.store') }}" method="POST" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
          @csrf
          <label class="sm:col-span-2">
            <span class="mb-1 block text-sm font-medium">Nominal withdraw (Rp)</span>
            <input class="input" type="number" name="amount" value="{{ old('amount') }}" min="1" max="{{ (int) floor($available) }}" step="1" inputmode="numeric" placeholder="Masukkan nominal withdraw" required>
            @error('amount')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
          </label>
          <input class="input sm:col-span-2" name="beneficiary_name" value="{{ auth()->user()->organization_name ?: auth()->user()->name }}" maxlength="255" placeholder="Nama pemilik rekening" required>
          <input class="input" name="beneficiary_account" inputmode="numeric" pattern="[0-9]{4,32}" maxlength="32" placeholder="Nomor rekening / e-wallet" required>
          <input class="input" name="beneficiary_bank" pattern="[A-Za-z0-9_]{2,30}" maxlength="30" placeholder="Kode bank, mis. bca" required>
          <button class="btn btn-primary sm:col-span-2" type="submit">Ajukan withdraw</button>
        </form>
      </details>
    @else
      <p class="text-sm text-gray-500">Belum ada saldo tersedia untuk withdraw.</p>
    @endif
  </div>
