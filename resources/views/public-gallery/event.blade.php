@extends('public-gallery.layout')

@section('page-title', $event->title)
@section('meta-description', $event->description ?: 'Dokumentasi kegiatan '.$event->title.' dari SMKN 1 Krangkeng.')

@section('content')
@php
    $featuredAlbum = $albums->first(fn ($album) => $album->media->isNotEmpty());
    $featuredMedia = $featuredAlbum?->media->first();
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('public.gallery.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 transition hover:text-blue-900">
        <span aria-hidden="true">←</span> Galeri publik
    </a>
    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700">Dokumentasi publik</span>
</div>

<section class="relative isolate overflow-hidden rounded-[2rem] bg-slate-950 shadow-xl shadow-slate-900/10">
    @if ($featuredMedia)
        <img src="{{ route('public.gallery.media.file', [$event, $featuredAlbum, $featuredMedia, 'thumbnail']) }}"
             alt="{{ $featuredMedia->caption ?: ($featuredMedia->title ?: 'Dokumentasi '.$event->title) }}"
             class="absolute inset-0 -z-20 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950 via-slate-950/80 to-slate-950/20"></div>
    @else
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_80%_20%,_rgba(59,130,246,.45),_transparent_35%),linear-gradient(120deg,#0f172a,#172554,#312e81)]"></div>
    @endif
    <div class="max-w-3xl px-6 py-10 sm:px-10 sm:py-14 lg:px-12 lg:py-16">
        <p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-blue-200">Kegiatan sekolah</p>
        <h1 class="mt-3 break-words text-3xl font-black leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">{{ $event->title }}</h1>
        <p class="mt-4 max-w-2xl whitespace-pre-line text-sm leading-7 text-blue-50/85 sm:text-base">
            {{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}
        </p>
        <div class="mt-8 flex flex-wrap gap-3 text-xs font-semibold text-white">
            <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2.5 backdrop-blur">Mulai · {{ $event->starts_at?->format('d M Y, H:i') ?? '—' }}</span>
            <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2.5 backdrop-blur">Selesai · {{ $event->ends_at?->format('d M Y, H:i') ?? '—' }}</span>
            <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2.5 backdrop-blur">{{ $albums->count() }} album publik</span>
        </div>
    </div>
</section>

<section class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-blue-700">Koleksi dokumentasi</p>
            <h2 class="mt-2 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">Pilih album</h2>
            <p class="mt-2 text-sm text-slate-500">Buka album untuk melihat foto dan video kegiatan.</p>
        </div>
        <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600">{{ $albums->count() }} album</span>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($albums as $album)
            @php $coverMedia = $album->media->first(); @endphp
            <article class="group overflow-hidden rounded-[1.5rem] border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-950/10">
                <a href="{{ route('public.gallery.album', [$event, $album]) }}" class="relative block aspect-[16/10] overflow-hidden bg-gradient-to-br from-blue-100 to-indigo-100">
                    @if ($coverMedia)
                        <img src="{{ route('public.gallery.media.file', [$event, $album, $coverMedia, 'thumbnail']) }}"
                             alt="{{ $coverMedia->caption ?: ($coverMedia->title ?: 'Sampul album '.$album->title) }}"
                             loading="lazy"
                             class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                    @else
                        <div class="absolute inset-0 bg-[radial-gradient(circle_at_75%_25%,_rgba(59,130,246,.3),_transparent_32%),linear-gradient(135deg,#dbeafe,#e0e7ff)]"></div>
                        <span class="absolute bottom-3 left-5 text-7xl font-black tracking-tighter text-blue-900/10">GS</span>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/55 via-transparent to-transparent"></div>
                    <span class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-blue-800">Album publik</span>
                    <span class="absolute bottom-4 right-4 rounded-full bg-slate-950/50 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">{{ $album->public_media_count }} media</span>
                </a>
                <div class="p-5">
                    <h3 class="break-words text-lg font-extrabold tracking-tight text-slate-950">{{ $album->title }}</h3>
                    <p class="mt-2 min-h-12 whitespace-pre-line text-sm leading-6 text-slate-500">
                        {{ $album->description ?: 'Dokumentasi foto dan video kegiatan.' }}
                    </p>
                    <a href="{{ route('public.gallery.album', [$event, $album]) }}" class="mt-5 inline-flex w-full items-center justify-between rounded-xl border border-blue-200 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-700 hover:bg-blue-50">
                        Buka album
                        <span aria-hidden="true" class="text-lg leading-none transition group-hover:translate-x-1">→</span>
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-[1.5rem] border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-800">Belum ada album yang dipublikasikan.</p>
                <p class="mt-2 text-sm text-slate-500">Album akan tampil setelah memiliki media yang sudah disetujui dan dipublikasikan.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
