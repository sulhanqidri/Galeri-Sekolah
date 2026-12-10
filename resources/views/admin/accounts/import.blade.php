@extends('layouts.app')

@section('page-title', 'Import Akun')
@section('page-kicker', 'Manajemen akun')
@section('page-description', 'Unduh template, siapkan data, lalu unggah CSV untuk membuat akun Guru dan Siswa.')

@section('content')
<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.accounts.index') }}" class="hover:text-blue-700">Manajemen Akun</a>
            <span>/</span>
            <span class="text-slate-600">Import Akun</span>
        </div>
        <a href="{{ route('admin.accounts.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Kembali ke Manajemen Akun
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">1. Unduh Template Import Akun</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                        Gunakan template CSV resmi yang dapat dibuka dengan Microsoft Excel atau LibreOffice.
                        Jangan mengubah nama maupun urutan kolom pada baris header.
                    </p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                    CSV · Maks. 100 akun
                </span>
            </div>

            <div class="mt-6">
                <a href="{{ route('admin.accounts.import.template') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/>
                    </svg>
                    Unduh Template CSV
                </a>
            </div>
        </div>

        <div class="grid gap-4 p-6 sm:grid-cols-3 sm:p-7">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Kolom name</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Nama lengkap Guru atau Siswa. Kolom ini wajib diisi, maksimal 255 karakter.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Kolom email</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Email harus valid dan belum digunakan. Boleh dikosongkan.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Kolom account_type</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Isi hanya dengan <code>teacher</code> atau <code>student</code>. Nilai lain akan ditolak.
                </p>
            </article>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <div>
            <h2 class="text-lg font-bold text-slate-900">2. Unggah File CSV</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">
                Sistem memvalidasi seluruh isi file terlebih dahulu. Jika ada satu baris tidak valid, tidak ada akun yang dibuat.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.accounts.import.store') }}"
              enctype="multipart/form-data"
              class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="account-import-file" class="mb-2 block text-sm font-semibold text-slate-700">
                    Pilih file CSV
                </label>
                <input id="account-import-file"
                       type="file"
                       name="file"
                       accept=".csv,text/csv"
                       required
                       class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                <p class="mt-2 text-xs leading-5 text-slate-500">
                    Format CSV, ukuran maksimal 5 MB, maksimal 100 baris akun per unggahan.
                </p>
            </div>

            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4 4 4M4 16v4h16v-4"/>
                </svg>
                Unggah dan Buat Akun
            </button>
        </form>
    </section>

    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
        <h2 class="text-sm font-bold text-amber-900">Alur keamanan akun</h2>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm leading-6 text-amber-800">
            <li>Akun yang diimpor dibuat dengan status pending dan belum memiliki role.</li>
            <li>Pengajuan identitas Guru/Siswa dicatat sebagai menunggu verifikasi sekolah.</li>
            <li>Setelah impor berhasil, browser mengunduh CSV berisi token aktivasi. Token berlaku 24 jam dan harus dibagikan secara pribadi kepada pemilik akun.</li>
            <li>Role dan status aktif hanya diberikan melalui proses verifikasi identitas yang sudah tersedia.</li>
        </ul>
    </section>
</div>
@endsection
