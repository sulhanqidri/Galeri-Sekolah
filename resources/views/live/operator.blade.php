@extends('layouts.app')

@section('page-title', 'Live Streaming')
@section('page-kicker', 'Media Streaming')
@section('page-description', 'Siarkan kegiatan sekolah menggunakan kamera dan mikrofon yang tersedia di perangkat.')

@section('content')
<div class="space-y-4 sm:space-y-6"
     data-live-operator
     data-token-url="/live/publish-token"
     data-whip-url="{{ config('live.whip_path') }}"
     data-csrf-token="{{ csrf_token() }}">
    <section class="flex flex-col justify-between gap-3 border-b border-[#D9DFDA] pb-4 sm:flex-row sm:items-end sm:gap-4 sm:pb-5">
        <div>
            <p class="text-xs font-semibold text-[#1F5C3D]">Operator sekolah</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-[#303832] sm:text-2xl">Panel Live Streaming</h2>
            <p class="mt-2 hidden max-w-2xl text-sm leading-6 text-[#777C75] sm:block">
                Gunakan kamera laptop, webcam USB, kamera HP, atau kamera profesional melalui capture card yang dikenali browser.
            </p>
        </div>
        <a href="{{ route('live.show') }}" target="_blank" rel="noopener"
           class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#D5DBD6] bg-white px-4 py-2 text-xs font-semibold text-[#3F4A41] transition hover:border-[#B9CEBF] hover:bg-[#F5F8F5] sm:w-auto">
            Buka halaman penonton
        </a>
    </section>

    <section class="grid gap-4 sm:gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(300px,.8fr)]">
        <div class="min-w-0 space-y-4">
            <div class="overflow-hidden rounded-xl border border-[#DCE3DD] bg-[#071B12] shadow-sm sm:rounded-2xl">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 px-3 py-3 sm:gap-3 sm:px-4">
                    <div class="flex items-center gap-2 text-sm font-semibold text-white">
                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-[#7AB58A]"></span>
                        Preview kamera
                    </div>
                    <span data-live-badge class="inline-flex items-center rounded-full bg-[#E7F4ED] px-3 py-1.5 text-xs font-semibold text-[#1F5C3D]">Siap</span>
                </div>
                <div class="relative aspect-video min-h-0">
                    <video data-live-preview
                           class="absolute inset-0 h-full w-full object-contain"
                           autoplay muted playsinline
                           aria-label="Preview kamera penyiar"></video>
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center p-6 text-center text-white/75"
                         data-live-preview-empty>
                        <div>
                            <svg class="mx-auto h-12 w-12 text-white/45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                <rect x="3" y="5" width="13" height="14" rx="2"></rect>
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16 10 5-3v10l-5-3"></path>
                            </svg>
                            <p class="mt-3 text-sm font-semibold">Preview belum aktif</p>
                            <p class="mt-1 text-xs text-white/55">Aktifkan kamera untuk melihat gambar sebelum siaran.</p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col items-stretch gap-2 border-t border-white/10 px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:px-4">
                    <p data-live-status role="status" aria-live="polite" class="min-w-0 text-xs leading-5 text-white/75 sm:flex-1">
                        Periksa dukungan browser, lalu aktifkan perangkat kamera.
                    </p>
                    <button type="button" data-live-refresh
                            class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-white/20 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/10 sm:w-auto">
                        Muat ulang perangkat
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <button type="button" data-live-access
                        class="inline-flex min-h-12 min-w-0 items-center justify-center rounded-xl bg-[#1F5C3D] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#17452E] disabled:cursor-not-allowed disabled:opacity-45">
                    Aktifkan kamera & mikrofon
                </button>
                <button type="button" data-live-start disabled
                        class="inline-flex min-h-12 min-w-0 items-center justify-center rounded-xl bg-[#C83232] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#A92525] disabled:cursor-not-allowed disabled:opacity-45">
                    Mulai siaran
                </button>
                <button type="button" data-live-stop disabled
                        class="col-span-2 inline-flex min-h-11 items-center justify-center rounded-xl border border-[#D5DBD6] bg-white px-4 py-3 text-sm font-semibold text-[#3F4A41] transition hover:bg-[#F5F8F5] disabled:cursor-not-allowed disabled:opacity-45">
                    Hentikan
                </button>
            </div>

            <div data-live-error role="alert" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                <p data-live-error-title class="text-sm font-semibold text-rose-800"></p>
                <p data-live-error-description class="mt-1 text-xs leading-5 text-rose-700"></p>
            </div>
        </div>

        <aside class="space-y-3 sm:space-y-4">
            <details open data-live-mobile-collapse class="space-y-3 sm:space-y-4">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between rounded-xl border border-[#E0E3E1] bg-white px-4 py-3 text-sm font-semibold text-[#303832] sm:hidden">
                    Pengaturan kamera & kualitas
                    <svg class="h-4 w-4 text-[#737A73]" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <div class="space-y-3 sm:space-y-4">

            <section class="rounded-xl border border-[#E0E3E1] bg-white p-3 sm:rounded-2xl sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-[#303832]">Sumber perangkat</h3>
                    <span class="text-[10px] font-semibold uppercase tracking-[.12em] text-[#8A928B]">Browser media</span>
                </div>

                <label class="mt-4 block text-xs font-semibold text-[#505A52]" for="live-camera-select">Kamera</label>
                <select id="live-camera-select" data-live-camera
                        class="mt-1.5 min-h-11 w-full rounded-lg border border-[#D5DBD6] bg-white px-3 text-sm text-[#303832] outline-none focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#1F5C3D]/10">
                    <option value="">Mendeteksi kamera...</option>
                </select>

                <label class="mt-4 block text-xs font-semibold text-[#505A52]" for="live-microphone-select">Mikrofon</label>
                <select id="live-microphone-select" data-live-microphone
                        class="mt-1.5 min-h-11 w-full rounded-lg border border-[#D5DBD6] bg-white px-3 text-sm text-[#303832] outline-none focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#1F5C3D]/10">
                    <option value="">Mikrofon bawaan / otomatis</option>
                </select>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" data-live-flip disabled
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#D5DBD6] px-3 py-2 text-xs font-semibold text-[#3F4A41] transition hover:bg-[#F5F8F5] disabled:opacity-40">
                        Balik kamera
                    </button>
                    <button type="button" data-live-camera-toggle disabled
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#D5DBD6] px-3 py-2 text-xs font-semibold text-[#3F4A41] transition hover:bg-[#F5F8F5] disabled:opacity-40">
                        Matikan kamera
                    </button>
                    <button type="button" data-live-microphone-toggle disabled
                            class="col-span-2 inline-flex min-h-10 items-center justify-center rounded-lg border border-[#D5DBD6] px-3 py-2 text-xs font-semibold text-[#3F4A41] transition hover:bg-[#F5F8F5] disabled:opacity-40">
                        Mute mikrofon
                    </button>
                </div>
            </section>

            <section class="rounded-xl border border-[#E0E3E1] bg-white p-3 sm:rounded-2xl sm:p-5">
                <h3 class="text-sm font-semibold text-[#303832]">Kualitas siaran</h3>
                <label class="mt-4 block text-xs font-semibold text-[#505A52]" for="live-quality-select">Resolusi target</label>
                <select id="live-quality-select" data-live-quality
                        class="mt-1.5 min-h-11 w-full rounded-lg border border-[#D5DBD6] bg-white px-3 text-sm text-[#303832] outline-none focus:border-[#1F5C3D]">
                    <option value="auto">Otomatis · 720p ideal</option>
                    <option value="480p">480p</option>
                    <option value="720p" selected>720p HD</option>
                    <option value="1080p">1080p Full HD</option>
                </select>

                <label class="mt-4 block text-xs font-semibold text-[#505A52]" for="live-fps-select">Frame rate target</label>
                <select id="live-fps-select" data-live-fps
                        class="mt-1.5 min-h-11 w-full rounded-lg border border-[#D5DBD6] bg-white px-3 text-sm text-[#303832] outline-none focus:border-[#1F5C3D]">
                    <option value="24">24 FPS</option>
                    <option value="30" selected>30 FPS</option>
                    <option value="60">60 FPS</option>
                </select>
                <p class="mt-3 text-[11px] leading-5 text-[#858D86]">
                    Resolusi dan FPS merupakan target. Hasil sebenarnya mengikuti kemampuan kamera, encoder, browser, dan jaringan.
                </p>
            </section>

                </div>
            </details>
        </aside></aside>
    </section>

    <details open data-live-mobile-collapse class="overflow-hidden rounded-xl border border-[#E0E3E1] bg-white sm:rounded-2xl">
        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-[#303832] sm:hidden">
            Monitoring kualitas siaran
            <svg class="h-4 w-4 text-[#737A73]" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5-5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </summary>
        <div class="p-3 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-[#303832]">Monitoring kualitas siaran</h3>
                    <p class="mt-1 text-xs text-[#858D86]">Data diperbarui saat sesi WebRTC aktif.</p>
                </div>
                <span class="text-[10px] font-semibold uppercase tracking-[.12em] text-[#8A928B]">WebRTC statistics</span>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-[#303832]">Monitoring kualitas siaran</h3>
                <p class="mt-1 text-xs text-[#858D86]">Data diperbarui saat sesi WebRTC aktif.</p>
            </div>
            <span class="text-[10px] font-semibold uppercase tracking-[.12em] text-[#8A928B]">WebRTC statistics</span>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-2 sm:mt-4 sm:gap-3 sm:grid-cols-4 xl:grid-cols-4">
            <div class="min-w-0 rounded-xl bg-[#F6F8F6] p-2.5 sm:p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Kamera aktual</p>
                <p data-live-stat-source class="mt-2 break-words text-sm font-bold text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Hasil encoding</p>
                <p data-live-stat-encoded class="mt-2 break-words text-sm font-bold text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">FPS encoding</p>
                <p data-live-stat-fps class="mt-2 text-sm font-bold text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Bitrate aktual</p>
                <p data-live-stat-bitrate class="mt-2 break-words text-sm font-bold text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Jaringan</p>
                <p data-live-stat-network class="mt-2 break-words text-xs font-bold leading-5 text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Limitasi</p>
                <p data-live-stat-limitation class="mt-2 break-words text-xs font-bold leading-5 text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Available uplink</p>
                <p data-live-stat-available class="mt-2 break-words text-sm font-bold text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Encoder</p>
                <p data-live-stat-encoder class="mt-2 break-words text-xs font-bold leading-5 text-[#303832]">—</p>
            </div>
            <div class="rounded-xl bg-[#F6F8F6] p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#858D86]">Loss / retransmisi</p>
                <p data-live-stat-packets class="mt-2 text-xs font-bold leading-5 text-[#303832]">—</p>
            </div>
        </div>

        </div>
    </details>

    <section class="hidden gap-4 sm:grid md:grid-cols-2">
        <div class="rounded-xl border border-[#DCE7DD] bg-[#F3F8F4] p-4">
            <h3 class="text-xs font-bold text-[#1F5C3D]">Perangkat yang dapat digunakan</h3>
            <p class="mt-2 text-xs leading-5 text-[#53695A]">
                Kamera laptop, webcam USB, kamera HP, webcam virtual, DSLR atau mirrorless melalui HDMI capture card, dan perangkat lain yang dikenali browser sebagai kamera.
            </p>
        </div>
        <div class="rounded-xl border border-[#F0DE9C] bg-[#FFFAE8] p-4">
            <h3 class="text-xs font-bold text-[#8E6B0B]">Catatan kompatibilitas</h3>
            <p class="mt-2 text-xs leading-5 text-[#78662F]">
                Gunakan HTTPS dan izinkan kamera serta mikrofon. Kamera IP/RTSP memerlukan jalur ingest terpisah. Berpindah tab atau aplikasi tidak otomatis menghentikan Live. Tombol Hentikan menjadi kendali utama Operator. Jika ingin refresh, menutup tab, atau pindah halaman saat siaran aktif, browser akan meminta konfirmasi; batalkan untuk melanjutkan siaran.
            </p>
        </div>
    </section>
</div>

<script>
(() => {
    if (window.matchMedia('(max-width: 639px)').matches) {
        document.querySelectorAll('[data-live-mobile-collapse]').forEach((panel) => {
            panel.open = false;
        });
    }
})();
</script>
@endsection
