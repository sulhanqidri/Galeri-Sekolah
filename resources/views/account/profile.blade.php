<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profil Akun - {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-3xl px-4 py-10">
        <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">
                    SMKN 1 Krangkeng
                </p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight">
                    Profil Akun
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Informasi identitas akun Galeri Sekolah.
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Keluar
                </button>
            </form>
        </header>

        @if (session('status'))
            <div role="status" class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-lg font-semibold">Identitas login</h2>
            <p class="mt-1 text-sm text-slate-500">
                Email digunakan untuk masuk dan hanya dapat diubah melalui proses verifikasi tersendiri.
            </p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-2 block text-sm font-medium">
                        Nama akun
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        maxlength="255"
                        required
                        autocomplete="name"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Email login
                    </label>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-slate-700">
                        {{ $user->email }}
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        Perubahan email belum tersedia.
                    </p>
                </div>

                <div>
                    <h3 class="text-sm font-medium">Role akun</h3>

                    @if ($roles->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($roles as $role)
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">
                                    {{ match ($role) {
                                        'super_admin' => 'Super Admin',
                                        'documentation_editor' => 'Editor Dokumentasi',
                                        'teacher' => 'Guru',
                                        'student' => 'Siswa',
                                        default => \Illuminate\Support\Str::headline($role),
                                    } }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-sm text-slate-500">
                            Role belum tersedia atau belum ditetapkan. Hubungi administrator sekolah.
                        </p>
                    @endif

                    <p class="mt-2 text-xs text-slate-500">
                        Role hanya dapat ditetapkan oleh administrator yang berwenang.
                    </p>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                    >
                        Simpan perubahan
                    </button>
                </div>
            </form>
        </section>

        <p class="mt-6 text-center text-xs text-slate-500">
            Galeri Sekolah · SMKN 1 Krangkeng
        </p>
    </main>
</body>
</html>
