@extends('layouts.app')

@section('page-title', $album->title)
@section('page-kicker', 'Album dokumentasi')
@section('page-description', $event->title)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('events.show', $event) }}"
           class="text-sm font-semibold text-blue-700 hover:text-blue-800">
            ← Kembali ke kegiatan
        </a>
        <span class="rounded-full px-3 py-1 text-xs font-semibold
            {{ $album->status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
            {{ $album->status === 'open' ? 'Album terbuka' : 'Album '.ucfirst($album->status) }}
        </span>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
            {{ $event->title }}
        </p>
        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="break-words text-2xl font-bold tracking-tight text-slate-900">
                    {{ $album->title }}
                </h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-500">
                    {{ $album->description ?: 'Belum ada deskripsi album.' }}
                </p>
            </div>
            <span class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-600">
                {{ $mediaItems->total() }} media
            </span>
        </div>
    </section>

    @can('upload', [App\Models\Media::class, $album, $event])
        <section class="rounded-2xl border border-blue-100 bg-blue-50/40 p-6 shadow-sm sm:p-7">
            <div>
                <h2 class="text-base font-bold text-slate-900">Unggah foto atau video</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">
                    Pilih hingga 10 file sekaligus dengan total ukuran maksimal 100 MiB.
                    Foto maksimal 20 MiB per file. Video maksimal 90 MiB dan durasi maksimal 10 menit.
                    Upload dari Super Admin dan Pengelola kegiatan disetujui otomatis setelah file diproses.
                    Upload dari Kontributor menunggu tinjauan Pengelola.
                </p>
            </div>

            @if ($errors->has('files'))
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    @foreach ($errors->get('files') as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            @if (session('upload_warnings'))
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p class="font-semibold">Sebagian file belum berhasil diunggah:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach (session('upload_warnings') as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  action="{{ route('events.albums.media.store', [$event, $album]) }}"
                  enctype="multipart/form-data"
                  data-media-upload-form
                  data-max-files="10"
                  data-max-total-bytes="{{ 100 * 1024 * 1024 }}"
                  class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key"
                       value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="rounded-xl border border-blue-200 bg-white p-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Ambil foto langsung</h3>
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Gunakan kamera belakang ponsel. Setelah mengambil foto, foto akan masuk ke daftar upload.
                            Tekan tombol ini lagi untuk mengambil foto berikutnya.
                        </p>
                    </div>

                    <input id="media-camera-file" type="file"
                           accept="image/jpeg,image/png,image/webp"
                           capture="environment"
                           data-media-camera-input
                           aria-label="Ambil foto menggunakan kamera belakang"
                           tabindex="-1"
                           class="sr-only">

                    <button type="button"
                            data-media-camera-trigger
                            class="mt-3 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/>
                            <circle cx="12" cy="13" r="3.5"/>
                        </svg>
                        Ambil Foto dari Kamera
                    </button>
                </div>

                <div>
                    <label for="media-files" class="mb-2 block text-sm font-semibold text-slate-700">
                        Atau pilih foto/video dari perangkat
                    </label>
                    <input id="media-files" type="file" name="files[]" multiple required
                           accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                           data-media-upload-input
                           class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
                    <p class="mt-2 text-xs text-slate-500" data-upload-summary aria-live="polite">
                        Belum ada file dipilih.
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Format: JPG, PNG, WebP, MP4, MOV, WebM. Maksimal 10 file per pengiriman.
                    </p>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            data-upload-submit
                            class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
                        Unggah media
                    </button>
                </div>
            </form>
        </section>
    @else
        @if ($event->status !== 'open' || $album->status !== 'open')
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Upload hanya tersedia saat kegiatan dan album berstatus terbuka.
            </div>
        @endif
    @endcan

    <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Dokumentasi</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Media diproses di server dan hanya dapat diakses anggota kegiatan yang berwenang.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($mediaItems as $item)
                <article class="overflow-hidden rounded-xl border border-slate-200">
                    @if ($item->processing_status === 'ready')
                        @if ($item->media_type === 'image')
                            <a href="{{ route('events.albums.media.file', [$event, $album, $item, 'web']) }}"
                               target="_blank" rel="noopener"
                               class="block bg-slate-100">
                                <img
                                    src="{{ route('events.albums.media.file', [$event, $album, $item, 'thumbnail']) }}"
                                    alt="{{ $item->title ?: $item->original_filename }}"
                                    loading="lazy"
                                    class="aspect-[4/3] w-full object-cover">
                            </a>
                        @else
                            <video controls preload="none"
                                   poster="{{ route('events.albums.media.file', [$event, $album, $item, 'poster']) }}"
                                   class="aspect-video w-full bg-slate-950">
                                <source
                                    src="{{ route('events.albums.media.file', [$event, $album, $item, 'web']) }}"
                                    type="video/mp4">
                                Browser tidak mendukung pemutaran video.
                            </video>
                        @endif
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center bg-slate-50 px-5 text-center">
                            <div>
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $item->processing_status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $item->processing_status === 'failed' ? 'Pemrosesan gagal' : 'Menunggu pemrosesan' }}
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-700">
                                    {{ $item->original_filename }}
                                </p>
                                @if ($item->processing_status === 'failed')
                                    <p class="mt-1 text-xs text-slate-500">
                                        File belum dapat ditampilkan. Hubungi pengelola dokumentasi.
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $item->media_type === 'image' ? 'Foto' : 'Video' }}
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold
                                {{ $item->moderation_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($item->moderation_status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ match ($item->moderation_status) {
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Ditolak',
                                    default => 'Menunggu tinjauan',
                                } }}
                            </span>
                        </div>
                        <p class="break-all text-xs text-slate-500">
                            {{ $item->uploadedBy?->name ?? 'Pengguna tidak tersedia' }}
                            · {{ $item->created_at?->format('d M Y, H:i') }}
                        </p>

                        @if ($item->moderation_status === 'pending')
                            <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                                @can('approve', $item)
                                    @if ($item->processing_status !== 'failed')
                                        <form method="POST"
                                              action="{{ route('events.albums.media.review', [$event, $album, $item]) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit"
                                                    class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                                Setujui & publikasikan
                                            </button>
                                        </form>
                                    @endif
                                @endcan

                                @can('reject', $item)
                                    <form method="POST"
                                          action="{{ route('events.albums.media.review', [$event, $album, $item]) }}"
                                          onsubmit="return confirm('Tolak media ini? Media tidak akan ditampilkan pada galeri.');">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit"
                                                class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">
                                            Tolak
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        @endif

                        @can('delete', $item)
                            @if (in_array($item->processing_status, ['ready', 'failed'], true))
                                <form method="POST"
                                      action="{{ route('events.albums.media.destroy', [$event, $album, $item]) }}"
                                      onsubmit="return confirm('Hapus media ini secara permanen? File asli dan hasil konversinya akan dihapus, dan kuota penyimpanan dikembalikan.');"
                                      class="border-t border-slate-100 pt-3">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">
                                        Hapus {{ $item->media_type === 'image' ? 'foto' : 'video' }}
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-slate-300 px-5 py-12 text-center">
                    <h3 class="font-semibold text-slate-800">Belum ada dokumentasi</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Foto dan video yang diunggah ke album ini akan muncul di sini.
                    </p>
                </div>
            @endforelse
        </div>

        <div>
            {{ $mediaItems->links() }}
        </div>
    </section>
</div>
@endsection
