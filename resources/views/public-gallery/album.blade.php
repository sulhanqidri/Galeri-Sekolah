@extends('public-gallery.layout')

@section('page-title', $album->title)
@section('meta-description', 'Album '.$album->title.' pada kegiatan '.$event->title.' · Galeri Sekolah SMKN 1 Krangkeng.')

@section('content')
<div class="flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('public.gallery.index') }}" class="font-bold text-blue-700 transition hover:text-blue-900">Galeri publik</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('public.gallery.event', $event) }}" class="max-w-[42vw] truncate font-bold text-blue-700 transition hover:text-blue-900">{{ $event->title }}</a>
    <span class="text-slate-300">/</span>
    <span class="max-w-[34vw] truncate text-slate-500">{{ $album->title }}</span>
</div>

<section class="relative overflow-hidden rounded-[2rem] border border-slate-200/80 bg-white px-6 py-8 shadow-sm sm:px-9 sm:py-10">
    <div class="absolute -right-16 -top-24 h-64 w-64 rounded-full bg-blue-100/70 blur-3xl"></div>
    <div class="relative">
        <p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-blue-700">{{ $event->title }}</p>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="break-words text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">{{ $album->title }}</h1>
                <p class="mt-3 max-w-2xl whitespace-pre-line text-sm leading-7 text-slate-600">{{ $album->description ?: 'Dokumentasi foto dan video kegiatan.' }}</p>
            </div>
            <span class="rounded-full border border-blue-100 bg-blue-50 px-4 py-2 text-xs font-bold text-blue-800">
                {{ number_format($mediaItems->total(), 0, ',', '.') }} dokumentasi
            </span>
        </div>
    </div>
</section>

<section class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-blue-700">Arsip visual</p>
            <h2 class="mt-2 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">Foto dan video</h2>
            <p class="mt-2 text-sm text-slate-500">Pilih foto untuk membuka galeri. Gunakan panah untuk berpindah foto.</p>
        </div>
        <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-500">
            {{ $mediaItems->count() }} dokumentasi di halaman ini
        </span>
    </div>

    <div class="grid {{ $mediaItems->count() === 1 ? 'max-w-5xl grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3' }} gap-5">
        @forelse ($mediaItems as $item)
            <article class="group overflow-hidden rounded-[1.5rem] border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:shadow-xl hover:shadow-slate-900/10">
                @if ($item->media_type === 'image')
                    @php
                        $imageTitle = $item->title ?: 'Dokumentasi foto';
                        $imageCaption = trim(collect([$item->title, $item->caption])->filter()->implode(' — '));
                    @endphp
                    <button type="button"
                            data-gallery-open
                            data-gallery-src="{{ route('public.gallery.media.file', [$event, $album, $item, 'web']) }}"
                            data-gallery-alt="{{ $item->caption ?: $imageTitle }}"
                            data-gallery-caption="{{ $imageCaption }}"
                            aria-label="Lihat foto {{ $imageTitle }}"
                            class="relative block aspect-[4/3] w-full overflow-hidden bg-slate-100 text-left focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-500 {{ $mediaItems->count() === 1 ? 'sm:aspect-[16/10]' : '' }}">
                        <img src="{{ route('public.gallery.media.file', [$event, $album, $item, 'thumbnail']) }}"
                             alt="{{ $item->caption ?: $imageTitle }}"
                             loading="lazy"
                             class="h-full w-full object-contain transition duration-500 group-hover:scale-[1.015]">
                        <span class="absolute inset-0 flex items-end justify-end bg-gradient-to-t from-slate-950/45 via-transparent to-transparent p-4 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                            <span class="rounded-full bg-slate-950/75 px-3.5 py-2 text-xs font-bold text-white shadow backdrop-blur">Perbesar foto</span>
                        </span>
                    </button>
                @else
                    <video controls preload="metadata"
                           poster="{{ route('public.gallery.media.file', [$event, $album, $item, 'poster']) }}"
                           class="aspect-video w-full bg-slate-950">
                        <source src="{{ route('public.gallery.media.file', [$event, $album, $item, 'web']) }}" type="video/mp4">
                        Browser tidak mendukung pemutaran video.
                    </video>
                @endif

                @if ($item->title || $item->caption || $item->published_at)
                    <div class="p-4 sm:p-5">
                        @if ($item->title)
                            <h3 class="text-sm font-bold text-slate-900">{{ $item->title }}</h3>
                        @endif
                        @if ($item->caption)
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-500">{{ $item->caption }}</p>
                        @endif
                        @if ($item->published_at)
                            <p class="mt-3 text-[11px] font-medium text-slate-400">{{ $item->published_at->format('d M Y') }}</p>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="col-span-full rounded-[1.5rem] border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-800">Belum ada dokumentasi publik.</p>
            </div>
        @endforelse
    </div>

    @if ($mediaItems->hasPages())
        <div>{{ $mediaItems->links() }}</div>
    @endif
</section>

<div id="public-gallery-lightbox"
     class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/95 p-3 backdrop-blur-sm sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-label="Pratinjau foto"
     aria-hidden="true"
     hidden>
    <button type="button"
            data-gallery-backdrop
            class="absolute inset-0 h-full w-full cursor-default"
            aria-label="Tutup pratinjau foto"></button>

    <div class="relative z-10 flex max-h-full w-full max-w-6xl flex-col items-center">
        <div class="mb-3 flex w-full items-center justify-between gap-4 px-1 text-white sm:mb-4">
            <p class="min-w-0 truncate text-xs font-semibold tracking-wide text-white/75 sm:text-sm">Galeri foto · {{ $album->title }}</p>
            <button type="button"
                    data-gallery-close
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/20 bg-white/10 text-2xl leading-none text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup galeri">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <div class="relative flex min-h-0 w-full items-center justify-center">
            <button type="button"
                    data-gallery-prev
                    class="absolute left-1 z-20 flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-slate-950/65 text-3xl leading-none text-white shadow-lg backdrop-blur transition hover:scale-105 hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:left-3 sm:h-14 sm:w-14"
                    aria-label="Foto sebelumnya">
                <span aria-hidden="true">‹</span>
            </button>

            <img data-gallery-image
                 src=""
                 alt=""
                 class="max-h-[calc(100dvh-11rem)] max-w-[calc(100vw-2rem)] select-none object-contain sm:max-h-[calc(100dvh-12rem)] sm:max-w-[calc(100vw-8rem)]"
                 draggable="false">

            <button type="button"
                    data-gallery-next
                    class="absolute right-1 z-20 flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-slate-950/65 text-3xl leading-none text-white shadow-lg backdrop-blur transition hover:scale-105 hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:right-3 sm:h-14 sm:w-14"
                    aria-label="Foto berikutnya">
                <span aria-hidden="true">›</span>
            </button>
        </div>

        <div class="mt-3 flex w-full items-center justify-between gap-4 px-1 text-white sm:mt-4">
            <p data-gallery-caption class="min-w-0 flex-1 truncate text-xs text-white/75 sm:text-sm"></p>
            <p data-gallery-counter class="shrink-0 rounded-full bg-white/10 px-3 py-1.5 text-xs font-bold tabular-nums text-white"></p>
        </div>
    </div>
</div>
@endsection
