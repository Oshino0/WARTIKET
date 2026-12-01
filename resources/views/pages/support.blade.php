@extends('layouts.app')
@section('title', 'Support')
@section('content')
  <div class="mx-auto max-w-4xl">
    <p class="text-sm font-semibold text-brand">Kami siap membantu</p>
    <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Hubungi Support</h1>
    <p class="mt-2 max-w-2xl leading-relaxed text-gray-600">Ada pertanyaan tentang pesanan, tiket, atau acara? Hubungi tim JualTiket lewat salah satu kontak berikut.</p>

    <div class="mt-8 grid gap-4 md:grid-cols-3">
      <a href="mailto:tiket@JUALTIKET.mapantekno.com" class="group rounded-2xl border border-violet-100 bg-white p-5 transition hover:border-brand-accent hover:shadow-sm">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-surface text-brand">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
          </svg>
        </span>
        <h2 class="mt-4 font-bold text-brand-ink">Email</h2>
        <p class="mt-1 break-all text-sm text-gray-600 group-hover:text-brand">tiket@JUALTIKET.mapantekno.com</p>
      </a>

      <a href="tel:+6285884123626" class="group rounded-2xl border border-violet-100 bg-white p-5 transition hover:border-brand-accent hover:shadow-sm">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-surface text-brand">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" />
          </svg>
        </span>
        <h2 class="mt-4 font-bold text-brand-ink">Telepon</h2>
        <p class="mt-1 text-sm text-gray-600 group-hover:text-brand">+62 858-8412-3626</p>
      </a>

      <a href="https://www.google.com/maps/search/?api=1&amp;query=Cluster%20Atmosphere%20No%207%2C%20Banteran%2C%20Kec.%20Sumbang%2C%20Kabupaten%20Banyumas%2C%20Jawa%20Tengah%2053183"
         target="_blank" rel="noopener noreferrer" class="group rounded-2xl border border-violet-100 bg-white p-5 transition hover:border-brand-accent hover:shadow-sm">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-surface text-brand">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
            <circle cx="12" cy="10" r="2.5" />
          </svg>
        </span>
        <h2 class="mt-4 font-bold text-brand-ink">Alamat usaha</h2>
        <p class="mt-1 text-sm leading-relaxed text-gray-600 group-hover:text-brand">Cluster Atmosphere No 7, Banteran, Kec. Sumbang, Kabupaten Banyumas, Jawa Tengah 53183</p>
        <span class="mt-3 inline-block text-xs font-semibold text-brand">Lihat di Google Maps →</span>
      </a>
    </div>

    <p class="mt-8 rounded-2xl bg-brand-surface px-5 py-4 text-sm leading-relaxed text-gray-700">
      Untuk pertanyaan terkait pesanan atau tiket, sertakan nomor pesanan agar tim kami dapat membantu lebih cepat.
    </p>
  </div>
@endsection
