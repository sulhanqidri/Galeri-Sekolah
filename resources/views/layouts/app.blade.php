<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0D2B1D">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('page-title', 'Dashboard') · {{ config('app.name', 'Galeri Sekolah') }}</title>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --school-green: #1F5C3D;
            --school-green-soft: #E7F4ED;
            --school-gold: #F4C84A;
            --school-gold-soft: #FFF7DC;
            --school-green-deep: #0D2B1D;
            --school-crest-gray: #A6A6A8;
            --school-ink: #292D29;
            --school-muted: #777C75;
            --school-line: #E7EAE5;
            --school-paper: #FFFFFF;
        }

        body {
            background: var(--school-paper);
            color: var(--school-ink);
        }

        .app-sidebar {
            background: #fff;
            border-right: 1px solid var(--school-line);
        }

        .app-sidebar > div:first-child {
            position: relative;
        }

        .app-sidebar > div:first-child::after {
            position: absolute;
            right: 1.25rem;
            bottom: -1px;
            left: 1.25rem;
            height: 2px;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--school-green) 0 58%, var(--school-gold) 58% 100%);
            content: "";
        }

        .app-brand-mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.55rem;
            height: 2.55rem;
            border: 1px solid #DCE9DE;
            border-radius: .75rem;
            background: #FFFFFF;
            color: var(--school-green);
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .04em;
        }

        .app-nav-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            min-height: 2.65rem;
            border-radius: .55rem;
            padding: .62rem .75rem;
            color: #626860;
            font-size: .85rem;
            font-weight: 500;
            transition: background .15s ease, color .15s ease;
        }

        .app-nav-link:hover {
            background: #F5F8F5;
            color: var(--school-green);
        }

        .app-nav-link.is-active {
            background: var(--school-green-soft);
            color: var(--school-green);
            font-weight: 650;
            box-shadow: inset 0 0 0 1px rgba(31, 92, 61, .05);
        }

        .app-nav-link.is-active::before {
            width: 3px;
            height: 1.2rem;
            margin-left: -.75rem;
            margin-right: calc(.75rem - 3px);
            border-radius: 0 3px 3px 0;
            background: var(--school-green);
            content: "";
        }

        .app-nav-link svg {
            width: 1.05rem;
            height: 1.05rem;
            flex: none;
            opacity: .85;
        }

        .app-nav-sub {
            display: flex;
            align-items: center;
            gap: .55rem;
            margin: .1rem 0 .1rem 2.35rem;
            border-radius: .5rem;
            padding: .5rem .65rem;
            color: #777C75;
            font-size: .76rem;
            font-weight: 500;
        }

        .app-nav-sub:hover,
        .app-nav-sub.is-active {
            background: #F5F8F5;
            color: var(--school-green);
        }

        .app-topbar {
            border-bottom: 1px solid var(--school-line);
            background: rgba(255,255,255,.98);
            box-shadow: inset 0 -2px 0 rgba(244, 200, 74, .36);
        }

        .app-mobile-menu {
            border: 1px solid var(--school-line);
            background: #fff;
            box-shadow: 0 18px 42px rgba(20, 48, 31, .18);
            transform-origin: top left;
        }

        .app-account-menu-panel {
            transform-origin: top right;
            box-shadow: 0 18px 42px rgba(20, 48, 31, .18);
        }

        details[data-header-menu="navigation"][open] > .app-mobile-menu {
            animation: app-nav-menu-in .28s cubic-bezier(.2, .85, .25, 1) both;
        }

        details[data-header-menu="account"][open] > .app-account-menu-panel {
            animation: app-profile-menu-in .26s cubic-bezier(.2, .85, .25, 1) both;
        }

        details[data-header-menu="navigation"].is-closing > .app-mobile-menu {
            animation: app-nav-menu-out .16s ease-in both;
            pointer-events: none;
        }

        details[data-header-menu="account"].is-closing > .app-account-menu-panel {
            animation: app-profile-menu-out .16s ease-in both;
            pointer-events: none;
        }

        .app-account-menu-panel > div,
        .app-account-menu-panel > a,
        .app-account-menu-panel > form {
            animation: app-profile-item-in .24s ease-out both;
        }

        .app-account-menu-panel > a { animation-delay: .035s; }
        .app-account-menu-panel > form { animation-delay: .07s; }

        .app-mobile-menu > a {
            animation: app-nav-item-in .24s ease-out both;
        }

        .app-mobile-menu > a:nth-child(1) { animation-delay: .025s; }
        .app-mobile-menu > a:nth-child(2) { animation-delay: .05s; }
        .app-mobile-menu > a:nth-child(3) { animation-delay: .075s; }
        .app-mobile-menu > a:nth-child(4) { animation-delay: .1s; }
        .app-mobile-menu > a:nth-child(5) { animation-delay: .125s; }

        .app-mobile-menu > a,
        .app-account-menu-panel a,
        .app-account-menu-panel button {
            transition: background-color .18s ease, color .18s ease, transform .18s ease;
        }

        .app-mobile-menu > a:active,
        .app-account-menu-panel a:active,
        .app-account-menu-panel button:active {
            transform: scale(.985);
        }

        .app-mobile-menu-trigger svg {
            transition: transform .24s cubic-bezier(.2, .8, .2, 1);
        }

        details[data-header-menu="navigation"][open] > .app-mobile-menu-trigger {
            border-color: #B9CEBF;
            background: #F3F8F4;
            box-shadow: 0 5px 14px rgba(31, 92, 61, .12);
        }

        details[data-header-menu="navigation"][open] > .app-mobile-menu-trigger svg {
            transform: rotate(90deg);
        }

        .app-account-chevron {
            transition: transform .22s cubic-bezier(.2, .8, .2, 1);
        }

        details[data-header-menu="account"][open] > summary {
            background: #F3F8F4;
            box-shadow: 0 0 0 2px rgba(31, 92, 61, .08);
        }

        .app-account-menu-panel {
            transform-origin: top right;
        }

        @keyframes app-nav-menu-in {
            0% { opacity: 0; transform: translate3d(-.45rem, .55rem, 0) scale(.965); }
            72% { opacity: 1; transform: translate3d(0, -.04rem, 0) scale(1.008); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
        }

        @keyframes app-profile-menu-in {
            0% { opacity: 0; transform: translate3d(.45rem, .45rem, 0) scale(.97); }
            75% { opacity: 1; transform: translate3d(0, -.03rem, 0) scale(1.006); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
        }

        @keyframes app-nav-item-in {
            from { opacity: 0; transform: translateX(-.35rem); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes app-profile-item-in {
            from { opacity: 0; transform: translateY(-.2rem); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes app-nav-menu-out {
            from { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
            to { opacity: 0; transform: translate3d(-.25rem, .35rem, 0) scale(.975); }
        }

        @keyframes app-profile-menu-out {
            from { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
            to { opacity: 0; transform: translate3d(.25rem, .3rem, 0) scale(.975); }
        }

        @media (prefers-reduced-motion: reduce) {
            .app-mobile-menu,
            .app-account-menu-panel,
            .app-mobile-menu > a,
            .app-mobile-menu-trigger svg,
            .app-account-chevron {
                animation: none !important;
                transition: none !important;
            }
        }

        .app-main-card {
            border: 1px solid var(--school-line);
            background: #fff;
        }

        .app-link {
            color: var(--school-green);
        }

        .app-link:hover {
            color: #143E2A;
        }

        .app-account-menu > summary {
            list-style: none;
        }

        .app-account-menu > summary::-webkit-details-marker {
            display: none;
        }

        .app-account-menu[open] .app-account-chevron {
            transform: rotate(180deg);
        }

        .app-account-menu-panel {
            transform-origin: top right;
        }

        /* ===== Komponen UI bersama (dipakai halaman akun & administrasi) ===== */
        .ui-card { border: 1px solid #E4E8E3; border-radius: .75rem; background: #fff; }
        .ui-card--green { border-top: 3px solid var(--school-green); }
        .ui-card--gold { border-top: 3px solid var(--school-gold); }
        .ui-card--gray { border-top: 3px solid var(--school-crest-gray); }

        .ui-kicker { font-size: 10px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--school-green); }
        .ui-title { display: inline-block; border-bottom: 2px solid var(--school-gold); padding-bottom: .25rem; font-size: 1.5rem; font-weight: 600; line-height: 1.25; letter-spacing: -.01em; color: #303832; }
        .ui-heading { display: flex; align-items: center; gap: .5rem; font-size: .875rem; font-weight: 600; color: #303832; }
        .ui-heading::before { width: .25rem; height: .75rem; border-radius: 999px; background: var(--school-green); content: ""; }
        .ui-heading--gold::before { background: var(--school-gold); }
        .ui-sub { margin-top: .25rem; font-size: .75rem; line-height: 1.25rem; color: #858D86; }

        .ui-breadcrumb { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; font-size: .72rem; font-weight: 500; color: #9AA19B; }
        .ui-breadcrumb a:hover { color: var(--school-green); }
        .ui-breadcrumb [aria-current] { color: #5B635C; }

        .ui-label { display: block; margin-bottom: .4rem; font-size: .78rem; font-weight: 600; color: #4B544C; }
        .ui-input { width: 100%; border: 1px solid #D5DBD6; border-radius: .55rem; background: #fff; padding: .65rem .85rem; font-size: .85rem; color: #303832; outline: none; transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease; }
        .ui-input::placeholder { color: #9AA19B; }
        .ui-input:focus { border-color: var(--school-green); box-shadow: 0 0 0 3px rgba(31, 92, 61, .13); }
        .ui-input--soft { border-color: #E4E8E3; background: #F7F9F7; }
        .ui-input--soft:focus { background: #fff; }
        .ui-static { border: 1px solid #E4E8E3; border-radius: .55rem; background: #F7F9F7; padding: .65rem .85rem; font-size: .85rem; color: #4B544C; }
        .ui-hint { margin-top: .4rem; font-size: .72rem; line-height: 1.1rem; color: #9AA19B; }
        .ui-error { margin-top: .4rem; font-size: .75rem; color: #B4232C; }
        .ui-file { display: block; width: 100%; border: 1px dashed #B9CEBF; border-radius: .6rem; background: #F7FAF7; font-size: .85rem; color: #4B544C; }
        .ui-file::file-selector-button { margin-right: 1rem; border: 0; border-right: 1px solid #DCE7DD; background: var(--school-green-soft); padding: .75rem 1rem; font-size: .8rem; font-weight: 600; color: var(--school-green); cursor: pointer; }
        .ui-file:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(31, 92, 61, .13); }

        .ui-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border: 1px solid transparent; border-radius: .55rem; padding: .62rem 1rem; font-size: .82rem; font-weight: 600; line-height: 1.2; cursor: pointer; transition: background-color .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease; }
        .ui-btn:focus-visible { outline: 2px solid var(--school-gold); outline-offset: 2px; }
        .ui-btn:disabled { cursor: wait; opacity: .6; }
        .ui-btn svg { width: 1rem; height: 1rem; flex: none; }
        .ui-btn--primary { background: var(--school-green); color: #fff; }
        .ui-btn--primary:hover { background: #143E2A; }
        .ui-btn--gold { background: var(--school-gold); color: var(--school-green-deep); }
        .ui-btn--gold:hover { background: #EDBB2F; }
        .ui-btn--outline { border-color: #D5DBD6; background: #fff; color: #3F4A41; }
        .ui-btn--outline:hover { border-color: #B9CEBF; background: #F5F8F5; color: var(--school-green); }
        .ui-btn--danger { border-color: #F1C9CC; background: #fff; color: #B4232C; }
        .ui-btn--danger:hover { background: #FEF2F2; }
        .ui-btn--sm { padding: .45rem .75rem; font-size: .75rem; }

        .ui-badge { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .22rem .65rem; font-size: .72rem; font-weight: 600; white-space: nowrap; }
        .ui-badge i { width: .4rem; height: .4rem; border-radius: 999px; background: currentColor; }
        .ui-badge--active { background: #E7F4ED; color: #1F5C3D; }
        .ui-badge--pending { background: #FFF5D5; color: #8E6B0B; }
        .ui-badge--suspended { background: #FDEBDD; color: #A4500F; }
        .ui-badge--disabled { background: #FCE8EA; color: #A8232F; }
        .ui-badge--muted { background: #F1F2EF; color: #626860; }
        .ui-chip { display: inline-flex; align-items: center; border-radius: .4rem; background: #F1F4F1; padding: .2rem .55rem; font-size: .72rem; font-weight: 600; color: #4B5A4F; }
        .ui-chip--green { background: var(--school-green-soft); color: var(--school-green); }

        .ui-avatar { display: inline-flex; flex: none; align-items: center; justify-content: center; border: 1px solid #DCE9DE; border-radius: 999px; background: var(--school-green-soft); font-weight: 700; color: var(--school-green); }

        .ui-tile { border-radius: .6rem; background: #F7F9F7; padding: .9rem 1rem; }
        .ui-tile dt, .ui-tile .ui-tile-label { font-size: .7rem; font-weight: 500; color: #858D86; }
        .ui-tile dd, .ui-tile .ui-tile-value { margin-top: .4rem; font-size: .85rem; font-weight: 600; color: #303832; }

        .ui-callout { border: 1px solid #F0DE9C; border-left: 3px solid var(--school-gold); border-radius: .6rem; background: #FFFAE8; padding: 1rem 1.1rem; color: #6D5409; }
        .ui-callout--green { border-color: #DCE7DD; border-left-color: var(--school-green); background: #F3F8F4; color: #2B5B40; }

        .ui-table { width: 100%; border-collapse: collapse; text-align: left; font-size: .85rem; }
        .ui-table thead th { background: #F7F9F7; padding: .8rem 1.25rem; font-size: 10px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #7A827B; border-bottom: 1px solid #E4E8E3; }
        .ui-table tbody td { padding: .9rem 1.25rem; border-bottom: 1px solid #EEF1ED; vertical-align: middle; }
        .ui-table tbody tr:last-child td { border-bottom: 0; }
        .ui-table tbody tr:hover { background: #FAFCFA; }

        .ui-step { display: inline-flex; height: 1.6rem; width: 1.6rem; flex: none; align-items: center; justify-content: center; border-radius: 999px; background: var(--school-green); font-size: .75rem; font-weight: 700; color: #fff; }

        .ui-timeline > li { position: relative; padding-left: 1.4rem; padding-bottom: 1.1rem; }
        .ui-timeline > li:last-child { padding-bottom: 0; }
        .ui-timeline > li::before { position: absolute; left: .32rem; top: .5rem; bottom: -.1rem; width: 1px; background: #E4E8E3; content: ""; }
        .ui-timeline > li:last-child::before { display: none; }
        .ui-timeline > li::after { position: absolute; left: 0; top: .3rem; height: .7rem; width: .7rem; border: 2px solid #fff; border-radius: 999px; background: var(--school-green); box-shadow: 0 0 0 1px #CFE0D4; content: ""; }
        .ui-timeline--gold > li::after { background: var(--school-gold); box-shadow: 0 0 0 1px #EBD890; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body class="min-h-screen antialiased">
@php
    $layoutUser = auth()->user();
    $layoutRoles = $layoutUser->getRoleNames()->map(
        fn ($role) => \Illuminate\Support\Str::headline($role)
    );
    $layoutCanSeeEvents = config('events.enabled')
        && ($layoutUser->can('events.create') || $layoutUser->hasAnyRole(['teacher', 'student']));
@endphp

<div class="min-h-screen">
    <aside class="app-sidebar fixed inset-y-0 left-0 z-30 hidden w-64 flex-col lg:flex">
        <div class="border-b border-[#E7E8E2] px-5 py-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/crest-smkn1-krangkeng.webp') }}" alt="Lambang SMKN 1 Krangkeng" width="48" height="52" decoding="async" class="h-12 w-12 shrink-0 object-contain">
                <span class="min-w-0">
                    <span class="block truncate text-[12px] font-bold tracking-[.08em] text-[#303630]">GALERI SEKOLAH</span>
                    <span class="mt-1 block text-[11px] text-[#878C84]">SMKN 1 Krangkeng</span>
                </span>
            </a>
        </div>

        <div class="px-3 pt-6">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[.15em] text-[#A0A49D]">Menu</p>
            <nav class="mt-2 space-y-1" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}"
                   @if (request()->routeIs('dashboard')) aria-current="page" @endif
                   class="app-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg>
                    Dashboard
                </a>

                @if (config('events.enabled'))
                    <a href="{{ route('public.gallery.index') }}" class="app-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                        Galeri publik
                    </a>
                @endif

                @if ($layoutCanSeeEvents)
                    <a href="{{ route('events.index') }}"
                       @if (request()->routeIs('events.*')) aria-current="page" @endif
                       class="app-nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="17" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Kegiatan
                    </a>
                @endif

                @can('live.manage')
                    <a href="{{ route('live.operator') }}"
                       @if (request()->routeIs('live.operator')) aria-current="page" @endif
                       class="app-nav-link {{ request()->routeIs('live.operator') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2.5"/><path stroke-linecap="round" d="M5.8 5.8 4.2 4.2M18.2 5.8l1.6-1.6"/></svg>
                        Live Streaming
                    </a>
                @endcan

                @can('users.view')
                    <a href="{{ route('admin.accounts.index') }}"
                       @if (request()->routeIs('admin.accounts.*')) aria-current="page" @endif
                       class="app-nav-link {{ request()->routeIs('admin.accounts.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M20 8v6m3-3h-6"/></svg>
                        Manajemen akun
                    </a>
                    @can('users.create')
                        <a href="{{ route('admin.accounts.import') }}"
                           @if (request()->routeIs('admin.accounts.import')) aria-current="page" @endif
                           class="app-nav-sub {{ request()->routeIs('admin.accounts.import') ? 'is-active' : '' }}">
                            Import akun
                        </a>
                    @endcan
                @endcan

                @can('storage.usage.view')
                    <a href="{{ route('admin.storage.index') }}"
                       @if (request()->routeIs('admin.storage.*')) aria-current="page" @endif
                       class="app-nav-link {{ request()->routeIs('admin.storage.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M6 16V9m4 7V5m4 11v-4m4 4V7"/></svg>
                        Penggunaan Storage
                    </a>
                @endcan
            </nav>

            <p class="mt-7 px-3 text-[10px] font-bold uppercase tracking-[.15em] text-[#A0A49D]">Akun</p>
            <nav class="mt-2 space-y-1" aria-label="Pengaturan akun">
                <a href="{{ route('profile.edit') }}"
                   @if (request()->routeIs('profile.*')) aria-current="page" @endif
                   class="app-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg>
                    Profil saya
                </a>
            </nav>
        </div>

        <div class="mt-auto border-t border-[#E7E8E2] p-4">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#DADDD9] bg-[#F1F2EF] text-sm font-bold text-[#1F5C3D]">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($layoutUser->name, 0, 1)) }}
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold text-[#363B35]">{{ $layoutUser->name }}</span>
                    <span class="mt-0.5 block truncate text-[11px] text-[#858A82]">{{ '@'.$layoutUser->username }}</span>
                </span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1">
                @forelse ($layoutRoles as $role)
                    <span class="text-[10px] text-[#777C75]">{{ $role }}@if (!$loop->last),@endif</span>
                @empty
                    <span class="text-[10px] text-[#858A82]">Belum ada role</span>
                @endforelse
            </div>
        </div>
    </aside>

    <div class="min-h-screen min-w-0 lg:pl-64">
        <header class="app-topbar sticky top-0 z-20">
            <div class="mx-auto flex max-w-screen-2xl items-center gap-3 px-3 py-2.5 sm:gap-4 sm:px-6 sm:py-3.5 lg:px-8">
                <details class="relative z-30 shrink-0 lg:hidden" data-header-menu="navigation" name="app-header-menus">
                        <summary class="app-mobile-menu-trigger flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl border border-[#E1E8E1] bg-white text-[#1F5C3D] shadow-sm transition duration-200 hover:border-[#B9CEBF] hover:bg-[#F5F8F5] active:scale-[.97] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F4C84A]" aria-label="Buka menu navigasi" aria-controls="app-mobile-navigation" aria-expanded="false">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </summary>
                        <nav id="app-mobile-navigation" class="app-mobile-menu absolute left-0 top-full z-50 mt-3 flex w-64 max-w-[calc(100vw-1.5rem)] flex-col gap-1 rounded-2xl p-2.5" aria-label="Navigasi mobile">
                            <a href="{{ route('dashboard') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm {{ request()->routeIs('dashboard') ? 'bg-[#E7F4ED] font-semibold text-[#1F5C3D]' : 'text-[#626860] hover:bg-[#F5F8F5]' }}">Dashboard</a>
                            @if (config('events.enabled'))
                                <a href="{{ route('public.gallery.index') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm text-[#626860] hover:bg-[#F5F8F5]">Galeri publik</a>
                            @endif
                            @if ($layoutCanSeeEvents)
                                <a href="{{ route('events.index') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm {{ request()->routeIs('events.*') ? 'bg-[#E7F4ED] font-semibold text-[#1F5C3D]' : 'text-[#626860] hover:bg-[#F5F8F5]' }}">Kegiatan</a>
                            @endif
                            @can('live.manage')
                                <a href="{{ route('live.operator') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm {{ request()->routeIs('live.operator') ? 'bg-[#E7F4ED] font-semibold text-[#1F5C3D]' : 'text-[#626860] hover:bg-[#F5F8F5]' }}">Live Streaming</a>
                            @endcan
                            @can('users.view')
                                <a href="{{ route('admin.accounts.index') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm {{ request()->routeIs('admin.accounts.*') ? 'bg-[#E7F4ED] font-semibold text-[#1F5C3D]' : 'text-[#626860] hover:bg-[#F5F8F5]' }}">Manajemen akun</a>
                                @can('users.create')
                                    <a href="{{ route('admin.accounts.import') }}" class="min-h-10 rounded-xl px-6 py-2.5 text-xs text-[#777C75] hover:bg-[#F5F8F5]">Import akun</a>
                                @endcan
                            @endcan
                            @can('storage.usage.view')
                                <a href="{{ route('admin.storage.index') }}" class="min-h-11 rounded-xl px-3.5 py-3 text-sm {{ request()->routeIs('admin.storage.*') ? 'bg-[#E7F4ED] font-semibold text-[#1F5C3D]' : 'text-[#626860] hover:bg-[#F5F8F5]' }}">Penggunaan Storage</a>
                            @endcan
                        </nav>
                </details>

                <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                    <img src="{{ asset('images/crest-smkn1-krangkeng.webp') }}" alt="Lambang SMKN 1 Krangkeng" width="40" height="44" decoding="async" class="h-9 w-9 shrink-0 object-contain sm:h-10 sm:w-10 lg:hidden">
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#1F5C3D]">@yield('page-kicker', 'SMKN 1 Krangkeng')</p>
                        <h1 class="mt-0.5 truncate text-lg font-semibold tracking-tight text-[#292D29]">@yield('page-title', 'Dashboard')</h1>
                        @hasSection('page-description')
                            <p class="mt-0.5 hidden text-xs text-[#858A82] sm:block">@yield('page-description')</p>
                        @endif
                    </div>
                </div>

                <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
                    <details class="app-account-menu relative" data-header-menu="account" name="app-header-menus">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-1.5 rounded-full p-0.5 pl-1 transition duration-200 hover:bg-[#F5F8F5] active:scale-[.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F4C84A] sm:gap-2 sm:pl-2" aria-label="Buka menu akun" aria-controls="app-account-menu-panel" aria-expanded="false">
                            <span class="hidden max-w-[150px] truncate text-xs font-medium text-[#6F786F] sm:inline">{{ $layoutUser->name }}</span>
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#DCE3DD] bg-[#E7F4ED] text-sm font-semibold text-[#1F5C3D]">
                                {{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr($layoutUser->name, 0, 1)) }}
                            </span>
                            <svg class="app-account-chevron mr-0.5 h-4 w-4 text-[#858D86]" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </summary>

                        <div id="app-account-menu-panel" class="app-account-menu-panel absolute right-0 top-full z-[60] mt-2 w-64 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-2xl border border-[#E4E8E3] bg-white shadow-[0_14px_38px_rgba(25,45,32,0.14)]">
                            <div class="border-b border-[#E7EAE5] px-4 py-3.5">
                                <p class="truncate text-sm font-semibold text-[#303832]">{{ $layoutUser->name }}</p>
                                <p class="mt-0.5 truncate text-xs text-[#858D86]">{{ '@'.$layoutUser->username }}</p>
                                <p class="mt-2 text-[10px] font-medium uppercase tracking-[.1em] text-[#1F5C3D]">{{ $layoutRoles->implode(', ') ?: 'Akun sekolah' }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-3 text-sm text-[#4D554F] transition hover:bg-[#F5F8F5] hover:text-[#1F5C3D]">
                                <svg class="h-4 w-4 text-[#66816D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg>
                                Profil saya
                            </a>
                            <div class="border-t border-[#EEF0ED]"></div>
                            <form method="POST" action="{{ route('logout') }}" class="p-2">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2.5 text-left text-sm font-semibold text-[#1F5C3D] transition hover:bg-[#E7F4ED]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6"/></svg>
                                    Keluar dari akun
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full min-w-0 max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @if (session('status'))
                <div role="status" class="mb-6 flex items-start gap-2 rounded-lg border border-[#DCE7DD] bg-[#F3F7F2] px-4 py-3 text-sm text-[#1F5C3D]">
                    <span class="font-semibold">Berhasil.</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

            <footer class="mt-10 border-t border-[#E7E8E2] pt-4 text-center text-[10px] tracking-wide text-[#9A9E97]">
                GALERI SEKOLAH · SMKN 1 KRANGKENG
            </footer>
        </main>
    </div>
</div>
</body>
</html>
