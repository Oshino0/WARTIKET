@props(['item', 'ratio' => 'aspect-[16/10]'])
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-gradient-to-br from-brand-surface to-violet-100 ' . $ratio]) }}>
  @if ($item->image_url)
    <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="h-full w-full object-cover" loading="lazy">
  @else
    <div class="flex h-full w-full items-center justify-center" aria-hidden="true">
      <span class="text-5xl font-extrabold text-brand/40">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</span>
    </div>
  @endif
  <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/10 via-transparent to-transparent opacity-60"></div>
</div>
