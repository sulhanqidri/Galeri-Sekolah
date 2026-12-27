@extends('layouts.app')

@section('page-title', 'Live Streaming')
@section('page-kicker', 'Media Streaming')
@section('page-description', 'Panel operator untuk menyiarkan kegiatan sekolah dari browser.')

@section('content')
<div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 border-b border-[#D9DFDA] pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-semibold text-[#1F5C3D]">Operator sekolah</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#303832]">Panel Live Streaming</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-[#777C75]">
                Gunakan kamera dan mikrofon perangkat untuk mengirim siaran ke MediaMTX. Untuk PoC ini, publisher masih memakai antarmuka bawaan MediaMTX di dalam website Galeri Sekolah.
            </p>
        </div>
        <a href="{{ route('live.show') }}" target="_blank" rel="noopener"
           class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#D5DBD6] bg-white px-4 py-2 text-xs font-semibold text-[#3F4A41] transition hover:border-[#B9CEBF] hover:bg-[#F5F8F5]">
            Buka halaman penonton
        </a>
    </section>

    <section class="rounded-xl border border-[#E0E3E1] bg-white p-4 sm:p-5">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-sm font-semibold text-[#303832]">Kamera penyiar</h3>
                <p class="mt-1 text-xs text-[#858D86]">Pilih kamera dan mikrofon, periksa preview, lalu mulai publikasi dari panel di bawah.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-[#FFF5D5] px-3 py-1.5 text-[11px] font-semibold text-[#8E6B0B]">
                <span class="h-2 w-2 rounded-full bg-[#D9A514]"></span>
                Proof of concept
            </span>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E4E8E3] bg-[#071B12]">
            <iframe
                src="{{ $publisherPath }}"
                title="Publisher Live Streaming Galeri Sekolah"
                class="block aspect-video w-full border-0"
                allow="camera; microphone; autoplay; fullscreen"
                allowfullscreen
                referrerpolicy="same-origin"
            ></iframe>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-[#DCE7DD] bg-[#F3F8F4] p-4">
            <h3 class="text-xs font-bold text-[#1F5C3D]">Sebelum memulai</h3>
            <ul class="mt-2 list-inside list-disc space-y-1.5 text-xs leading-5 text-[#53695A]">
                <li>Gunakan koneksi internet yang stabil dan perangkat yang mendapat izin kamera serta mikrofon.</li>
                <li>Jaga halaman operator tetap terbuka selama siaran berlangsung.</li>
                <li>Pastikan sekolah sudah memiliki persetujuan yang diperlukan sebelum menyiarkan siswa.</li>
            </ul>
        </div>
        <div class="rounded-xl border border-[#F0DE9C] bg-[#FFFAE8] p-4">
            <h3 class="text-xs font-bold text-[#8E6B0B]">Catatan akses kamera</h3>
            <p class="mt-2 text-xs leading-5 text-[#78662F]">
                Browser HP memerlukan HTTPS untuk mengakses kamera dan mikrofon. Akses melalui IP lokal dengan HTTP hanya untuk pemeriksaan halaman; gunakan domain HTTPS setelah domain tersebut diarahkan ke origin VM ini.
            </p>
        </div>
    </section>
</div>
@endsection
