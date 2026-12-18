@extends('public-gallery.layout')

@section('page-title', $event->title)
@section('meta-description', $event->description ?: 'Dokumentasi kegiatan '.$event->title.' dari SMKN 1 Krangkeng.')

@section('content')
@php
    $featuredAlbum = $albums->first(fn ($album) => $album->media->isNotEmpty());
    $featuredMedia = $featuredAlbum?->media->first();
@endphp

<nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-stone-500">
    <a href="{{ route('public.gallery.index') }}" class="transition hover:text-[color:var(--smkn-kretek)]">Galeri</a>
    <span class="text-[color:var(--smkn-gold-deep)]">/</span>
    <span class="max-w-[65vw] truncate text-[color:var(--smkn-kretek-deep)]">{{ $event->title }}</span>
</nav>

<section class="relative isolate flex min-h-[330px] items-end overflow-hidden rounded-2xl bg-[color:var(--smkn-kretek-deep)] sm:min-h-[400px]">
    @if ($featuredMedia)
        <img src="{{ route('public.gallery.media.file', [$event, $featuredAlbum, $featuredMedia, 'web']) }}"
             alt="{{ $featuredMedia->caption ?: ($featuredMedia->title ?: 'Dokumentasi '.$event->title) }}"
             fetchpriority="high"
             class="absolute inset-0 -z-20 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[color:var(--smkn-kretek-deep)]/90 via-[color:var(--smkn-kretek-deep)]/55 to-[color:var(--smkn-kretek-deep)]/15"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-[color:var(--smkn-kretek-deep)]/65 via-transparent to-transparent"></div>
    @else
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(135deg,#0D2B1D,#1F5C3D)]"></div>
    @endif
    <div class="relative z-10 w-full px-6 py-8 sm:px-9 sm:py-10">
        <p class="text-[10px] font-extrabold uppercase tracking-[.18em] text-[color:var(--smkn-gold)]">Kegiatan sekolah</p>
        <h1 class="mt-3 max-w-4xl break-words text-3xl font-extrabold leading-tight tracking-[-.04em] text-white sm:text-4xl lg:text-5xl">{{ $event->title }}</h1>
        <p class="mt-4 max-w-2xl whitespace-pre-line text-sm leading-6 text-white/80">{{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}</p>
        <div class="mt-6 flex flex-wrap items-center gap-3 text-[11px] font-bold text-white/85">
            <span class="rounded-md border border-white/20 bg-black/15 px-3 py-2">{{ $event->starts_at?->format('d M Y') ?? 'Tanggal kegiatan' }}</span>
            <span class="rounded-md border border-white/20 bg-black/15 px-3 py-2">{{ $albums->count() }} album publik</span>
            <a href="#daftar-album" class="rounded-md bg-[color:var(--smkn-gold)] px-3 py-2 text-[color:var(--smkn-kretek-deep)] transition hover:bg-white">Lihat album ↓</a>
        </div>
    </div>
</section>

<section id="daftar-album" class="scroll-mt-24">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="gallery-eyebrow">Koleksi kegiatan</p>
            <h2 class="gallery-heading mt-2">Album dokumentasi</h2>
            <p class="mt-2 text-sm gallery-muted">Pilih album untuk melihat foto dan video.</p>
        </div>
        <p class="rounded-lg border gallery-line bg-white px-3 py-2 text-[11px] font-bold uppercase tracking-[.1em] text-stone-600">{{ $albums->count() }} album</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($albums as $album)
            @php $coverMedia = $album->media->first(); @endphp
            <article class="gallery-card group">
                <a href="{{ route('public.gallery.album', [$event, $album]) }}" class="gallery-photo aspect-[4/3]">
                    @if ($coverMedia)
                        <img src="{{ route('public.gallery.media.file', [$event, $album, $coverMedia, 'thumbnail']) }}"
                             alt="{{ $coverMedia->caption ?: ($coverMedia->title ?: 'Sampul album '.$album->title) }}"
                             loading="lazy">
                    @else
                        <div class="absolute inset-0 bg-[linear-gradient(135deg,#e6ecdf,#c4d5c5)]"></div>
                        <span class="absolute bottom-4 left-5 text-6xl font-black text-[color:var(--smkn-kretek)]/20">GS</span>
                    @endif
                    <span class="absolute left-3 top-3 rounded-md bg-[color:var(--smkn-cream)]/95 px-2.5 py-1.5 text-[9px] font-extrabold uppercase tracking-[.1em] text-[color:var(--smkn-kretek-deep)]">Album publik</span>
                    <span class="absolute bottom-3 right-3 rounded-md bg-[color:var(--smkn-kretek-deep)]/85 px-2.5 py-1.5 text-[9px] font-bold uppercase tracking-[.1em] text-white">{{ number_format($album->public_media_count, 0, ',', '.') }} media</span>
                </a>
                <div class="flex items-start justify-between gap-3 p-4 sm:p-5">
                    <div class="min-w-0">
                        <h3 class="line-clamp-2 text-base font-extrabold leading-snug text-[color:var(--smkn-kretek-deep)]">{{ $album->title }}</h3>
                        <p class="mt-2 line-clamp-2 text-[13px] leading-5 text-stone-600">{{ $album->description ?: 'Dokumentasi foto dan video kegiatan.' }}</p>
                        <a href="{{ route('public.gallery.album', [$event, $album]) }}" class="mt-4 inline-flex items-center gap-2 text-xs font-extrabold text-[color:var(--smkn-kretek)] transition group-hover:gap-3">
                            Buka album <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed gallery-line bg-white py-14 text-center">
                <h3 class="text-lg font-bold text-[color:var(--smkn-kretek-deep)]">Belum ada album publik</h3>
                <p class="mt-2 text-sm text-stone-500">Album akan tampil setelah dokumentasinya dipublikasikan.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection