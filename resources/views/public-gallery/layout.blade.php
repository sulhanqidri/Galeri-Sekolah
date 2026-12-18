<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <meta name="description" content="@yield('meta-description', 'Galeri dokumentasi resmi SMKN 1 Krangkeng.')">
    <meta name="theme-color" content="#0D2B1D">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('page-title', 'Galeri Publik') · Galeri Sekolah SMKN 1 Krangkeng</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --smkn-kretek: #1F5C3D;
            --smkn-kretek-deep: #0D2B1D;
            --smkn-kretek-mid: #2E7D52;
            --smkn-kretek-soft: #E7F4ED;
            --smkn-gold: #F4C84A;
            --smkn-gold-deep: #C99A1B;
            --smkn-cream: #F7F6F0;
            --gallery-ink: #202821;
            --gallery-muted: #737a73;
            --gallery-line: #e4e3da;
            --gallery-card: #fff;
        }
        html { scroll-behavior: smooth; }
        body {
            background: var(--smkn-cream);
            color: var(--gallery-ink);
            font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif;
        }
        .gallery-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            color: var(--smkn-kretek);
            font-size: .66rem;
            font-weight: 800;
            letter-spacing: .16em;
            line-height: 1.25;
            text-transform: uppercase;
        }
        .gallery-eyebrow::before {
            content: '';
            display: block;
            width: 1.35rem;
            height: 2px;
            background: var(--smkn-gold-deep);
        }
        .gallery-heading {
            color: var(--smkn-kretek-deep);
            font-size: clamp(1.65rem, 3vw, 2.25rem);
            font-weight: 800;
            letter-spacing: -.045em;
            line-height: 1.12;
        }
        .gallery-muted { color: var(--gallery-muted); }
        .gallery-lightbox-stage {
            position: relative;
            display: flex;
            flex: 1 1 0%;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 0;
            overflow: hidden;
        }
        .gallery-lightbox-stage [data-gallery-image] {
            display: block;
            width: auto;
            height: auto;
            max-width: calc(100vw - 5.5rem);
            max-height: 100%;
            object-fit: contain;
        }
        @media (min-width: 640px) {
            .gallery-lightbox-stage [data-gallery-image] {
                max-width: calc(100vw - 10rem);
            }
        }
        .gallery-line { border-color: var(--gallery-line); }
        .gallery-photo {
            position: relative;
            display: block;
            overflow: hidden;
            background: #e3e9df;
        }
        .gallery-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .55s cubic-bezier(.2, .75, .25, 1);
        }
        .gallery-photo:hover img { transform: scale(1.045); }
        .gallery-photo:focus-visible,
        .gallery-text-link:focus-visible {
            outline: 3px solid var(--smkn-gold);
            outline-offset: 3px;
        }
        .gallery-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--gallery-line);
            border-radius: 1rem;
            background: var(--gallery-card);
            transition: border-color .25s ease, box-shadow .25s ease, transform .25s ease;
        }
        .gallery-card:hover {
            transform: translateY(-3px);
            border-color: rgba(31, 92, 61, .28);
            box-shadow: 0 14px 32px rgba(13, 43, 29, .08);
        }
        .gallery-pill {
            display: inline-flex;
            align-items: center;
            border: 1px solid rgba(31, 92, 61, .14);
            border-radius: 999px;
            background: rgba(255,255,255,.82);
            padding: .42rem .72rem;
            color: var(--smkn-kretek-deep);
            font-size: .65rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .gallery-pagination nav { display: flex; justify-content: center; }
        .gallery-pagination nav > div:first-child { display: none; }
        .gallery-pagination nav > div:last-child { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
        .gallery-pagination a,
        .gallery-pagination span[aria-current],
        .gallery-pagination span[aria-disabled] {
            display: inline-flex;
            min-width: 2.45rem;
            min-height: 2.45rem;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--gallery-line);
            border-radius: .75rem;
            background: white;
            padding: .4rem .72rem;
            color: var(--smkn-kretek-deep);
            font-size: .8rem;
            font-weight: 700;
        }
        .gallery-pagination span[aria-current] {
            border-color: var(--smkn-kretek);
            background: var(--smkn-kretek);
            color: white;
        }
        .gallery-pagination a:hover { border-color: var(--smkn-gold-deep); background: #fff9e7; }
        .nav-link { position: relative; }
        .nav-link::after {
            content: '';
            position: absolute;
            left: 1rem;
            right: 1rem;
            bottom: .3rem;
            height: 2px;
            background: var(--smkn-gold);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform .25s ease;
        }
        .nav-link:hover::after,
        .nav-link[aria-current="page"]::after { transform: scaleX(1); }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .nav-link::after, .gallery-photo img, .gallery-card { transition: none !important; }
            .gallery-card:hover { transform: none; }
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    <div class="flex min-h-screen flex-col">
        @include('components.public-navbar')
        <main class="mx-auto w-full max-w-7xl flex-1 space-y-10 px-4 py-7 sm:px-6 sm:py-9 lg:px-8 lg:py-10">
            @if (session('status'))
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif
            @yield('content')
        </main>
        <footer class="mt-10 bg-[color:var(--smkn-kretek-deep)] pb-8 pt-7 text-center">
            <div class="mx-auto max-w-7xl border-t border-[color:var(--smkn-gold)]/20 px-4 pt-6 sm:px-6 lg:px-8">
                <p class="text-sm font-bold text-white">Galeri Sekolah · <span class="text-[color:var(--smkn-gold)]">SMKN 1 Krangkeng</span></p>
                <p class="mt-1 text-xs text-white/55">Dokumentasi kegiatan dan karya warga sekolah</p>
                <p class="mt-3 text-[11px] text-white/35">© {{ date('Y') }} SMKN 1 Krangkeng. All rights reserved.</p>
            </div>
        </footer>
    </div>
</body>
</html>