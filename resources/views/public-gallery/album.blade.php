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
            <p class="mt-2 text-sm text-slate-500">Pilih foto untuk melihat ukuran aslinya.</p>
        </div>
    </div>

    <div class="grid {{ $mediaItems->count() === 1 ? 'max-w-5xl grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3' }} gap-5">
        @forelse ($mediaItems as $item)
            <article class="group overflow-hidden rounded-[1.5rem] border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:shadow-xl hover:shadow-slate-900/10">
                @if ($item->media_type === 'image')
                    <a href="{{ route('public.gallery.media.file', [$event, $album, $item, 'web']) }}"
                       target="_blank" rel="noopener"
                       aria-label="Buka foto {{ $item->title ?: $item->caption ?: 'dokumentasi' }}"
                       class="relative block aspect-[4/3] overflow-hidden bg-slate-100 {{ $mediaItems->count() === 1 ? 'sm:aspect-[16/10]' : '' }}">
                        <img src="{{ route('public.gallery.media.file', [$event, $album, $item, 'thumbnail']) }}"
                             alt="{{ $item->caption ?: ($item->title ?: 'Dokumentasi foto') }}"
                             loading="lazy"
                             class="h-full w-full object-contain transition duration-500 group-hover:scale-[1.015]">
                        <span class="absolute bottom-4 right-4 rounded-full bg-slate-950/65 px-3 py-1.5 text-[10px] font-bold text-white opacity-0 shadow backdrop-blur transition group-hover:opacity-100">Lihat foto ↗</span>
                    </a>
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
@endsection
