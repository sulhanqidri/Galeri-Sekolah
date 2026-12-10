@extends('layouts.app')

@section('page-title', 'Buat Kegiatan')
@section('page-kicker', 'Katalog kegiatan')
@section('page-description', 'Buat kegiatan dan tetapkan pengelola guru.')

@section('content')
<div class="mx-auto w-full min-w-0 max-w-3xl space-y-6">
    <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('events.index') }}" class="hover:text-blue-700">Kegiatan</a>
        <span>/</span>
        <span class="text-slate-600">Buat kegiatan</span>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900">Informasi kegiatan</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">
                Kegiatan dapat disimpan sebagai draf tanpa pengelola. Tetapkan guru aktif sebelum kegiatan dibuka.
            </p>
        </div>

        <form method="POST" action="{{ route('events.store') }}" class="space-y-5">
            @csrf
            <div>
                <label for="title" class="mb-2 block text-sm font-semibold text-slate-700">Nama kegiatan</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="180"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                @error('title')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">Deskripsi</label>
                <textarea id="description" name="description" rows="4" maxlength="5000"
                          class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts_at" class="mb-2 block text-sm font-semibold text-slate-700">Waktu mulai</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"
                           class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-3 text-sm outline-none focus:border-blue-500">
                    @error('starts_at')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="ends_at" class="mb-2 block text-sm font-semibold text-slate-700">Waktu selesai</label>
                    <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}"
                           class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-3 text-sm outline-none focus:border-blue-500">
                    @error('ends_at')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="visibility" class="mb-2 block text-sm font-semibold text-slate-700">Visibilitas informasi kegiatan</label>
                <select id="visibility" name="visibility" required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
                    <option value="internal" @selected(old('visibility', 'internal') === 'internal')>Internal</option>
                    <option value="public" @selected(old('visibility') === 'public')>Publik</option>
                </select>
                <p class="mt-2 text-xs leading-5 text-slate-400">Visibilitas publik hanya merupakan metadata pada tahap ini. Katalog publik belum dibuka; akses halaman kegiatan tetap memerlukan login dan penugasan aktif. Media di dalam kegiatan tidak otomatis menjadi publik.</p>
            </div>

            <div>
                <label for="manager_public_id" class="mb-2 block text-sm font-semibold text-slate-700">
                    Pengelola guru pertama <span class="font-normal text-slate-400">(opsional)</span>
                </label>
                <select id="manager_public_id" name="manager_public_id"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
                    <option value="">Belum ditetapkan</option>
                    @foreach ($teacherCandidates as $teacher)
                        <option value="{{ $teacher->public_id }}" @selected(old('manager_public_id') === $teacher->public_id)>
                            {{ $teacher->name }} · {{ '@'.$teacher->username }}
                        </option>
                    @endforeach
                </select>
                @error('manager_public_id')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
                @if ($teacherCandidates->isEmpty())
                    <p class="mt-2 text-sm text-amber-700">
                        Belum ada akun Guru aktif yang terverifikasi. Draf tetap dapat disimpan. Tambahkan pengelola sebelum membuka kegiatan.
                    </p>
                @else
                    <p class="mt-2 text-xs text-slate-400">
                        Pengelola dapat ditetapkan sekarang atau setelah draf dibuat.
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('events.index') }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit"
                        class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                    Simpan sebagai draf
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
