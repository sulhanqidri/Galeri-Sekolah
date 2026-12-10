@extends('layouts.app')

@section('page-title', 'Profil Akun')
@section('page-kicker', 'Pengaturan akun')
@section('page-description', 'Kelola informasi profil dan lihat identitas akses Anda.')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('dashboard') }}" class="transition hover:text-blue-700">Dashboard</a>
        <span>/</span>
        <span class="text-slate-600">Profil Saya</span>
    </div>

    <section class="grid gap-6 xl:grid-cols-[minmax(260px,0.8fr)_minmax(0,1.6fr)]">
        <aside class="space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col items-center text-center">
                    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-blue-50 text-2xl font-extrabold text-blue-700 ring-1 ring-inset ring-blue-100">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                    </div>
                    <h2 class="mt-4 text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ '@'.$user->username }}</p>

                    <span class="mt-4 inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold {{ $user->account_status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $user->account_status === 'active' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ ucfirst($user->account_status) }}
                    </span>
                </div>

                <div class="mt-6 border-t border-slate-100 pt-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Role akun</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($roles as $role)
                            <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                                {{ match ($role) {
                                    'super_admin' => 'Super Admin',
                                    'documentation_editor' => 'Editor Dokumentasi',
                                    'teacher' => 'Guru',
                                    'student' => 'Siswa',
                                    default => \Illuminate\Support\Str::headline($role),
                                } }}
                            </span>
                        @empty
                            <p class="text-sm text-slate-500">Role belum ditetapkan. Hubungi administrator sekolah.</p>
                        @endforelse
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-400">
                        Role hanya dapat ditetapkan oleh administrator yang berwenang.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-5">
                <h3 class="text-sm font-bold text-blue-900">Informasi keamanan</h3>
                <p class="mt-2 text-sm leading-6 text-blue-800/80">
                    Username digunakan untuk masuk ke aplikasi. Jangan membagikan password atau token aktivasi kepada orang lain.
                </p>
            </div>
        </aside>

        <div class="space-y-5">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
                <div class="mb-6">
                    <h2 class="text-lg font-bold text-slate-900">Informasi profil</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Perbarui nama yang ditampilkan pada aplikasi.
                    </p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                            Nama lengkap
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            maxlength="255"
                            required
                            autocomplete="name"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                        >
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Username login</label>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700">
                                {{ $user->username }}
                            </div>
                            <p class="mt-2 text-xs text-slate-400">Username tidak dapat diubah dari halaman profil.</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                {{ $user->email ?: 'Belum ditambahkan' }}
                            </div>
                            <p class="mt-2 text-xs text-slate-400">Perubahan email belum tersedia.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <p class="text-xs text-slate-400">Perubahan hanya berlaku pada nama profil.</p>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20"
                        >
                            Simpan perubahan
                        </button>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
                <div class="mb-6">
                    <h2 class="text-lg font-bold text-slate-900">Ganti password</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Gunakan password saat ini untuk mengatur password baru akun Anda.
                    </p>
                </div>

                @if ($errors->updatePassword->any())
                    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Password belum berhasil diperbarui.</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">
                            @foreach ($errors->updatePassword->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="mb-2 block text-sm font-semibold text-slate-700">
                            Password saat ini
                        </label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                        >
                        @error('current_password', 'updatePassword')
                            <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">
                                Password baru
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                            >
                            <p class="mt-2 text-xs text-slate-400">Minimal 8 karakter.</p>
                            @error('password', 'updatePassword')
                                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">
                                Konfirmasi password baru
                            </label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                            >
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <p class="text-xs text-slate-400">
                            Password lama tetap berlaku jika perubahan gagal divalidasi.
                        </p>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20"
                        >
                            Perbarui password
                        </button>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900">Ringkasan akun</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Akun dibuat</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">
                            {{ $user->created_at?->format('d M Y, H:i') ?? '—' }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Aktivasi akun</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">
                            {{ $user->activated_at?->format('d M Y, H:i') ?? 'Belum diaktifkan' }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>
@endsection
