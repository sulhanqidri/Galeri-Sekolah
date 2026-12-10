@extends('public-gallery.layout')

@section('page-title', $event->title)
@section('meta-description', $event->description ?: 'Dokumentasi kegiatan '.$event->title.' dari SMKN 1 Krangkeng.')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('public.gallery.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-800">
        ← Kembali ke galeri publik
    </a>
    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Dokumentasi Publik</span>
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Kegiatan sekolah</p>
    <h1 class="mt-2 break-words text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $event->title }}</h1>
    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
        {{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}
    </p>
    <div class="mt-5 flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
        <span>Mulai: {{ $event->starts_at?->format('d M Y, H:i') ?? '—' }}</span>
        <span>Selesai: {{ $event->ends_at?->format('d M Y, H:i') ?? '—' }}</span>
        <span>{{ $albums->count() }} album publik</span>
    </div>
</section>

<section class="space-y-5">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Album dokumentasi</p>
        <h2 class="mt-1 text-xl font-bold text-slate-900">Pilih album</h2>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($albums as $album)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Album publik</span>
                    <span class="text-xs text-slate-400">{{ $album->public_media_count }} media</span>
                </div>
                <h3 class="mt-4 break-words text-lg font-bold text-slate-900">{{ $album->title }}</h3>
                <p class="mt-2 min-h-12 whitespace-pre-line text-sm leading-6 text-slate-500">
                    {{ $album->description ?: 'Dokumentasi foto dan video kegiatan.' }}
                </p>
                <a href="{{ route('public.gallery.album', [$event, $album]) }}"
                   class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-blue-200 px-4 py-3 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                    Buka album
                </a>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-800">Belum ada album yang dipublikasikan.</p>
                <p class="mt-2 text-sm text-slate-500">Album akan tampil setelah memiliki media yang sudah disetujui dan dipublikasikan.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
