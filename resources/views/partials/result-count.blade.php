<p class="mt-4 text-sm text-gray-500">
  Menampilkan <strong class="text-brand">{{ number_format($paginator->total(), 0, ',', '.') }}</strong> hasil
  @if (request()->except(['page', 'per_page', 'tab']))
    · <a href="{{ url()->current() }}" class="font-semibold text-brand-ink hover:text-brand">Hapus filter</a>
  @endif
</p>
