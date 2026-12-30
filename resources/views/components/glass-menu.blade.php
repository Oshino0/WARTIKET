@props(['label', 'name', 'options', 'selected' => '', 'custom' => null])
@php $current = $custom ?? $options[$selected] ?? reset($options); @endphp
{{-- Dropdown kaca: <details> + radio, jadi tetap jalan tanpa JavaScript. --}}
<div class="min-w-0">
  <span id="menu-{{ $name }}" class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</span>
  <details class="glass-menu" data-glass-menu>
    <summary class="input" aria-describedby="menu-{{ $name }}">
      <span class="truncate" data-current>{{ $current }}</span>
      <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="glass-menu-panel">
      <div role="radiogroup" aria-labelledby="menu-{{ $name }}">
        @foreach ($options as $value => $text)
          <label class="glass-menu-option">
            <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($custom === null && (string) $selected === (string) $value)>
            <span>{{ $text }}</span>
          </label>
        @endforeach
      </div>
      @if ($slot->isNotEmpty())<div class="glass-menu-custom">{{ $slot }}</div>@endif
    </div>
  </details>
</div>
