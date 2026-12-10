@extends('public-gallery.layout')

@section('page-title', $album->title)
@section('meta-description', 'Album '.$album->title.' pada kegiatan '.$event->title.' · Galeri Sekolah SMKN 1 Krangkeng.')

@section('content')
<div class="flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('public.gallery.index') }}" class="font-semibold text-blue-700 hover:text-blue-800">Galeri publik</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('public.gallery.event', $event) }}" class="font-semibold text-blue-700 hover:text-blue-800">{{ $event->title }}</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-500">{{ $album->title }}</span>
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <p class="text-xs font-bold uppercase tracking-widest text-blue-700">{{ $event->title }}</p>
    <h1 class="mt-2 break-words text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $album->title }}</h1>
    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $album->description ?: 'Dokumentasi foto dan video kegiatan.' }}</p>
    <p class="mt-4 text-xs text-slate-500">{{ number_format($mediaItems->total(), 0, ',', '.') }} dokumentasi yang dipublikasikan</p>
</section>

<section class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Dokumentasi terpilih</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Foto dan video</h2>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($mediaItems as $item)
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @if ($item->media_type === 'image')
                    <a href="{{ route('public.gallery.media.file', [$event, $album, $item, 'web']) }}"
                       target="_blank" rel="noopener"
                       class="block bg-slate-100">
                        <img src="{{ route('public.gallery.media.file', [$event, $album, $item, 'thumbnail']) }}"
                             alt="{{ $item->caption ?: ($item->title ?: 'Dokumentasi foto') }}"
                             loading="lazy"
                             class="aspect-[4/3] w-full object-cover">
                    </a>
                @else
                    <video controls preload="metadata"
                           poster="{{ route('public.gallery.media.file', [$event, $album, $item, 'poster']) }}"
                           class="aspect-video w-full bg-slate-950">
                        <source src="{{ route('public.gallery.media.file', [$event, $album, $item, 'web']) }}" type="video/mp4">
                        Browser tidak mendukung pemutaran video.
                    </video>
                @endif

                @if ($item->title || $item->caption)
                    <div class="p-4">
                        @if ($item->title)
                            <h3 class="text-sm font-semibold text-slate-800">{{ $item->title }}</h3>
                        @endif
                        @if ($item->caption)
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-500">{{ $item->caption }}</p>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-800">Belum ada dokumentasi publik.</p>
            </div>
        @endforelse
    </div>

    @if ($mediaItems->hasPages())
        <div>{{ $mediaItems->links() }}</div>
    @endif
</section>
@endsection
