<header class="sticky top-0 z-50 border-b border-[color:var(--smkn-gold)]/25 bg-[color:var(--smkn-kretek-deep)] shadow-[0_8px_24px_rgba(13,43,29,0.18)]">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="group flex min-w-0 items-center gap-2.5 sm:gap-3">
            <img src="{{ asset('images/crest-smkn1-krangkeng.webp') }}"
                 alt="Lambang SMKN 1 Krangkeng"
                 width="48" height="52" decoding="async"
                 class="h-10 w-10 shrink-0 object-contain transition group-hover:-rotate-3 sm:h-12 sm:w-12">
            <span class="min-w-0">
                <span class="block truncate text-xs font-extrabold tracking-[0.08em] text-white sm:text-sm sm:tracking-[0.1em]">GALERI SEKOLAH</span>
                <span class="mt-0.5 block truncate text-[10px] font-medium text-[color:var(--smkn-gold)] sm:text-xs">SMKN 1 Krangkeng</span>
            </span>
        </a>

        <nav class="order-3 flex w-full items-center justify-between gap-1 rounded-full border border-white/10 bg-white/5 p-1 sm:order-2 sm:ml-auto sm:w-auto sm:justify-start sm:border-0 sm:bg-transparent sm:p-0"
             aria-label="Navigasi utama">
            <a href="{{ route('home') }}"
               @if (request()->routeIs('home')) aria-current="page" @endif
               class="nav-link inline-flex min-h-10 flex-1 items-center justify-center rounded-full px-3 text-xs font-semibold transition hover:bg-white/10 hover:text-white sm:flex-none sm:px-4 sm:text-sm {{ request()->routeIs('home') ? 'bg-white/10 text-[color:var(--smkn-gold)]' : 'text-white/85' }}">
                Beranda
            </a>
            <a href="{{ route('live.show') }}"
               @if (request()->routeIs('live.show')) aria-current="page" @endif
               class="nav-link inline-flex min-h-10 flex-1 items-center justify-center rounded-full px-3 text-xs font-semibold transition hover:bg-white/10 hover:text-white sm:flex-none sm:px-4 sm:text-sm {{ request()->routeIs('live.show') ? 'bg-white/10 text-[color:var(--smkn-gold)]' : 'text-white/85' }}">
                Live
            </a>
            @if (config('events.enabled'))
                <a href="{{ route('public.gallery.index') }}"
                   @if (request()->routeIs('public.gallery.*')) aria-current="page" @endif
                   class="nav-link inline-flex min-h-10 flex-1 items-center justify-center rounded-full px-3 text-xs font-semibold transition hover:bg-white/10 hover:text-white sm:flex-none sm:px-4 sm:text-sm {{ request()->routeIs('public.gallery.*') ? 'bg-white/10 text-[color:var(--smkn-gold)]' : 'text-white/85' }}">
                    Galeri
                </a>
            @endif
            @if (request()->routeIs('home'))
                <a href="#kegiatan" class="nav-link hidden min-h-10 items-center justify-center rounded-full px-4 text-sm font-semibold text-white/85 transition hover:bg-white/10 hover:text-white lg:inline-flex">Kegiatan</a>
                <a href="#tentang" class="nav-link hidden min-h-10 items-center justify-center rounded-full px-4 text-sm font-semibold text-white/85 transition hover:bg-white/10 hover:text-white lg:inline-flex">Tentang</a>
            @endif
        </nav>

        @auth
            <a href="{{ route('dashboard') }}" title="Dashboard" aria-label="Dashboard"
               class="order-2 ml-auto inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full bg-[color:var(--smkn-gold)] px-3.5 text-xs font-bold text-[color:var(--smkn-kretek-deep)] shadow-sm transition hover:-translate-y-0.5 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:order-3 sm:ml-0 sm:px-4 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span>Dashboard</span>
            </a>
        @else
            <a href="{{ Route::has('login') ? route('login') : route('dashboard') }}" title="Masuk" aria-label="Masuk"
               class="order-2 ml-auto inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full bg-[color:var(--smkn-gold)] px-3.5 text-xs font-bold text-[color:var(--smkn-kretek-deep)] shadow-sm transition hover:-translate-y-0.5 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:order-3 sm:ml-0 sm:px-4 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h3a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-3"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
                <span>Masuk</span>
            </a>
        @endauth
    </div>
</header>