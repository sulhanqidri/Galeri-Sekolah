# MVP — Kuota dan Penggunaan Storage

## Status

Implementasi dashboard kuota internal untuk branch \`feature/storage-usage-mvp\`.

Dashboard ini membaca pencatatan penggunaan internal aplikasi. Pada implementasi saat ini, media masih disimpan menggunakan disk lokal. Dashboard ini **bukan** laporan pemakaian Cloudflare R2 dan tidak mengakses billing Cloudflare.

## Sumber data

- \`media_storage_quotas\`: sumber kebenaran kapasitas, byte terpakai, dan byte yang direservasi.
- \`media_upload_reservations\`: status reservasi upload; status \`committed\` menandakan penggunaan telah dicatat.
- \`media\`: metadata ukuran original dan hasil turunan, jenis media, serta status pemrosesan.
- \`storage_quota_histories\`: riwayat perubahan kapasitas oleh Admin.

Mekanisme reservasi dan commit tetap menggunakan \`MediaStorageQuotaService\` yang sudah ada. Dashboard tidak menghitung ulang kuota utama dari ukuran file.

## Rumus

- Terpakai: \`media_storage_quotas.used_bytes\`.
- Reservasi: \`media_storage_quotas.reserved_bytes\`.
- Dialokasikan: terpakai + reservasi.
- Sisa: kapasitas - terpakai - reservasi.
- Persentase: dialokasikan / kapasitas × 100.

Rincian ukuran foto/video mengambil jumlah original + derivative hanya dari media yang reservasinya berstatus committed. Media yang masih diproses sudah diwakili oleh reserved bytes pada ringkasan utama.

## Pengaturan kapasitas

- Kapasitas awal yang sudah ada tetap 8 GiB.
- Admin dengan permission \`storage.quota.manage\` dapat mengubah kapasitas internal dalam GiB.
- Nilai baru wajib positif dan maksimal 1.024 GiB.
- Kapasitas tidak boleh lebih kecil dari byte terpakai + reservasi aktif.
- Perubahan dilakukan dalam transaksi dengan row lock pada baris quota aplikasi yang sama dengan proses reservasi upload.
- Perubahan yang berhasil menyimpan snapshot kapasitas sebelumnya, kapasitas baru, Admin, waktu, dan alasan.
- Tabel riwayat bersifat append-only melalui trigger PostgreSQL.

Mengubah kapasitas internal tidak membuat bucket R2, mengubah limit provider, atau mengaktifkan layanan berbayar.

## Akses

Route:
- \`GET /admin/storage\` — \`admin.storage.index\`
- \`PUT /admin/storage/quota\` — \`admin.storage.update\`

Keduanya memerlukan autentikasi, akun aktif, dan permission \`storage.usage.view\`. Pengubahan kapasitas juga memerlukan \`storage.quota.manage\`. Seeder role yang sudah ada memberikan permission tersebut kepada Super Admin; Guru dan role lain tidak mendapatkannya secara default.

## Peringatan

- Normal: di bawah 80%.
- Peringatan: 80% sampai kurang dari 90%.
- Kritis: 90% atau lebih.

Peringatan ditampilkan pada halaman dashboard Admin. Backend upload tetap menolak reservasi apabila kapasitas tidak cukup.

## Batasan dan pekerjaan lanjutan

- Rekonsiliasi berkala antara database dan object storage belum termasuk.
- Cloudflare R2 belum diintegrasikan pada tugas ini.
- Dashboard tidak menampilkan rincian billing atau penggunaan provider.
- Backup dan restore storage masih menjadi pekerjaan kesiapan produksi.

## Pengujian

Pengujian feature mencakup akses Admin/Guru/guest, perhitungan sisa kuota dan peringatan, perubahan kapasitas, larangan menurunkan kapasitas di bawah penggunaan + reservasi, serta append-only riwayat.
