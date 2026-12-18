<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <meta name="description" content="Galeri dokumentasi resmi SMKN 1 Krangkeng. Setiap momen punya cerita.">
    <title>Galeri Sekolah SMKN 1 Krangkeng</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --smkn-kretek: #1F5C3D;
            --smkn-kretek-deep: #143E2A;
            --smkn-kretek-soft: #E7F4ED;
            --smkn-gold: #F4C84A;
        }
        .carousel-transition { transition: transform 1s cubic-bezier(0.4, 0, 0.2, 1), opacity 1s cubic-bezier(0.4, 0, 0.2, 1); }
        .carousel-active { transform: scale(1.03); }
        .prefers-reduced-motion .carousel-transition, .prefers-reduced-motion .carousel-active { transition: none; }

        /* Crossfade antar kartu hanya saat carousel benar-benar bertumpuk (desktop >=1024px). */
        @media (min-width: 1024px) {
            #album-carousel > article { opacity: 0; }
            #album-carousel > article.carousel-active { opacity: 1; z-index: 1; }
        }

        /* Zoom halus (Ken Burns) pada foto latar belakang hero saat ia aktif, agar pergantian terasa lebih hidup. */
        .hero-bg-layer img { transition: transform 6000ms ease-out; transform: scale(1); }
        .hero-bg-layer.opacity-100 img { transform: scale(1.08); }
        .prefers-reduced-motion .hero-bg-layer img { transition: none; transform: none; }

        /* Mobile: kartu jadi scroll horizontal snap. Desktop: tetap overlay absolute. */
        @media (max-width: 639px) {
            #album-carousel { display: flex; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 0.75rem; }
            #album-carousel > article { position: relative; flex: 0 0 85%; scroll-snap-align: start; }
            #hero-bg { position: absolute; }
        }
        @media (min-width: 640px) and (max-width: 1023px) {
            #album-carousel { display: flex; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 0.75rem; }
            #album-carousel > article { position: relative; flex: 0 0 75%; scroll-snap-align: center; }
            #hero-bg { position: absolute; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen">
        <!-- Navbar transparent -->
        <header class="fixed top-0 z-50 w-full bg-transparent">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="group flex min-w-0 items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/20 backdrop-blur text-sm font-black tracking-wide text-white shadow-lg transition group-hover:-rotate-3">GS</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-extrabold tracking-[0.08em] text-white">GALERI SEKOLAH</span>
                        <span class="mt-0.5 block truncate text-xs font-medium text-white/80">SMKN 1 Krangkeng</span>
                    </span>
                </a>

                <nav class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('home') }}" class="rounded-full px-4 py-2.5 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Beranda</a>
                    @if (config('events.enabled'))
                        <a href="{{ route('public.gallery.index') }}" class="rounded-full px-4 py-2.5 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Galeri</a>
                    @endif
                    <a href="#kegiatan" class="rounded-full px-4 py-2.5 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Kegiatan</a>
                    <a href="#tentang" class="rounded-full px-4 py-2.5 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Tentang</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-full bg-white/20 px-5 py-2.5 text-sm font-semibold text-white shadow-sm backdrop-blur transition hover:bg-white/30 hover:text-slate-900">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full bg-white/20 px-5 py-2.5 text-sm font-semibold text-white shadow-sm backdrop-blur transition hover:bg-white/30 hover:text-slate-900">Masuk</a>
                    @endauth
                </nav>
            </div>
        </header>

        <!-- Hero dengan timed album cards -->
        <section class="relative isolate pt-24">
            <div id="hero-bg" class="fixed inset-0 z-0 overflow-hidden transition-all duration-1000 ease-in-out">
                @forelse ($featuredAlbums as $index => $album)
                    <div class="hero-bg-layer absolute inset-0 overflow-hidden transition-opacity duration-1000 ease-in-out {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}" data-index="{{ $index }}">
                        <img src="{{ route('public.gallery.media.file', [$album->event, $album, $album->media->first(), 'thumbnail']) }}"
                             alt="{{ $album->media->first()->caption ?: ($album->media->first()->title ?: 'Dokumentasi kegiatan sekolah') }}"
                             class="h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/50 via-slate-950/40 to-slate-950/60"></div>
                    </div>
                @empty
                    <div class="absolute inset-0 bg-gradient-to-br from-[color:var(--smkn-kretek-deep)] via-slate-950 to-slate-900"></div>
                    <svg class="absolute inset-0 opacity-10" preserveAspectRatio="none" viewBox="0 0 1200 800"><defs><pattern id="dots" x="40" y="40" width="40" height="40" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="2" fill="white"/></pattern></defs><rect width="1200" height="800" fill="url(#dots)"/></svg>
                @endforelse
            </div>

            <div class="relative z-10 mx-auto grid max-w-7xl gap-8 px-4 py-12 lg:grid-cols-2 lg:gap-16 sm:py-16 lg:py-20">
                <div class="max-w-2xl text-white">
                    <h1 class="text-4xl font-black leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.35rem]">
                        Setiap Momen, Punya Cerita.
                    </h1>
                    <p class="mt-6 text-base leading-7 text-emerald-100/90 sm:text-lg">
                        Mengabadikan setiap perjalanan, kegiatan, prestasi, dan kenangan dalam satu ruang dokumentasi sekolah.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#kegiatan" class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-slate-900 shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-emerald-50">
                            Jelajahi Galeri
                            <span aria-hidden="true">→</span>
                        </a>
                        <a href="#tentang" class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/5 px-6 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/10">
                            Tentang Kami
                        </a>
                    </div>
                </div>

                <div class="relative min-h-[280px] sm:min-h-[360px] lg:min-h-[480px]">
                    <div id="album-carousel" class="relative h-full lg:overflow-hidden">
                        @forelse ($featuredAlbums as $index => $album)
                            <article class="carousel-transition sm:absolute sm:inset-0 flex flex-col justify-end rounded-[2rem] bg-slate-900/70 p-5 shadow-2xl backdrop-blur-sm sm:p-8 {{ $index === 0 ? 'carousel-active' : '' }}" data-index="{{ $index }}">
                                <div class="absolute inset-0 -z-10 overflow-hidden rounded-[2rem]">
                                    <img src="{{ route('public.gallery.media.file', [$album->event, $album, $album->media->first(), 'thumbnail']) }}"
                                         alt="{{ $album->media->first()->caption ?: ($album->media->first()->title ?: 'Dokumentasi kegiatan sekolah') }}"
                                         class="h-full w-full object-cover object-right-bottom opacity-90">
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent"></div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div class="text-white">
                                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-emerald-200">Album terbaru</p>
                                        <p class="mt-2 text-lg font-bold sm:text-xl">{{ $album->title }}</p>
                                        <p class="mt-1 text-xs text-white/70">{{ $album->event->title }}</p>
                                        <p class="text-xs text-white/60">{{ $album->created_at?->format('d M Y') }}</p>
                                    </div>
                                    <div class="hidden sm:block text-right">
                                        <p class="text-6xl font-black text-white/10 tabular-nums leading-none">{{ sprintf('%02d', $index + 1) }}/{{ count($featuredAlbums) }}</p>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="absolute inset-0 flex items-center justify-center rounded-[2rem] bg-slate-900/50 shadow-2xl">
                                <div class="text-center text-white">
                                    <div class="mx-auto mb-4 h-16 w-16 rounded-full bg-white/10"></div>
                                    <p class="text-lg font-semibold">Belum ada album dipublikasikan</p>
                                    <p class="text-sm text-white/60">Album akan tampil setelah memiliki dokumentasi yang disetujui.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Controls -->
                    <div class="absolute right-4 top-1/2 -translate-y-1/2 flex flex-col gap-2 lg:right-8">
                        <button type="button" id="prev-btn" class="group flex h-10 w-10 items-center justify-center rounded-full bg-slate-950/50 backdrop-blur text-white shadow-lg transition hover:bg-slate-950/70 disabled:opacity-50" aria-label="Album sebelumnya">
                            <span class="text-2xl leading-none group-hover:-translate-x-0.5 transition">&lsaquo;</span>
                        </button>
                        <button type="button" id="next-btn" class="group flex h-10 w-10 items-center justify-center rounded-full bg-slate-950/50 backdrop-blur text-white shadow-lg transition hover:bg-slate-950/70 disabled:opacity-50" aria-label="Album berikutnya">
                            <span class="text-2xl leading-none group-hover:translate-x-0.5 transition">&rsaquo;</span>
                        </button>
                    </div>

                    <!-- Dots -->
                    <div id="carousel-dots" class="absolute bottom-4 left-1/2 -translate-x-1/2 flex gap-2 lg:bottom-8">
                        @forelse ($featuredAlbums as $index => $album)
                            <button type="button" data-dot="{{ $index }}" class="h-2.5 w-2.5 rounded-full bg-white/40 transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" aria-label="Pilih album {{ $index + 1 }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}"></button>
                        @empty
                            <span class="h-2.5 w-2.5 rounded-full bg-white/20"></span>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <!-- Kegiatan Terbaru -->
        <section id="kegiatan" class="scroll-mt-28 py-14 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-emerald-700">Arsip sekolah</p>
                        <h2 class="mt-2 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">Kegiatan Terbaru</h2>
                        <p class="mt-2 text-sm text-slate-500">Dokumentasi kegiatan yang telah dipublikasikan.</p>
                    </div>
                    <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-sm">{{ count($recentEvents) }} kegiatan</span>
                </div>

                <div class="mt-8 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($recentEvents as $event)
                        @php
                            $coverAlbum = $event->albums->first(fn ($album) => $album->media->isNotEmpty());
                            $coverMedia = $coverAlbum?->media->first();
                        @endphp
                        <article class="group flex min-w-0 flex-col overflow-hidden rounded-[1.6rem] border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03] transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-950/10">
                            <a href="{{ route('public.gallery.event', $event) }}" class="relative block aspect-[16/10] overflow-hidden bg-gradient-to-br from-emerald-100 via-teal-100 to-slate-200">
                                @if ($coverMedia)
                                    <img src="{{ route('public.gallery.media.file', [$event, $coverAlbum, $coverMedia, 'thumbnail']) }}"
                                         alt="{{ $coverMedia->caption ?: ($coverMedia->title ?: 'Dokumentasi '.$event->title) }}"
                                         loading="lazy"
                                         class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                                @else
                                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_75%_25%,_rgba(16,185,129,.25),_transparent_32%),linear-gradient(135deg,#d1fae5,#ccfbf1,#f1f5f9)]"></div>
                                    <span class="absolute bottom-3 left-5 text-7xl font-black tracking-tighter text-emerald-900/10">GS</span>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/5 to-transparent"></div>
                                <div class="absolute inset-x-4 top-4 flex items-center justify-between gap-2">
                                    <span class="rounded-full border border-white/50 bg-white/90 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-emerald-800 shadow-sm">Publik</span>
                                    <span class="rounded-full bg-slate-950/45 px-3 py-1.5 text-[10px] font-semibold text-white backdrop-blur">{{ $event->status === 'open' ? 'Sedang dibuka' : 'Arsip kegiatan' }}</span>
                                </div>
                                <div class="absolute inset-x-5 bottom-5">
                                    <p class="text-xs font-semibold text-emerald-100">{{ $event->starts_at?->format('d M Y') ?? 'Dokumentasi sekolah' }}</p>
                                    <h3 class="mt-1 line-clamp-2 text-xl font-extrabold leading-tight tracking-tight text-white">{{ $event->title }}</h3>
                                </div>
                            </a>

                            <div class="flex flex-1 flex-col p-5">
                                <p class="line-clamp-2 min-h-12 text-sm leading-6 text-slate-600">
                                    {{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}
                                </p>
                                <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs font-medium text-slate-500">
                                    <span>{{ $event->albums->count() }} album</span>
                                    <span>{{ number_format($event->albums->sum('public_media_count'), 0, ',', '.') }} dokumentasi</span>
                                </div>
                                <a href="{{ route('public.gallery.event', $event) }}" class="mt-4 inline-flex items-center justify-between rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800">
                                    Lihat kegiatan
                                    <span aria-hidden="true" class="text-lg leading-none transition group-hover:translate-x-1">→</span>
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full rounded-[1.6rem] border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl text-emerald-700">◎</div>
                            <h3 class="mt-5 text-lg font-bold text-slate-900">Belum ada kegiatan publik</h3>
                            <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                                Kegiatan akan tampil di sini setelah diatur menjadi Publik dan memiliki foto atau video yang telah disetujui serta dipublikasikan.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Tentang Galeri -->
        <section id="tentang" class="scroll-mt-28 border-y border-slate-200/90 bg-white py-14 sm:py-20">
            <div class="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3.5 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-700">
                    Tentang Galeri
                </span>
                <h2 class="mt-6 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">Setiap Momen, Punya Cerita.</h2>
                <p class="mt-6 text-base leading-7 text-slate-600">
                    Galeri Sekolah SMKN 1 Krangkeng adalah ruang dokumentasi digital yang mengabadikan setiap perjalanan, kegiatan, prestasi, dan kenangan warga sekolah. Semua dokumentasi diproses, ditinjau, dan dipublikasikan dengan standar kualitas tinggi agar dapat dinikmati oleh publik secara luas.
                </p>
                <p class="mt-4 text-base leading-7 text-slate-600">
                    Kami percaya bahwa setiap momen berharga layak untuk diingat dan dibagikan. Melalui galeri ini, kami berkomitmen menjaga integritas dokumentasi sekolah dengan proses editorial yang ketat dan penuh tanggung jawab.
                </p>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-slate-200/90 bg-slate-50 py-10">
            <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <p class="text-sm font-semibold text-slate-600">Galeri Sekolah · SMKN 1 Krangkeng</p>
                <p class="mt-1 text-xs text-slate-400">Dokumentasi kegiatan dan karya warga sekolah</p>
                <p class="mt-4 text-xs text-slate-300">© {{ date('Y') }} SMKN 1 Krangkeng. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
    (function() {
        'use strict';
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.documentElement.classList.toggle('prefers-reduced-motion', prefersReducedMotion);
        const cards = Array.from(document.querySelectorAll('#album-carousel > article'));
        const bgLayers = Array.from(document.querySelectorAll('.hero-bg-layer'));
        const dots = Array.from(document.querySelectorAll('#carousel-dots button'));
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');

        if (!cards.length) return;

        let activeIndex = 0;
        let autoplayTimer = null;
        const interval = 5000;

        const updateCarousel = (index) => {
            activeIndex = (index + cards.length) % cards.length;

            cards.forEach((card, i) => {
                card.classList.toggle('carousel-active', i === activeIndex);
            });

            bgLayers.forEach((layer, i) => {
                layer.classList.toggle('opacity-100', i === activeIndex);
                layer.classList.toggle('opacity-0', i !== activeIndex);
            });

            dots.forEach((dot, i) => {
                dot.classList.toggle('bg-white', i === activeIndex);
                dot.setAttribute('aria-selected', i === activeIndex ? 'true' : 'false');
            });

            if (!prefersReducedMotion && autoplayTimer) {
                clearTimeout(autoplayTimer);
                autoplayTimer = setTimeout(next, interval);
            }
        };

        const next = () => updateCarousel(activeIndex + 1);
        const prev = () => updateCarousel(activeIndex - 1);

        if (!prefersReducedMotion) {
            autoplayTimer = setTimeout(next, interval);
        }

        prevBtn?.addEventListener('click', prev);
        nextBtn?.addEventListener('click', next);

        dots.forEach((dot) => {
            dot.addEventListener('click', () => updateCarousel(parseInt(dot.dataset.dot, 10)));
        });

        const container = document.getElementById('album-carousel');
        if (container) {
            container.addEventListener('mouseenter', () => {
                if (autoplayTimer) {
                    clearTimeout(autoplayTimer);
                    autoplayTimer = null;
                }
            });
            container.addEventListener('mouseleave', () => {
                if (!prefersReducedMotion && !autoplayTimer) {
                    autoplayTimer = setTimeout(next, interval);
                }
            });
        }
    })();
    </script>
</body>
</html>
