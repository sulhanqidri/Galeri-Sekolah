@extends('layouts.app')

@section('page-title', 'Profil Akun')
@section('page-kicker', 'Pengaturan akun')
@section('page-description', 'Kelola informasi profil dan lihat identitas akses Anda.')

@section('content')
<div class="space-y-6">
    <nav class="ui-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>/</span>
        <span aria-current="page">Profil saya</span>
    </nav>

    <section class="grid gap-6 xl:grid-cols-[minmax(260px,0.8fr)_minmax(0,1.6fr)]">
        <aside class="space-y-5">
            <div class="ui-card ui-card--green p-6">
                <div class="flex flex-col items-center text-center">
                    <span class="ui-avatar h-20 w-20 text-2xl">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                    <h2 class="mt-4 text-xl font-semibold text-[#292D29]">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm text-[#777A70]">{{ '@'.$user->username }}</p>

                    <span class="ui-badge {{ $user->account_status === 'active' ? 'ui-badge--active' : 'ui-badge--pending' }} mt-4">
                        <i></i>{{ ucfirst($user->account_status) }}
                    </span>
                </div>

                <div class="mt-6 border-t border-[#EEF1ED] pt-5">
                    <h3 class="ui-heading ui-heading--gold">Role akun</h3>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($roles as $role)
                            <span class="ui-chip ui-chip--green">
                                {{ match ($role) {
                                    'super_admin' => 'Super Admin',
                                    'documentation_editor' => 'Editor Dokumentasi',
                                    'teacher' => 'Guru',
                                    'student' => 'Siswa',
                                    default => \Illuminate\Support\Str::headline($role),
                                } }}
                            </span>
                        @empty
                            <p class="text-sm text-[#777A70]">Role belum ditetapkan. Hubungi administrator sekolah.</p>
                        @endforelse
                    </div>
                    <p class="mt-3 text-xs leading-5 text-[#9AA19B]">Role hanya dapat ditetapkan oleh administrator yang berwenang.</p>
                </div>
            </div>

            <div class="ui-callout ui-callout--green">
                <h3 class="text-sm font-semibold">Informasi keamanan</h3>
                <p class="mt-2 text-sm leading-6">
                    Username digunakan untuk masuk ke aplikasi. Jangan membagikan password atau token aktivasi kepada orang lain.
                </p>
            </div>
        </aside>

        <div class="space-y-5">
            <section class="ui-card ui-card--gold p-6 sm:p-7">
                <div class="mb-6">
                    <h2 class="ui-heading ui-heading--gold">Informasi profil</h2>
                    <p class="ui-sub">Perbarui nama yang ditampilkan pada aplikasi.</p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="ui-label">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name" class="ui-input">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <span class="ui-label">Username login</span>
                            <div class="ui-static font-medium">{{ $user->username }}</div>
                            <p class="ui-hint">Username tidak dapat diubah dari halaman profil.</p>
                        </div>

                        <div>
                            <span class="ui-label">Email</span>
                            <div class="ui-static">{{ $user->email ?: 'Belum ditambahkan' }}</div>
                            <p class="ui-hint">Perubahan email belum tersedia.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF1ED] pt-5">
                        <p class="text-xs text-[#9AA19B]">Perubahan hanya berlaku pada nama profil.</p>
                        <button type="submit" class="ui-btn ui-btn--primary">Simpan perubahan</button>
                    </div>
                </form>
            </section>

            <section class="ui-card ui-card--green p-6 sm:p-7">
                <div class="mb-6">
                    <h2 class="ui-heading">Ganti password</h2>
                    <p class="ui-sub">Gunakan password saat ini untuk mengatur password baru akun Anda.</p>
                </div>

                @if ($errors->updatePassword->any())
                    <div role="alert" class="mb-5 rounded-xl border border-[#F1C9CC] bg-[#FEF2F2] px-4 py-3 text-sm text-[#9B1C26]">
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
                        <label for="current_password" class="ui-label">Password saat ini</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="ui-input">
                        @error('current_password', 'updatePassword')
                            <p class="ui-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="ui-label">Password baru</label>
                            <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" class="ui-input">
                            <p class="ui-hint">Minimal 8 karakter.</p>
                            @error('password', 'updatePassword')
                                <p class="ui-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="ui-label">Konfirmasi password baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password" class="ui-input">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF1ED] pt-5">
                        <p class="text-xs text-[#9AA19B]">Password lama tetap berlaku jika perubahan gagal divalidasi.</p>
                        <button type="submit" class="ui-btn ui-btn--primary">Perbarui password</button>
                    </div>
                </form>
            </section>

            <section class="ui-card ui-card--gray p-6">
                <h2 class="ui-heading">Ringkasan akun</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="ui-tile">
                        <p class="ui-tile-label">Akun dibuat</p>
                        <p class="ui-tile-value">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</p>
                    </div>
                    <div class="ui-tile">
                        <p class="ui-tile-label">Aktivasi akun</p>
                        <p class="ui-tile-value">{{ $user->activated_at?->format('d M Y, H:i') ?? 'Belum diaktifkan' }}</p>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>
@endsection
