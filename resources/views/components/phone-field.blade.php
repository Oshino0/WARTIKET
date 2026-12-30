@props(['label', 'name', 'value' => null, 'hint' => 'Pilih kode negara, lalu isi nomor tanpa angka 0 di depan.'])
@php
  [$code, $number] = \App\Support\Phone::split(old($name, $value));
  $code = (string) old($name.'_code', $code);
  $codes = \App\Support\Phone::CODES;
  $code = isset($codes[$code]) ? $code : \App\Support\Phone::DEFAULT_CODE;
  $flag = fn ($iso) => asset("images/flags/$iso.svg");
@endphp
<div>
  <label for="{{ $name }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
  <div class="flex gap-2">
    <details data-phone-code style="position:relative;flex:none">
      <summary class="input flex items-center gap-2" style="cursor:pointer;list-style:none;width:8rem;height:100%" aria-label="Pilih kode negara">
        <img data-flag src="{{ $flag($codes[$code][0]) }}" alt="{{ $codes[$code][1] }}" width="24" height="18">
        <span data-dial>+{{ $code }}</span>
        <span aria-hidden="true" style="margin-left:auto">▾</span>
      </summary>
      <div role="radiogroup" aria-label="Kode negara" class="rounded-xl border border-violet-100 bg-white"
           style="position:absolute;z-index:30;top:calc(100% + 4px);left:0;width:18rem;max-width:80vw;max-height:16rem;overflow-y:auto;padding:.25rem;box-shadow:0 12px 32px rgba(0,0,0,.15)">
        @foreach ($codes as $dial => [$iso, $country])
          <label class="flex items-center gap-2 rounded-lg text-sm hover:bg-gray-50" style="cursor:pointer;padding:.5rem">
            <input type="radio" name="{{ $name }}_code" value="{{ $dial }}" data-flag="{{ $flag($iso) }}" data-country="{{ $country }}" @checked($code === (string) $dial)>
            <img src="{{ $flag($iso) }}" alt="" width="24" height="18" loading="lazy">
            <span class="min-w-0 flex-1">{{ $country }}</span>
            <span class="text-gray-500">+{{ $dial }}</span>
          </label>
        @endforeach
      </div>
    </details>
    <input id="{{ $name }}" name="{{ $name }}" type="tel" inputmode="tel" autocomplete="tel-national" maxlength="20"
           pattern="\+?(?:[ .\-]*[0-9]){8,15}[ .\-]*" title="Isi 8 sampai 15 angka"
           placeholder="81234567890" value="{{ $number }}"
           {{ $attributes->merge(['class' => 'input min-w-0 flex-1']) }}>
  </div>
  @if ($hint)<p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>@endif
  @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
@once
  <script src="{{ asset('js/phone-field.js') }}" defer></script>
@endonce
