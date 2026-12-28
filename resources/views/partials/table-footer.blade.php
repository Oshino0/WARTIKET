<div class="mt-4 flex flex-wrap items-center justify-between gap-4">
  <form method="GET" class="flex items-center gap-2 text-sm text-gray-500">
    @foreach (request()->except(['per_page', 'page']) as $key => $value)
      @if (is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <label for="per_page">Baris per halaman</label>
    <select id="per_page" name="per_page" class="input !w-24" onchange="this.form.submit()">
      @foreach (\App\Support\PerPage::OPTIONS as $option)
        <option value="{{ $option }}" @selected($paginator->perPage() === $option)>{{ $option }}</option>
      @endforeach
    </select>
    <noscript><button class="btn btn-ghost">Terapkan</button></noscript>
  </form>
  <div class="min-w-0">{{ $paginator->links() }}</div>
</div>
