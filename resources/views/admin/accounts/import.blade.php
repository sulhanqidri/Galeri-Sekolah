@extends('layouts.app')

@section('page-title', 'Import Akun')
@section('page-kicker', 'Manajemen akun')
@section('page-description', 'Unduh template Excel, isi data Guru dan Siswa, lalu simpan lembar Data Akun sebagai CSV UTF-8 untuk diunggah.')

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
                        Template Excel memiliki format warna, petunjuk, dan pilihan jenis akun.
                        Isi lembar Data Akun, lalu simpan lembar tersebut sebagai CSV UTF-8 sebelum proses import.
                        Nama dan urutan header harus tetap dipertahankan.
                    </p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                    Excel (.xlsx) · Maks. 100 akun
                </span>
            </div>

            <div class="mt-6">
                <a href="{{ route('admin.accounts.import.template') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/>
                    </svg>
                    Unduh Template Excel (.xlsx)
                </a>
            </div>
        </div>

        <div class="grid gap-4 p-6 sm:grid-cols-3 sm:p-7">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Nama Lengkap <code>(name)</code></h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Nama lengkap Guru atau Siswa. Kolom ini wajib diisi, maksimal 255 karakter.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Email <code>(email)</code></h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Email harus valid dan belum digunakan. Boleh dikosongkan.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Jenis Akun <code>(account_type)</code></h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Pilih <code>teacher</code> untuk Guru atau <code>student</code> untuk Siswa melalui dropdown
                    pada template Excel.
                </p>
            </article>
        </div>

        <div class="mx-6 mb-6 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4 sm:mx-7">
            <p class="text-sm font-bold text-indigo-950">Contoh pengisian</p>
            <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-indigo-700">name</p>
                    <p class="mt-1 font-semibold text-slate-800">Budi Santoso</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-indigo-700">email</p>
                    <p class="mt-1 font-semibold text-slate-800">budi@sekolah.sch.id</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-indigo-700">account_type</p>
                    <p class="mt-1 font-semibold text-slate-800">teacher</p>
                </div>
            </div>
            <p class="mt-3 text-xs leading-5 text-indigo-800">
                Contoh ini hanya panduan. Baris data yang diunggah harus berisi akun sebenarnya.
            </p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <div>
            <h2 class="text-lg font-bold text-slate-900">2. Simpan sebagai CSV lalu unggah</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">
                Setelah mengisi lembar Data Akun di Excel, pilih Save As / Simpan Sebagai dan gunakan format
                <strong>CSV UTF-8</strong>. Unggah file CSV tersebut di bawah. Sistem memvalidasi seluruh isi
                terlebih dahulu; jika ada satu baris tidak valid, tidak ada akun yang dibuat.
            </p>
        </div>

        <div id="account-import-feedback"
             class="hidden rounded-xl border px-4 py-3 text-sm"
             role="status"
             aria-live="polite"></div>

        @error('file')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                {{ $message }}
            </div>
        @enderror

        <form id="account-import-form"
              method="POST"
              action="{{ route('admin.accounts.import.store') }}"
              enctype="multipart/form-data"
              class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="account-import-file" class="mb-2 block text-sm font-semibold text-slate-700">
                    Pilih file hasil simpan sebagai CSV UTF-8
                </label>
                <input id="account-import-file"
                       type="file"
                       name="file"
                       accept=".csv,text/csv"
                       required
                       class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                <p class="mt-2 text-xs leading-5 text-slate-500">
                    Format CSV UTF-8, ukuran maksimal 5 MB, maksimal 100 akun. Pemisah koma dan titik koma didukung.
                </p>
            </div>

            <button id="account-import-submit" type="submit"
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

<script>
(() => {
    const form = document.getElementById('account-import-form');
    const feedback = document.getElementById('account-import-feedback');
    const submitButton = document.getElementById('account-import-submit');

    if (!form || !feedback || !submitButton) {
        return;
    }

    const showFeedback = (type, message) => {
        feedback.className = 'whitespace-pre-line rounded-xl border px-4 py-3 text-sm ' + (
            type === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : 'border-rose-200 bg-rose-50 text-rose-800'
        );
        feedback.textContent = message;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submitButton.disabled) {
            return;
        }

        submitButton.disabled = true;
        submitButton.classList.add('cursor-wait', 'opacity-60');
        const originalButtonHtml = submitButton.innerHTML;
        submitButton.textContent = 'Memproses import...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const contentType = response.headers.get('content-type') || '';

            if (response.ok && contentType.includes('text/csv')) {
                const blob = await response.blob();

                if (blob.size === 0) {
                    throw new Error('File token aktivasi kosong. Periksa hasil import sebelum mencoba lagi.');
                }

                const disposition = response.headers.get('content-disposition') || '';
                const filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
                const filename = filenameMatch
                    ? filenameMatch[1]
                    : 'Token_Aktivasi_Import_Akun.csv';

                const downloadUrl = URL.createObjectURL(blob);
                const downloadLink = document.createElement('a');
                downloadLink.href = downloadUrl;
                downloadLink.download = filename;
                document.body.appendChild(downloadLink);
                downloadLink.click();
                downloadLink.remove();
                window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1500);

                const importedCount = response.headers.get('X-Import-Count') || '0';
                showFeedback(
                    'success',
                    'Import berhasil. ' + importedCount + ' akun dibuat. File token aktivasi sudah diunduh. Simpan file token tersebut dan jangan unggah ulang file yang sama.'
                );
                form.reset();
                return;
            }

            const payload = contentType.includes('application/json')
                ? await response.json()
                : null;

            const validationMessages = payload && payload.errors
                ? Object.values(payload.errors).flat()
                : [];

            const validationSummary = validationMessages.length
                ? validationMessages.slice(0, 5).join('\n')
                    + (validationMessages.length > 5
                        ? '\nDan ' + (validationMessages.length - 5) + ' kesalahan lainnya.'
                        : '')
                : '';

            const message = validationSummary
                || payload?.message
                || (response.redirected
                    ? 'Sesi login mungkin sudah berakhir. Muat ulang halaman lalu login kembali.'
                    : 'Import gagal. Tidak ada akun yang dinyatakan berhasil dibuat. Periksa file dan coba lagi.');

            showFeedback('error', message);
        } catch (error) {
            showFeedback(
                'error',
                error instanceof Error
                    ? error.message
                    : 'Terjadi kesalahan saat mengirim file. Periksa koneksi dan status akun sebelum mencoba ulang.'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.classList.remove('cursor-wait', 'opacity-60');
            submitButton.innerHTML = originalButtonHtml;
        }
    });
})();
</script>
@endsection
