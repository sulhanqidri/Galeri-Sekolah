<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <meta name="description" content="Galeri dokumentasi resmi SMKN 1 Krangkeng. Setiap momen punya cerita.">
    <meta name="theme-color" content="#0D2B1D">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Galeri Sekolah SMKN 1 Krangkeng</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dancing-script:600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --smkn-kretek: #1F5C3D;
            --smkn-kretek-deep: #0D2B1D;
            --smkn-kretek-mid: #2E7D52;
            --smkn-kretek-soft: #E7F4ED;
            --smkn-gold: #F4C84A;
            --smkn-gold-deep: #C99A1B;
            --smkn-cream: #FBF8F0;
        }
        html { scroll-behavior: smooth; }
        body { background: var(--smkn-cream); }
        .font-display { letter-spacing: -0.03em; }
        .font-script { font-family: 'Dancing Script', 'Brush Script MT', cursive; letter-spacing: 0; text-shadow: 0 4px 24px rgba(0, 0, 0, .35); }

        /* Penanda aktif navbar publik bersama di semua halaman. */
        .nav-link { position: relative; }
        .nav-link::after { content: ''; position: absolute; left: 1rem; right: 1rem; bottom: .3rem; height: 2px; background: var(--smkn-gold); transform: scaleX(0); transform-origin: left; transition: transform .25s ease; }
        .nav-link:hover::after, .nav-link[aria-current="page"]::after { transform: scaleX(1); }

        /* Carousel album: desktop = tumpukan fade, mobile/tablet = scroll snap */
        .gallery-slide { transition: opacity .6s ease, transform .6s ease; }
        @media (min-width: 1024px) {
            #album-carousel { position: relative; height: 100%; }
            #album-carousel > .gallery-slide { position: absolute; inset: 0; opacity: 0; transform: scale(.96); pointer-events: none; }
            #album-carousel > .gallery-slide.is-active { opacity: 1; transform: scale(1); pointer-events: auto; }
        }
        @media (max-width: 1023px) {
            #album-carousel { display: flex; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: .5rem; scrollbar-width: none; }
            #album-carousel::-webkit-scrollbar { display: none; }
            #album-carousel > .gallery-slide { flex: 0 0 82%; min-height: 320px; scroll-snap-align: center; position: relative; }
        }

        .dot-pattern {
            background-image: radial-gradient(circle at 1px 1px, rgba(244, 200, 74, .22) 1px, transparent 0);
            background-size: 26px 26px;
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .gallery-slide, .nav-link::after { transition: none; }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased">
    @include('components.public-navbar')

    <main>
        <!-- Hero -->
        <section class="relative isolate overflow-hidden bg-[color:var(--smkn-kretek-deep)] pt-24">
            <div class="absolute inset-0 -z-10">
                @forelse ($featuredAlbums as $index => $album)
                    <div class="hero-bg-layer absolute inset-0 transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}" data-index="{{ $index }}">
                        <img src="{{ route('public.gallery.media.file', [$album->event, $album, $album->media->first(), 'thumbnail']) }}"
                             alt="" aria-hidden="true"
                             class="h-full w-full object-cover">
                    </div>
                @empty
                @endforelse
                {{-- Overlay hijau tua + aksen emas --}}
                <div class="absolute inset-0 {{ count($featuredAlbums) ? 'bg-gradient-to-br from-[color:var(--smkn-kretek-deep)]/95 via-[color:var(--smkn-kretek-deep)]/88 to-[color:var(--smkn-kretek-deep)]/75' : 'bg-gradient-to-br from-[color:var(--smkn-kretek-deep)] via-[color:var(--smkn-kretek)] to-[color:var(--smkn-kretek-deep)]' }}"></div>
                <div class="dot-pattern absolute inset-0 opacity-60"></div>
                <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-[color:var(--smkn-gold)]/15 blur-3xl"></div>
                <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-[color:var(--smkn-gold)]/70 to-transparent"></div>
            </div>

            <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pb-20 pt-10 sm:px-6 sm:pt-14 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:px-8 lg:pb-28 lg:pt-16">
                <div class="min-w-0 max-w-2xl text-white">
                    <span class="inline-flex items-center gap-2 rounded-full border border-[color:var(--smkn-gold)]/40 bg-[color:var(--smkn-gold)]/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[0.2em] text-[color:var(--smkn-gold)]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[color:var(--smkn-gold)]"></span>
                        Dokumentasi resmi sekolah
                    </span>
                    <h1 class="font-script mt-6 text-5xl font-bold leading-[1.1] sm:text-6xl lg:text-7xl">
                        Setiap Momen,<br>
                        Punya <span class="relative inline-block text-[color:var(--smkn-gold)]">Cerita.<svg class="absolute -bottom-2 left-0 h-3 w-full" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9 Q 50 1 100 6 T 198 4" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></span>
                    </h1>
                    <p class="mt-7 max-w-xl text-base leading-7 text-emerald-50/85 sm:text-lg">
                        Mengabadikan setiap perjalanan, kegiatan, prestasi, dan kenangan warga SMKN 1 Krangkeng dalam satu ruang dokumentasi.
                    </p>
                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <a href="#kegiatan" class="group inline-flex items-center gap-2 rounded-full bg-[color:var(--smkn-gold)] px-7 py-3.5 text-sm font-extrabold text-[color:var(--smkn-kretek-deep)] shadow-xl shadow-black/25 transition hover:-translate-y-0.5 hover:bg-white">
                            Jelajahi Galeri
                            <span aria-hidden="true" class="transition group-hover:translate-x-1">→</span>
                        </a>
                        <a href="#tentang" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/5 px-7 py-3.5 text-sm font-bold text-white backdrop-blur transition hover:border-[color:var(--smkn-gold)]/60 hover:bg-white/10">
                            Tentang Kami
                        </a>
                    </div>
                </div>

                <div class="relative min-w-0">
                    <div class="lg:h-[480px]">
                        <div id="album-carousel">
                            @forelse ($featuredAlbums as $index => $album)
                                <article class="gallery-slide {{ $index === 0 ? 'is-active' : '' }} relative flex flex-col justify-end overflow-hidden rounded-[2rem] border border-white/15 bg-[color:var(--smkn-kretek-deep)] p-5 shadow-2xl shadow-black/40 sm:p-8" data-index="{{ $index }}">
                                    <img src="{{ route('public.gallery.media.file', [$album->event, $album, $album->media->first(), 'thumbnail']) }}"
                                         alt="{{ $album->media->first()->caption ?: ($album->media->first()->title ?: 'Dokumentasi kegiatan sekolah') }}"
                                         class="absolute inset-0 h-full w-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[color:var(--smkn-kretek-deep)] via-[color:var(--smkn-kretek-deep)]/40 to-transparent"></div>
                                    <div class="absolute left-0 top-0 h-1.5 w-24 rounded-br-full bg-[color:var(--smkn-gold)]"></div>

                                    <div class="relative flex items-end justify-between gap-4 text-white">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-extrabold uppercase tracking-[0.22em] text-[color:var(--smkn-gold)]">Album terbaru</p>
                                            <p class="mt-2 line-clamp-2 text-xl font-extrabold leading-tight sm:text-2xl">{{ $album->title }}</p>
                                            <p class="mt-1.5 truncate text-sm text-white/75">{{ $album->event->title }}</p>
                                            <p class="text-xs text-white/55">{{ $album->created_at?->format('d M Y') }}</p>
                                        </div>
                                        <p class="hidden shrink-0 text-5xl font-black leading-none tabular-nums text-white/15 sm:block">{{ sprintf('%02d', $index + 1) }}</p>
                                    </div>
                                </article>
                            @empty
                                <div class="flex min-h-[320px] items-center justify-center rounded-[2rem] border border-white/15 bg-white/5 backdrop-blur lg:h-[480px]">
                                    <div class="px-6 text-center text-white">
                                        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-[color:var(--smkn-gold)]/15 text-[color:var(--smkn-gold)]">
                                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-8 8"/></svg>
                                        </div>
                                        <p class="text-lg font-semibold">Belum ada album dipublikasikan</p>
                                        <p class="mt-1 text-sm text-white/60">Album akan tampil setelah memiliki dokumentasi yang disetujui.</p>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    @if (count($featuredAlbums) > 1)
                        <div class="mt-5 flex items-center justify-between">
                            <div id="carousel-dots" class="flex gap-2">
                                @foreach ($featuredAlbums as $index => $album)
                                    <button type="button" data-dot="{{ $index }}" class="h-2.5 rounded-full transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--smkn-gold)] {{ $index === 0 ? 'w-8 bg-[color:var(--smkn-gold)]' : 'w-2.5 bg-white/40 hover:bg-white' }}" aria-label="Pilih album {{ $index + 1 }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}"></button>
                                @endforeach
                            </div>
                            <div class="flex gap-2">
                                <button type="button" id="prev-btn" class="flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-white/5 text-white backdrop-blur transition hover:border-[color:var(--smkn-gold)] hover:bg-[color:var(--smkn-gold)] hover:text-[color:var(--smkn-kretek-deep)]" aria-label="Album sebelumnya">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                                </button>
                                <button type="button" id="next-btn" class="flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-white/5 text-white backdrop-blur transition hover:border-[color:var(--smkn-gold)] hover:bg-[color:var(--smkn-gold)] hover:text-[color:var(--smkn-kretek-deep)]" aria-label="Album berikutnya">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Kegiatan Terbaru -->
        <section id="kegiatan" class="scroll-mt-20 py-16 sm:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="flex items-center gap-3 text-[11px] font-extrabold uppercase tracking-[0.22em] text-[color:var(--smkn-kretek)]">
                            <span class="h-0.5 w-8 rounded bg-[color:var(--smkn-gold)]"></span>
                            Arsip sekolah
                        </p>
                        <h2 class="font-display mt-3 text-3xl font-black text-[color:var(--smkn-kretek-deep)] sm:text-4xl">Kegiatan Terbaru</h2>
                        <p class="mt-2 text-sm text-slate-500 sm:text-base">Dokumentasi kegiatan yang telah dipublikasikan.</p>
                    </div>
                    <span class="rounded-full border border-[color:var(--smkn-gold)]/60 bg-[color:var(--smkn-gold)]/15 px-4 py-2 text-xs font-bold text-[color:var(--smkn-kretek-deep)]">{{ count($recentEvents) }} kegiatan</span>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($recentEvents as $event)
                        @php
                            $coverAlbum = $event->albums->first(fn ($album) => $album->media->isNotEmpty());
                            $coverMedia = $coverAlbum?->media->first();
                        @endphp
                        <article class="group flex min-w-0 flex-col overflow-hidden rounded-[1.75rem] border border-[color:var(--smkn-kretek)]/10 bg-white shadow-sm shadow-[color:var(--smkn-kretek-deep)]/5 transition duration-300 hover:-translate-y-1.5 hover:border-[color:var(--smkn-gold)]/70 hover:shadow-xl hover:shadow-[color:var(--smkn-kretek-deep)]/15">
                            <a href="{{ route('public.gallery.event', $event) }}" class="relative block aspect-[16/10] overflow-hidden bg-[color:var(--smkn-kretek-soft)]">
                                @if ($coverMedia)
                                    <img src="{{ route('public.gallery.media.file', [$event, $coverAlbum, $coverMedia, 'thumbnail']) }}"
                                         alt="{{ $coverMedia->caption ?: ($coverMedia->title ?: 'Dokumentasi '.$event->title) }}"
                                         loading="lazy"
                                         class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                                @else
                                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_75%_25%,_rgba(244,200,74,.35),_transparent_35%),linear-gradient(135deg,#E7F4ED,#bfe3cf)]"></div>
                                    <span class="absolute bottom-3 left-5 text-7xl font-black tracking-tighter text-[color:var(--smkn-kretek)]/15">GS</span>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-[color:var(--smkn-kretek-deep)]/85 via-[color:var(--smkn-kretek-deep)]/10 to-transparent"></div>
                                <div class="absolute inset-x-4 top-4 flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-[color:var(--smkn-gold)] px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-[color:var(--smkn-kretek-deep)] shadow-sm">Publik</span>
                                    <span class="rounded-full bg-[color:var(--smkn-kretek-deep)]/55 px-3 py-1.5 text-[10px] font-semibold text-white backdrop-blur">{{ $event->status === 'open' ? 'Sedang dibuka' : 'Arsip kegiatan' }}</span>
                                </div>
                                <div class="absolute inset-x-5 bottom-5">
                                    <p class="text-xs font-semibold text-[color:var(--smkn-gold)]">{{ $event->starts_at?->format('d M Y') ?? 'Dokumentasi sekolah' }}</p>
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
                                <a href="{{ route('public.gallery.event', $event) }}" class="mt-4 inline-flex items-center justify-between rounded-xl bg-[color:var(--smkn-kretek)] px-4 py-3 text-sm font-bold text-white transition hover:bg-[color:var(--smkn-kretek-deep)]">
                                    Lihat kegiatan
                                    <span aria-hidden="true" class="text-lg leading-none text-[color:var(--smkn-gold)] transition group-hover:translate-x-1">→</span>
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full rounded-[1.75rem] border border-dashed border-[color:var(--smkn-kretek)]/30 bg-white px-6 py-16 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[color:var(--smkn-kretek-soft)] text-2xl text-[color:var(--smkn-kretek)]">◎</div>
                            <h3 class="mt-5 text-lg font-bold text-slate-900">Belum ada kegiatan publik</h3>
                            <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                                Kegiatan akan tampil di sini setelah diatur menjadi Publik dan memiliki foto atau video yang telah disetujui serta dipublikasikan.
                            </p>
                        </div>
                    @endforelse
                </div>

                @if (config('events.enabled'))
                    <div class="mt-10 text-center">
                        <a href="{{ route('public.gallery.index') }}" class="inline-flex items-center gap-2 rounded-full border-2 border-[color:var(--smkn-kretek)] px-7 py-3 text-sm font-bold text-[color:var(--smkn-kretek)] transition hover:bg-[color:var(--smkn-kretek)] hover:text-white">
                            Lihat semua kegiatan <span aria-hidden="true">→</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <!-- Tentang Galeri -->
        <section id="tentang" class="relative isolate scroll-mt-20 overflow-hidden bg-[color:var(--smkn-kretek-deep)] py-16 text-white sm:py-24">
            <div class="dot-pattern absolute inset-0 -z-10 opacity-50"></div>
            <div class="absolute -bottom-32 -left-24 -z-10 h-96 w-96 rounded-full bg-[color:var(--smkn-gold)]/10 blur-3xl"></div>
            <div class="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
                <span class="inline-flex items-center gap-2 rounded-full border border-[color:var(--smkn-gold)]/40 bg-[color:var(--smkn-gold)]/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[0.2em] text-[color:var(--smkn-gold)]">
                    Tentang Galeri
                </span>
                <h2 class="font-script mt-6 text-5xl font-bold leading-[1.15] sm:text-6xl lg:text-7xl">Setiap Momen,<br> Punya <span class="text-[color:var(--smkn-gold)]">Cerita.</span></h2>
                <div class="mx-auto mt-6 h-1 w-16 rounded-full bg-[color:var(--smkn-gold)]"></div>
                <p class="mt-8 text-base leading-8 text-emerald-50/85">
                    Galeri Sekolah SMKN 1 Krangkeng adalah ruang dokumentasi digital yang mengabadikan setiap perjalanan, kegiatan, prestasi, dan kenangan warga sekolah. Semua dokumentasi diproses, ditinjau, dan dipublikasikan dengan standar kualitas tinggi agar dapat dinikmati oleh publik secara luas.
                </p>
                <p class="mt-4 text-base leading-8 text-emerald-50/70">
                    Kami percaya bahwa setiap momen berharga layak untuk diingat dan dibagikan. Melalui galeri ini, kami berkomitmen menjaga integritas dokumentasi sekolah dengan proses editorial yang ketat dan penuh tanggung jawab.
                </p>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-[color:var(--smkn-kretek-deep)] pb-10 pt-2 text-center">
        <div class="mx-auto max-w-7xl border-t border-[color:var(--smkn-gold)]/25 px-4 pt-8 sm:px-6 lg:px-8">
            <p class="text-sm font-bold text-white">Galeri Sekolah · <span class="text-[color:var(--smkn-gold)]">SMKN 1 Krangkeng</span></p>
            <p class="mt-1 text-xs text-white/55">Dokumentasi kegiatan dan karya warga sekolah</p>
            <p class="mt-4 text-xs text-white/35">© {{ date('Y') }} SMKN 1 Krangkeng. All rights reserved.</p>
        </div>
    </footer>

    <script>
    (function () {
        'use strict';

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const container = document.getElementById('album-carousel');
        const cards = Array.from(document.querySelectorAll('#album-carousel > .gallery-slide'));
        const bgLayers = Array.from(document.querySelectorAll('.hero-bg-layer'));
        const dots = Array.from(document.querySelectorAll('#carousel-dots button'));
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');

        if (!cards.length) return;

        const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;
        const interval = 5000;
        let activeIndex = 0;
        let autoplayTimer = null;

        const schedule = () => {
            clearTimeout(autoplayTimer);
            if (!prefersReducedMotion && cards.length > 1) {
                autoplayTimer = setTimeout(() => go(activeIndex + 1), interval);
            }
        };

        const go = (index, fromScroll = false) => {
            activeIndex = (index + cards.length) % cards.length;

            cards.forEach((card, i) => card.classList.toggle('is-active', i === activeIndex));

            bgLayers.forEach((layer, i) => {
                layer.classList.toggle('opacity-100', i === activeIndex);
                layer.classList.toggle('opacity-0', i !== activeIndex);
            });

            dots.forEach((dot, i) => {
                const on = i === activeIndex;
                dot.classList.toggle('w-8', on);
                dot.classList.toggle('bg-[color:var(--smkn-gold)]', on);
                dot.classList.toggle('w-2.5', !on);
                dot.classList.toggle('bg-white/40', !on);
                dot.setAttribute('aria-selected', on ? 'true' : 'false');
            });

            // Mobile/tablet: geser carousel ke kartu aktif
            if (!isDesktop() && !fromScroll) {
                const card = cards[activeIndex];
                container.scrollTo({
                    left: card.offsetLeft - (container.clientWidth - card.clientWidth) / 2,
                    behavior: prefersReducedMotion ? 'auto' : 'smooth',
                });
            }

            schedule();
        };

        prevBtn?.addEventListener('click', () => go(activeIndex - 1));
        nextBtn?.addEventListener('click', () => go(activeIndex + 1));
        dots.forEach((dot) => dot.addEventListener('click', () => go(parseInt(dot.dataset.dot, 10))));

        // Sinkronkan indikator saat pengguna menggeser manual di mobile
        let scrollTimer = null;
        container.addEventListener('scroll', () => {
            if (isDesktop()) return;
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(() => {
                const center = container.scrollLeft + container.clientWidth / 2;
                let nearest = 0, best = Infinity;
                cards.forEach((card, i) => {
                    const d = Math.abs(card.offsetLeft + card.clientWidth / 2 - center);
                    if (d < best) { best = d; nearest = i; }
                });
                if (nearest !== activeIndex) go(nearest, true);
            }, 120);
        }, { passive: true });

        // Jeda autoplay saat hover/fokus
        ['mouseenter', 'focusin', 'touchstart'].forEach((ev) => container.addEventListener(ev, () => clearTimeout(autoplayTimer), { passive: true }));
        ['mouseleave', 'focusout'].forEach((ev) => container.addEventListener(ev, schedule));

        schedule();
    })();
    </script>
</body>
</html>
