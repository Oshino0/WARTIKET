<form method="GET" class="mt-4 flex flex-wrap items-center gap-2" role="search">
  <input name="q" value="{{ request('q') }}" placeholder="Cari Order ID" aria-label="Cari Order ID" class="input max-w-xs">
  <select name="source" class="input max-w-[12rem]" aria-label="Sumber">
    <option value="">Semua sumber</option>
    @foreach (['online' => 'Online', 'ots' => 'OTS', 'upgrade' => 'Upgrade'] as $value => $label)
      <option value="{{ $value }}" @selected(request('source') === $value)>{{ $label }}</option>
    @endforeach
  </select>
  <input type="date" name="from" value="{{ request('from') }}" class="input max-w-[11rem]" aria-label="Dari tanggal">
  <input type="date" name="to" value="{{ request('to') }}" class="input max-w-[11rem]" aria-label="Sampai tanggal">
  <input type="hidden" name="per_page" value="{{ request('per_page', \App\Support\PerPage::DEFAULT) }}">
  <button class="btn btn-ghost">Terapkan</button>
</form>
