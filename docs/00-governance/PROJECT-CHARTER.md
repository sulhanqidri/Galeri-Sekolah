# Project Charter — Galeri Sekolah

## 1. Identitas

- **Nama aplikasi:** Galeri Sekolah
- **Institusi awal:** SMKN 1 Krangkeng
- **Repository:** `sulhanqidri/Galeri-Sekolah`
- **Jenis:** Aplikasi web arsip dokumentasi sekolah
- **Status:** Blueprint / belum memasuki implementasi aplikasi

## 2. Latar belakang

Dokumentasi kegiatan sekolah tersebar di perangkat panitia, guru, dan siswa. Aplikasi ini menjadi tempat terpusat untuk mengumpulkan, mengelompokkan, meninjau, dan menampilkan dokumentasi dengan pengendalian akses serta kapasitas penyimpanan.

## 3. Tujuan

1. Memudahkan guru dan siswa mengirim dokumentasi kegiatan.
2. Membantu tim dokumentasi mengkurasi kontribusi dari banyak perangkat.
3. Menyimpan dokumentasi berdasarkan tahun, kegiatan, dan album.
4. Memisahkan arsip master dari media yang ditampilkan di galeri.
5. Memberikan pilihan publikasi publik atau internal.
6. Menekan penggunaan disk VPS dan menjaga penggunaan R2 dalam kuota gratis selama memungkinkan.
7. Menyediakan audit trail untuk aktivitas penting.

## 4. Pengguna dan tanggung jawab

| Peran | Tanggung jawab dan hak |
|---|---|
| Pengunjung | Melihat media yang memang dipublikasikan untuk umum |
| Siswa | Mengunggah media ke kegiatan/album yang diizinkan; melihat status kontribusi |
| Guru | Mengunggah media; mengelola kegiatan/album bila mendapat penugasan |
| Editor dokumentasi | Memeriksa, menolak, menyetujui, dan mengatur publikasi |
| Super Admin | Mengelola akun, role, kegiatan, kebijakan kuota, storage, dan audit |

Role tidak boleh menjadi satu-satunya pemeriksaan akses. Akses terhadap kegiatan juga harus memeriksa penugasan/keanggotaan pengguna.

## 5. Ruang lingkup MVP

- Login dan pengelolaan akun.
- Role dan permission.
- Data kegiatan sekolah.
- Album kegiatan.
- Upload multi-file foto/video langsung ke object storage.
- Validasi file dan batas ukuran.
- Status upload dan pemrosesan.
- Konversi foto dan video melalui background queue.
- Moderasi dan persetujuan publikasi.
- Galeri publik dan galeri internal.
- Riwayat kontribusi pengguna.
- Dashboard kuota dan penggunaan storage.
- Audit log untuk tindakan penting.

## 6. Di luar ruang lingkup MVP

- Aplikasi native Android/iOS.
- AI face recognition atau identifikasi otomatis siswa.
- Live streaming.
- Cloudflare Stream atau layanan media berbayar.
- Sistem berbagi file publik tanpa autentikasi untuk media privat.
- Multi-sekolah / SaaS multi-tenant.
- Penghapusan otomatis arsip master berdasarkan usia.

Fitur di luar ruang lingkup dapat dipertimbangkan melalui perubahan kebutuhan dan ADR.

## 7. Kriteria keberhasilan awal

- Pengguna yang berwenang dapat mengunggah media tanpa mengalirkan file melalui disk VPS.
- File belum disetujui tidak tampil pada galeri publik.
- Foto/video diproses di background dan statusnya dapat dipantau.
- File master tidak dihapus sebelum salinan arsip diverifikasi.
- Kuota pengguna dan batas proyek ditegakkan di backend.
- Penggunaan storage dapat direkonsiliasi dengan object storage.
- Backup dan prosedur pemulihan telah diuji.
- Tampilan berfungsi baik pada HP dan desktop.

## 8. Prinsip pelaksanaan

- Utamakan privasi dan keselamatan siswa.
- Terapkan least privilege.
- Default media baru adalah privat.
- Tidak ada kredensial di repository publik.
- Tidak ada media atau data pribadi siswa di repository.
- Gunakan fitur gratis terlebih dahulu dan cegah biaya tak disengaja.
- Lakukan deployment secara bertahap setelah pengujian.
