# Galeri Sekolah — Landing Page (Extracted)

Folder ini adalah salinan terisolasi dari landing page Galeri Sekolah SMKN 1 Krangkeng yang diambil dari branch `feature/ui-redesign-20261218` pada commit `6d8e8ea96c60fbc3004c6d163e47f8d33b99f503`.

## Isi paket

- `resources/views/landing.blade.php` — halaman landing utama (Blade).
- `resources/views/components/public-navbar.blade.php` — navbar publik yang dipakai landing.
- `resources/css/app.css` — entry CSS Tailwind dari aplikasi sumber.
- `resources/js/app.js` — JavaScript publik dari aplikasi sumber; termasuk perilaku menu navbar.
- `public/favicon.svg` — favicon.
- `public/images/crest-smkn1-krangkeng.webp` — lambang sekolah untuk navbar.

## Penting: ini adalah paket sumber Laravel, bukan HTML statis

Halaman tetap memakai Blade dan data backend. Supaya semua fungsi bekerja, proyek Laravel yang menggunakannya perlu menyediakan:

1. Route `home` pada URL `/` yang diarahkan ke `PublicGalleryController@index`.
2. `PublicGalleryController` dengan method landing yang mengirim variabel `featuredAlbums` dan `recentEvents`.
3. Model dan relasi `Event`, `Album`, dan `Media`, serta konfigurasi `events.enabled`.
4. Named routes `public.gallery.media.file`, `public.gallery.event`, `public.gallery.index`, `dashboard`, dan bila tersedia `login`.
5. Laravel Vite + Tailwind yang sudah terpasang. File CSS/JS dalam paket ini adalah salinan dari branch sumber.
6. Aset crest berada pada lokasi publik `public/images/crest-smkn1-krangkeng.webp`.

## Integrasi ke aplikasi

Salin isi folder `resources/views` ke folder `resources/views` aplikasi, salin `public/favicon.svg` dan folder `public/images` ke folder `public`, lalu pastikan entry CSS/JS Vite yang digunakan aplikasi tetap sesuai. Jangan mengganti CSS/JS aplikasi aktif secara membabi buta jika keduanya sudah memiliki perubahan lain; bandingkan atau gabungkan terlebih dahulu.

Landing page ini tidak mengganti halaman `public-gallery.index` dan tidak menghapus fitur lain. Salinan ini disimpan di folder khusus agar dapat diambil atau dibandingkan secara terpisah.
