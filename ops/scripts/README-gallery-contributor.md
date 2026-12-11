# Galeri Contributor Setup

Skrip ini menyiapkan role akun `gallery_contributor`, izin membuat album/upload media, dan akun `osis` sebagai contoh pengguna yang ditugaskan pada kegiatan tertentu.

## Cakupan

- Role akun: `gallery_contributor`.
- Role keanggotaan kegiatan: `contributor`.
- Akun contoh: `osis`.
- Penugasan contoh: event ID `2` (Perkemahan Pancawaluya).
- Tidak memberikan hak moderator, manager kegiatan, atau administrator.
- Auto-approval berlaku hanya saat akun `gallery_contributor` memiliki contributor membership aktif pada event yang sama.
- Password awal diminta secara interaktif dan tidak dicetak ke terminal.

## Ambil skrip di server tanpa checkout atau merge branch aplikasi

Jalankan di server Galeri Sekolah:

```bash
cd /var/www/galeri-sekolah

git fetch origin feature/gallery-contributor-installer
git show FETCH_HEAD:ops/scripts/setup-gallery-contributor.sh > /root/galeri-contributor-setup.sh
chmod 700 /root/galeri-contributor-setup.sh

sha256sum /root/galeri-contributor-setup.sh
bash -n /root/galeri-contributor-setup.sh
```

Checksum skrip yang disimpan di repository:

`7d7b22cdb2daf15d42757d6dd8619a60febe95232141be5491eb87e15601e299`

Jika checksum berbeda, jangan jalankan skrip. Pastikan file berhasil diambil utuh.

## Eksekusi

Setelah meninjau skrip dan memastikan snapshot kode server sesuai dengan pola pemeriksaannya:

```bash
cd /var/www/galeri-sekolah
bash /root/galeri-contributor-setup.sh
```

Skrip membuat backup file yang akan diubah di `/root/galeri-sekolah-backups/`. Skrip tidak melakukan checkout, pull, merge, atau push kode aplikasi. Perubahan kode dan data terjadi hanya jika skrip dieksekusi.

## Catatan penting

Skrip ini menargetkan struktur aplikasi Galeri Sekolah yang diperiksa pada Desember 2026. Periksa ulang diff dan backup sebelum menjalankannya pada snapshot kode yang berbeda. Skrip mengasumsikan event ID 2 masih merupakan kegiatan terbuka dan user ID 1 masih akun administrator yang berwenang.