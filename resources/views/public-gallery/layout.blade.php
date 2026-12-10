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
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-200/30 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ route('public.gallery.index') }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-700 text-sm font-extrabold tracking-wide text-white shadow-sm">GS</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-extrabold tracking-wide text-slate-900">GALERI SEKOLAH</span>
                        <span class="mt-1 block truncate text-xs text-slate-500">SMKN 1 Krangkeng</span>
                    </span>
                </a>

                <nav class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('public.gallery.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs('public.gallery.index') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">
                        Galeri
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                            Dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}"
                               class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                                Masuk
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl space-y-7 px-4 py-7 sm:px-6 sm:py-9 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')

            <footer class="border-t border-slate-200 pt-6 text-center text-xs text-slate-400">
                Galeri Sekolah · SMKN 1 Krangkeng
            </footer>
        </main>
    </div>
</body>
</html>
