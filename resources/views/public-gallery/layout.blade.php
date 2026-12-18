<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <meta name="description" content="@yield('meta-description', 'Galeri dokumentasi resmi SMKN 1 Krangkeng.')">
    <title>@yield('page-title', 'Galeri Publik') · Galeri Sekolah SMKN 1 Krangkeng</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen">
        <header class="sticky top-0 z-30 border-t-4 border-amber-400 border-b border-slate-200/80 bg-white/95 shadow-sm shadow-slate-200/20 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('public.gallery.index') }}" class="group flex min-w-0 items-center gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-950 to-emerald-700 text-sm font-black tracking-wide text-amber-200 shadow-lg shadow-emerald-900/20 transition group-hover:-rotate-3">GS</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-black tracking-[0.12em] text-slate-950">GALERI SEKOLAH</span>
                        <span class="mt-0.5 block truncate text-xs font-semibold text-slate-500">SMKN 1 Krangkeng</span>
                    </span>
                </a>

                <nav class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('public.gallery.index') }}"
                       @if (request()->routeIs('public.gallery.index')) aria-current="page" @endif
                       class="rounded-full px-4 py-2.5 text-sm font-bold transition {{ request()->routeIs('public.gallery.index') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}">
                        Galeri
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="rounded-full bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                            Dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}"
                               class="rounded-full bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                                Masuk
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl space-y-10 px-4 py-7 sm:px-6 sm:py-10 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')

            <footer class="border-t border-slate-200/90 pt-7 text-center">
                <p class="text-sm font-bold text-slate-700">Galeri Sekolah <span class="mx-1 text-amber-500">•</span> SMKN 1 Krangkeng</p>
                <p class="mt-1 text-xs text-slate-400">Dokumentasi kegiatan dan karya warga sekolah</p>
            </footer>
        </main>
    </div>
</body>
</html>
