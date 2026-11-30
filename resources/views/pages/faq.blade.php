@extends('layouts.app')
@section('title', 'FAQ')
@section('content')
  <div class="mx-auto max-w-3xl">
    <p class="text-sm font-medium text-brand">Bantuan</p>
    <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Pertanyaan yang Sering Diajukan</h1>
    <p class="mt-2 text-gray-600">Jawaban singkat untuk pertanyaan umum seputar pembelian tiket di JualTiket.</p>

    <div class="mt-10 space-y-4">
      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm" open>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Bagaimana cara membeli tiket?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Cari atau pilih acara di beranda atau Jelajahi, pilih tipe dan jumlah tiket, isi data diri, lalu selesaikan pembayaran. Setelah dikonfirmasi, e-ticket dikirim ke email Anda.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Apakah harus buat akun dulu?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Tidak wajib. Anda bisa checkout sebagai tamu dengan mengisi nama, email, dan nomor WhatsApp. Akun memudahkan melihat riwayat pesanan di satu tempat.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Kapan e-ticket diterima?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Biasanya dalam beberapa menit setelah pembayaran diverifikasi. Cek juga folder spam. Belum ada dalam 24 jam? Hubungi support dengan nomor pesanan.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Metode pembayaran apa saja?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Transfer bank, e-wallet, virtual account, dan metode lain yang tersedia di halaman pembayaran melalui payment gateway.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Bisa refund atau ganti tiket?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Tergantung kondisi. Acara dibatalkan penyelenggara biasanya ada refund. Perubahan pikiran umumnya tidak. Lihat <a href="{{ route('pages.refund') }}" class="font-medium text-brand hover:underline">Kebijakan Refund</a>.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Bagaimana cara memakai e-ticket?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Tunjukkan QR code / barcode di pintu masuk. Pastikan layar cukup terang, atau cetak jika diperlukan.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Ada batasan jumlah tiket?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Ya. Setiap tipe tiket punya batas minimal dan maksimal per pesanan. Info ini tertulis di halaman detail acara.
        </div>
      </details>

      <details class="group rounded-2xl border border-violet-100 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-brand-ink marker:content-none">
          Belum menerima email konfirmasi?
          <span class="text-brand transition group-open:rotate-45">+</span>
        </summary>
        <div class="border-t border-violet-50 px-5 pb-5 pt-3 text-sm leading-relaxed text-gray-600">
          Cek spam/junk. Pastikan email yang dipakai benar. Setelah 24 jam, hubungi support dengan nomor pesanan dan email checkout.
        </div>
      </details>
    </div>

    <p class="mt-10 rounded-2xl bg-brand-surface px-5 py-4 text-sm text-gray-700">
      Masih ada pertanyaan? Hubungi tim support melalui kanal resmi di situs.
    </p>
  </div>
@endsection
