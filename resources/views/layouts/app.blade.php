<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('page-title', 'Dashboard') · {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
@php
    $layoutUser = auth()->user();
    $layoutRoles = $layoutUser->getRoleNames()->map(
        fn ($role) => \Illuminate\Support\Str::headline($role)
    );
@endphp

<div class="min-h-screen">
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col border-r border-slate-200 bg-white lg:flex">
        <div class="border-b border-slate-100 px-6 py-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-700 text-sm font-extrabold tracking-wide text-white shadow-sm">GS</span>
                <span>
                    <span class="block text-sm font-extrabold tracking-wide text-slate-900">GALERI SEKOLAH</span>
                    <span class="mt-1 block text-xs text-slate-500">SMKN 1 Krangkeng</span>
                </span>
            </a>
        </div>

        <div class="px-4 pt-7">
            <p class="px-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">Menu utama</p>
            <nav class="mt-3 space-y-1">
                <a href="{{ route('dashboard') }}"
                   @if (request()->routeIs('dashboard')) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-700' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="8" height="8" rx="1.5"/>
                        <rect x="13" y="3" width="8" height="5" rx="1.5"/>
                        <rect x="13" y="10" width="8" height="11" rx="1.5"/>
                        <rect x="3" y="13" width="8" height="8" rx="1.5"/>
                    </svg>
                    Dashboard
                </a>

                @if (config('events.enabled'))
                    <a href="{{ route('public.gallery.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-blue-700">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/>
                        </svg>
                        Lihat Galeri Publik
                    </a>
                @endif

                @can('users.view')
                    <a href="{{ route('admin.accounts.index') }}"
                       @if (request()->routeIs('admin.accounts.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('admin.accounts.*') ? 'bg-blue-50 font-semibold text-blue-700 ring-1 ring-inset ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-700' }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="10" cy="7" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 8v6m3-3h-6"/>
                        </svg>
                        Manajemen Akun
                    </a>
                    @can('users.create')
                        <a href="{{ route('admin.accounts.import') }}"
                           @if (request()->routeIs('admin.accounts.import')) aria-current="page" @endif
                           class="ml-8 flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold transition {{ request()->routeIs('admin.accounts.import') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-indigo-700' }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/>
                            </svg>
                            Import Akun
                        </a>
                    @endcan
                @endcan

                @if (config('events.enabled') && (auth()->user()->can('events.create') || auth()->user()->hasAnyRole(['teacher', 'student'])))
                    <a href="{{ route('events.index') }}"
                       @if (request()->routeIs('events.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('events.*') ? 'bg-blue-50 font-semibold text-blue-700 ring-1 ring-inset ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-700' }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="17" rx="2"/>
                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        Kegiatan
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}"
                   @if (request()->routeIs('profile.*')) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-blue-50 font-semibold text-blue-700 ring-1 ring-inset ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-700' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="8" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>
                    </svg>
                    Profil Saya
                </a>
            </nav>
        </div>

        <div class="mt-auto border-t border-slate-100 p-5">
            <div class="rounded-xl bg-slate-50 p-3">
                <p class="truncate text-sm font-semibold text-slate-800">{{ $layoutUser->name }}</p>
                <p class="mt-1 truncate text-xs text-slate-500">{{ $layoutUser->username }}</p>
                <div class="mt-2 flex flex-wrap gap-1">
                    @forelse ($layoutRoles as $role)
                        <span class="rounded-full bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700">{{ $role }}</span>
                    @empty
                        <span class="text-xs text-slate-400">Belum ada role</span>
                    @endforelse
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                    Keluar dari akun
                </button>
            </form>
        </div>
    </aside>

    <div class="min-h-screen min-w-0 lg:pl-72">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-200/30 backdrop-blur">
            <div class="mx-auto flex max-w-screen-2xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">@yield('page-kicker', 'SMKN 1 Krangkeng')</p>
                    <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">@yield('page-title', 'Dashboard')</h1>
                    @hasSection('page-description')
                        <p class="mt-1 hidden text-sm text-slate-500 sm:block">@yield('page-description')</p>
                    @endif
                </div>

                <div class="hidden items-center gap-2 sm:flex">
                    <a href="{{ route('profile.edit') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">Keluar</button>
                    </form>
                </div>
            </div>

            <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-4 py-3 lg:hidden">
                <a href="{{ route('dashboard') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">Dashboard</a>
                @if (config('events.enabled'))
                    <a href="{{ route('public.gallery.index') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Galeri Publik</a>
                @endif
                @can('users.view')
                    <a href="{{ route('admin.accounts.index') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('admin.accounts.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">Manajemen Akun</a>
                    @can('users.create')
                        <a href="{{ route('admin.accounts.import') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('admin.accounts.import') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Import Akun</a>
                    @endcan
                @endcan
                @if (config('events.enabled') && (auth()->user()->can('events.create') || auth()->user()->hasAnyRole(['teacher', 'student'])))
                    <a href="{{ route('events.index') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('events.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">Kegiatan</a>
                @endif
                <a href="{{ route('profile.edit') }}" class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('profile.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">Profil Saya</a>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Keluar</button>
                </form>
            </nav>
        </header>

        <main class="mx-auto w-full min-w-0 max-w-screen-2xl space-y-7 px-4 py-7 sm:px-6 lg:px-8 lg:py-9">
            @if (session('status'))
                <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                    <span class="font-bold">Berhasil</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

            <footer class="border-t border-slate-200 pt-5 text-center text-xs text-slate-400">
                Galeri Sekolah · SMKN 1 Krangkeng
            </footer>
        </main>
    </div>
</div>
</body>
</html>
