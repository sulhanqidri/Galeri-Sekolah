@extends('public-gallery.layout')

@section('page-title', 'Siaran Langsung')
@section('meta-description', 'Siaran langsung kegiatan SMKN 1 Krangkeng.')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1.7.5/dist/hls.min.js"></script>
@endpush

@section('content')
<div class="space-y-5 sm:space-y-7">
    <section class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end sm:gap-4">
        <div>
            <p class="gallery-eyebrow">Live sekolah</p>
            <h1 class="gallery-heading mt-3">Siaran Langsung</h1>
            <p class="gallery-muted mt-2 hidden max-w-2xl text-sm leading-6 sm:block">
                Saksikan kegiatan sekolah secara langsung melalui halaman resmi Galeri Sekolah.
            </p>
        </div>
        @auth
            @can('live.manage')
                <a href="{{ route('live.operator') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#1F5C3D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#17452E]">
                    Panel operator
                </a>
            @endcan
        @endauth
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#E4E3DA] bg-white shadow-[0_12px_32px_rgba(13,43,29,0.07)] sm:rounded-3xl sm:shadow-[0_18px_55px_rgba(13,43,29,0.08)]">
        <div class="relative aspect-video min-h-0 bg-[#071B12]">
            <video
                id="live-video"
                class="absolute inset-0 h-full w-full bg-[#071B12] object-contain"
                controls
                playsinline
                autoplay
                muted
                preload="none"
                aria-label="Video siaran langsung sekolah"
                data-hls-path="{{ $hlsPath }}"\n                data-hls-fallback="{{ $hlsFallbackPath }}"
            ></video>

            <div id="live-empty-state" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-6 text-center text-white">
                <span class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-full border border-white/15 bg-white/10">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5A2.5 2.5 0 0 1 6.5 5h8A2.5 2.5 0 0 1 17 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-8A2.5 2.5 0 0 1 4 16.5zM17 10l4-2v8l-4-2"/>
                    </svg>
                </span>
                <p id="live-empty-title" class="text-lg font-bold">Menghubungkan ke siaran</p>
                <p id="live-empty-description" class="mt-2 max-w-md text-sm leading-6 text-white/65">
                    Pemutar sedang memeriksa apakah siaran langsung tersedia.
                </p>
            </div>

            <div class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-black/45 px-2.5 py-1.5 text-[10px] sm:left-4 sm:top-4 sm:gap-2 sm:px-3 sm:text-[11px] font-bold uppercase tracking-[.12em] text-white backdrop-blur">
                <span class="h-2 w-2 rounded-full bg-red-500"></span>
                Live
            </div>
        </div>

        <div class="flex flex-col gap-2 px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-4">
            <div class="min-w-0 flex-1">
                <p id="live-status" role="status" aria-live="polite" class="text-sm font-semibold leading-5 text-[#343B35]">
                    Memeriksa ketersediaan siaran...
                </p>
                <p class="mt-1 hidden text-xs leading-5 text-[#858D86] sm:block">
                    Video akan tersedia ketika operator sekolah memulai siaran.
                </p>
            </div>
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                <label id="live-quality-control" class="hidden min-h-11 items-center gap-2 rounded-xl border border-[#D5DBD6] bg-white px-3 text-xs font-bold text-[#3F4A41]">
                    <span>Kualitas</span>
                    <select id="live-quality"
                            class="max-w-[150px] border-0 bg-transparent py-2 pl-1 pr-6 text-xs font-bold text-[#24372B] focus:ring-0">
                        <option value="-1">Otomatis</option>
                    </select>
                </label>
                <button id="live-retry" type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#D5DBD6] bg-white px-4 py-2 text-xs font-bold text-[#3F4A41] transition hover:border-[#B9CEBF] hover:bg-[#F5F8F5] sm:w-auto">
                    Muat ulang pemutar
                </button>
            </div>
        </div>
    </section>

    <section class="hidden gap-3 sm:grid sm:grid-cols-2 sm:gap-4">
        <div class="rounded-xl border border-[#E4E3DA] bg-white p-4 sm:rounded-2xl sm:p-5">
            <p class="text-xs font-extrabold uppercase tracking-[.12em] text-[#1F5C3D]">Informasi</p>
            <h2 class="mt-2 text-base font-bold text-[#202821]">Satu alamat untuk setiap kegiatan</h2>
            <p class="mt-2 text-sm leading-6 text-[#737A73]">
                Alamat halaman ini tetap sama. Isi siaran akan mengikuti kegiatan yang sedang berlangsung.
            </p>
        </div>
        <div class="rounded-2xl border border-[#E4E3DA] bg-white p-5">
            <p class="text-xs font-extrabold uppercase tracking-[.12em] text-[#1F5C3D]">Akses publik</p>
            <h2 class="mt-2 text-base font-bold text-[#202821]">Tidak perlu akun</h2>
            <p class="mt-2 text-sm leading-6 text-[#737A73]">
                Wali murid dan pengunjung dapat menonton melalui browser HP atau komputer tanpa login atau PIN.
            </p>
        </div>
    </section>
</div>

<script>
(() => {
    const video = document.getElementById('live-video');
    const status = document.getElementById('live-status');
    const emptyState = document.getElementById('live-empty-state');
    const emptyTitle = document.getElementById('live-empty-title');
    const emptyDescription = document.getElementById('live-empty-description');
    const retryButton = document.getElementById('live-retry');
    const qualityControl = document.getElementById('live-quality-control');
    const qualitySelect = document.getElementById('live-quality');
    const source = video.dataset.hlsPath;
    const fallbackSource = video.dataset.hlsFallback || source;

    let activeSource = source;
    let hls = null;
    let retryTimer = null;
    let primaryProbeTimer = null;

    function setStatus(message, available = false) {
        status.textContent = message;
        emptyState.classList.toggle('hidden', available);

        if (!available) {
            emptyTitle.textContent = 'Siaran belum tersedia';
            emptyDescription.textContent = 'Halaman ini akan mencoba kembali secara otomatis ketika siaran dimulai.';
        }
    }

    function populateQualityOptions(options) {
        qualitySelect.replaceChildren();

        const automatic = document.createElement('option');
        automatic.value = '-1';
        automatic.textContent = 'Otomatis';
        qualitySelect.appendChild(automatic);

        options.forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.value);
            option.textContent = item.label;
            qualitySelect.appendChild(option);
        });

        qualitySelect.value = '-1';
        qualityControl.classList.toggle('hidden', options.length <= 1);
        qualityControl.classList.toggle('flex', options.length > 1);
    }

    async function loadNativeQualityOptions(manifestUrl) {
        try {
            const response = await fetch(manifestUrl, { cache: 'no-store' });
            if (!response.ok) {
                populateQualityOptions([]);
                return;
            }

            const manifest = await response.text();
            const lines = manifest.split(/\\r?\\n/);
            const options = [];

            for (let index = 0; index < lines.length; index++) {
                const line = lines[index].trim();

                if (!line.startsWith('#EXT-X-STREAM-INF:')) continue;

                const resolution = line.match(/RESOLUTION=(\\d+)x(\\d+)/);
                const uri = lines.slice(index + 1)
                    .find((item) => item.trim() && !item.trim().startsWith('#'));

                if (!uri) continue;

                const height = resolution ? Number(resolution[2]) : 0;
                const width = resolution ? Number(resolution[1]) : 0;
                const label = height > 0
                    ? height + 'p'
                    : (width > 0 ? width + ' px' : 'Kualitas ' + (options.length + 1));

                options.push({
                    value: new URL(uri.trim(), new URL(manifestUrl, window.location.href)).toString(),
                    label,
                });
            }

            populateQualityOptions(options);
        } catch {
            populateQualityOptions([]);
        }
    }

    async function primaryManifestAvailable() {
        try {
            const response = await fetch(source, { cache: 'no-store' });
            if (!response.ok) return false;

            const manifest = await response.text();
            return manifest.includes('#EXTM3U')
                && manifest.includes('#EXT-X-STREAM-INF');
        } catch {
            return false;
        }
    }

    function schedulePrimaryProbe() {
        window.clearTimeout(primaryProbeTimer);

        if (activeSource !== fallbackSource || source === fallbackSource) return;

        primaryProbeTimer = window.setTimeout(async () => {
            if (await primaryManifestAvailable()) {
                attachPlayer(source);
                return;
            }

            schedulePrimaryProbe();
        }, 8000);
    }

    function scheduleRetry(target) {
        window.clearTimeout(retryTimer);
        retryTimer = window.setTimeout(async () => {
            if (target === fallbackSource && source !== fallbackSource) {
                attachPlayer(await primaryManifestAvailable() ? source : fallbackSource);
                return;
            }

            attachPlayer(target);
        }, 8000);
    }

    function attachPlayer(target = source) {
        window.clearTimeout(retryTimer);
        window.clearTimeout(primaryProbeTimer);

        if (hls) {
            hls.destroy();
            hls = null;
        }

        activeSource = target;
        populateQualityOptions([]);

        video.pause();
        video.removeAttribute('src');
        video.load();
        setStatus('Memeriksa ketersediaan siaran...');

        if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = target;
            loadNativeQualityOptions(target);

            video.addEventListener('loadedmetadata', () => {
                setStatus('Siaran tersedia. Tekan putar untuk menonton.', true);
                video.play().catch(() => {});
                schedulePrimaryProbe();
            }, { once: true });

            video.addEventListener('error', () => {
                setStatus('Belum ada siaran aktif atau koneksi ke video terputus.');

                if (target === source && fallbackSource !== source) {
                    attachPlayer(fallbackSource);
                } else {
                    scheduleRetry(target);
                }
            }, { once: true });

            video.load();
            return;
        }

        if (window.Hls && window.Hls.isSupported()) {
            hls = new window.Hls({
                enableWorker: true,
                lowLatencyMode: true,
                backBufferLength: 30,
                liveSyncDurationCount: 3,
                maxLiveSyncPlaybackRate: 1.5,
            });

            hls.loadSource(target);
            hls.attachMedia(video);

            hls.on(window.Hls.Events.MANIFEST_PARSED, () => {
                const levels = hls.levels.map((level, index) => {
                    const label = level.height
                        ? level.height + 'p'
                        : (level.width ? level.width + ' px' : 'Kualitas ' + (index + 1));

                    return { value: index, label };
                });

                populateQualityOptions(levels);
                setStatus('Siaran tersedia. Tekan putar untuk menonton.', true);

                video.play().catch(() => {
                    setStatus('Siaran tersedia. Tekan tombol putar untuk menonton.', true);
                });

                schedulePrimaryProbe();
            });

            hls.on(window.Hls.Events.ERROR, (_event, data) => {
                if (!data.fatal) return;

                setStatus('Belum ada siaran aktif atau koneksi ke video terputus.');

                if (data.type === window.Hls.ErrorTypes.MEDIA_ERROR) {
                    hls.recoverMediaError();
                    return;
                }

                if (target === source && fallbackSource !== source) {
                    attachPlayer(fallbackSource);
                    return;
                }

                scheduleRetry(target);
            });

            return;
        }

        setStatus('Browser ini belum mendukung pemutaran HLS.');
    }

    qualitySelect.addEventListener('change', () => {
        if (hls) {
            hls.currentLevel = Number(qualitySelect.value);
            return;
        }

        const selected = qualitySelect.value === '-1'
            ? activeSource
            : qualitySelect.value;

        if (selected === video.src) return;

        const wasPlaying = !video.paused;
        const currentTime = Number.isFinite(video.currentTime) ? video.currentTime : 0;

        video.src = selected;
        video.load();

        video.addEventListener('loadedmetadata', () => {
            if (currentTime > 0 && Number.isFinite(video.duration)) {
                video.currentTime = Math.min(currentTime, Math.max(0, video.duration - 1));
            }

            if (wasPlaying) video.play().catch(() => {});
        }, { once: true });
    });

    retryButton.addEventListener('click', () => attachPlayer(source));
    attachPlayer(source);
})();
</script>
@endsection
