@extends('public-gallery.layout')

@section('page-title', 'Galeri Publik')
@section('meta-description', 'Lihat dokumentasi kegiatan dan album foto/video yang telah dipublikasikan oleh SMKN 1 Krangkeng.')

@section('content')
@php
    $featuredEvent = $events->getCollection()->first();
    $featuredAlbum = $featuredEvent?->albums->first(fn ($album) => $album->media->isNotEmpty());
    $featuredMedia = $featuredAlbum?->media->first();
    $documentedCount = $events->getCollection()->sum(fn ($event) => $event->albums->sum('public_media_count'));
@endphp

<section class="grid overflow-hidden rounded-2xl bg-[color:var(--smkn-kretek-deep)] shadow-[0_18px_45px_rgba(13,43,29,.12)] lg:grid-cols-[.88fr_1.12fr]">
    <div class="flex min-w-0 flex-col justify-center px-6 py-8 text-white sm:px-9 sm:py-10 lg:px-11 lg:py-12">
        <p class="flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-[.18em] text-[color:var(--smkn-gold)]">
            <span class="h-1.5 w-1.5 rounded-full bg-[color:var(--smkn-gold)]"></span>
            Dokumentasi SMKN 1 Krangkeng
        </p>
        <h1 class="mt-5 max-w-xl text-4xl font-extrabold leading-[1.08] tracking-[-.045em] sm:text-5xl">
            Cerita sekolah,<br><span class="text-[color:var(--smkn-gold)]">tersimpan di sini.</span>
        </h1>
        <p class="mt-4 max-w-lg text-sm leading-7 text-white/75 sm:text-[15px]">
            Jelajahi foto dan video dari kegiatan, karya, serta momen warga sekolah.
        </p>
        <a href="#kegiatan" class="mt-7 inline-flex w-fit items-center gap-3 rounded-lg bg-[color:var(--smkn-gold)] px-5 py-3 text-xs font-extrabold text-[color:var(--smkn-kretek-deep)] transition hover:bg-white">
            LIHAT KOLEKSI <span aria-hidden="true" class="text-base">↓</span>
        </a>
        <div class="mt-9 flex items-center gap-7 border-t border-white/15 pt-5">
            <div>
                <p class="text-2xl font-extrabold tabular-nums text-white">{{ number_format($events->total(), 0, ',', '.') }}</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[.13em] text-white/55">Kegiatan</p>
            </div>
            <div class="h-9 w-px bg-white/20"></div>
            <div>
                <p class="text-2xl font-extrabold tabular-nums text-white">{{ number_format($documentedCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[.13em] text-white/55">Dokumentasi</p>
            </div>
        </div>
    </div>

    <div class="relative min-h-[250px] overflow-hidden bg-[#dfe7dc] sm:min-h-[330px] lg:min-h-[410px]">
        @if ($featuredMedia)
            <img src="{{ route('public.gallery.media.file', [$featuredEvent, $featuredAlbum, $featuredMedia, 'web']) }}"
                 alt="{{ $featuredMedia->caption ?: ($featuredMedia->title ?: 'Dokumentasi kegiatan sekolah') }}"
                 fetchpriority="high"
                 class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-[color:var(--smkn-kretek-deep)]/65 via-transparent to-[color:var(--smkn-kretek-deep)]/10"></div>
            <div class="absolute bottom-5 left-5 right-5 sm:bottom-7 sm:left-7 sm:right-7">
                <span class="gallery-pill mb-3">Dokumentasi pilihan</span>
                <p class="text-[10px] font-bold uppercase tracking-[.16em] text-[color:var(--smkn-gold)]">{{ $featuredEvent->starts_at?->format('d M Y') ?? 'Kegiatan sekolah' }}</p>
                <p class="mt-1 max-w-xl text-xl font-bold leading-tight text-white sm:text-2xl">{{ $featuredEvent->title }}</p>
            </div>
        @else
            <div class="absolute inset-0 bg-[linear-gradient(135deg,#dfe8dc,#b9cbbb)]"></div>
            <div class="absolute inset-6 border border-[color:var(--smkn-kretek)]/20 sm:inset-9"></div>
            <span class="absolute bottom-8 left-8 text-8xl font-black tracking-tighter text-[color:var(--smkn-kretek)]/20">GS</span>
        @endif
    </div>
</section>

<section id="kegiatan" class="scroll-mt-24">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="gallery-eyebrow">Arsip publik</p>
            <h2 class="gallery-heading mt-2">Kegiatan sekolah</h2>
            <p class="mt-2 text-sm gallery-muted">Pilih kegiatan untuk melihat album dokumentasinya.</p>
        </div>
        <p class="rounded-lg border gallery-line bg-white px-3 py-2 text-[11px] font-bold uppercase tracking-[.1em] text-stone-600">
            {{ number_format($events->total(), 0, ',', '.') }} kegiatan
        </p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($events as $event)
            @php
                $coverAlbum = $event->albums->first(fn ($album) => $album->media->isNotEmpty());
                $coverMedia = $coverAlbum?->media->first();
            @endphp
            <article class="gallery-card group">
                <a href="{{ route('public.gallery.event', $event) }}" class="gallery-photo aspect-[4/3]">
                    @if ($coverMedia)
                        <img src="{{ route('public.gallery.media.file', [$event, $coverAlbum, $coverMedia, 'thumbnail']) }}"
                             alt="{{ $coverMedia->caption ?: ($coverMedia->title ?: 'Dokumentasi '.$event->title) }}"
                             loading="lazy">
                    @else
                        <div class="absolute inset-0 bg-[linear-gradient(135deg,#e6ecdf,#c4d5c5)]"></div>
                        <span class="absolute bottom-4 left-5 text-6xl font-black text-[color:var(--smkn-kretek)]/20">GS</span>
                    @endif
                    <span class="absolute left-3 top-3 rounded-md bg-[color:var(--smkn-cream)]/95 px-2.5 py-1.5 text-[9px] font-extrabold uppercase tracking-[.1em] text-[color:var(--smkn-kretek-deep)]">
                        {{ $event->status === 'open' ? 'Sedang berlangsung' : 'Arsip kegiatan' }}
                    </span>
                </a>
                <div class="p-4 sm:p-5">
                    <p class="text-[10px] font-bold uppercase tracking-[.12em] text-[color:var(--smkn-kretek)]">{{ $event->starts_at?->format('d M Y') ?? 'Dokumentasi sekolah' }}</p>
                    <h3 class="mt-2 line-clamp-2 text-lg font-extrabold leading-snug tracking-[-.025em] text-[color:var(--smkn-kretek-deep)]">
                        <a href="{{ route('public.gallery.event', $event) }}" class="gallery-text-link transition hover:text-[color:var(--smkn-kretek-mid)]">{{ $event->title }}</a>
                    </h3>
                    <p class="mt-2 line-clamp-2 min-h-10 text-[13px] leading-5 text-stone-600">{{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}</p>
                    <div class="mt-4 flex items-center justify-between border-t gallery-line pt-3 text-[10px] font-semibold text-stone-500">
                        <span>{{ $event->albums->count() }} album</span>
                        <span>{{ number_format($event->albums->sum('public_media_count'), 0, ',', '.') }} dokumentasi</span>
                    </div>
                    <a href="{{ route('public.gallery.event', $event) }}" class="mt-4 inline-flex items-center gap-2 text-xs font-extrabold text-[color:var(--smkn-kretek)] transition group-hover:gap-3">
                        Buka kegiatan <span aria-hidden="true">→</span>
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed gallery-line bg-white px-6 py-16 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[color:var(--smkn-kretek-soft)] text-xl text-[color:var(--smkn-kretek)]">◎</div>
                <h3 class="mt-4 text-lg font-bold text-[color:var(--smkn-kretek-deep)]">Belum ada dokumentasi publik</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-stone-500">Kegiatan akan muncul di sini setelah dipublikasikan oleh pengelola galeri sekolah.</p>
            </div>
        @endforelse
    </div>

    @if ($events->hasPages())
        <div class="gallery-pagination mt-10">{{ $events->links() }}</div>
    @endif
</section>
@endsection