# Monitoring Kapasitas Disk VPS

## Tujuan

Fitur ini membaca kapasitas filesystem fisik yang menampung media lokal Galeri Sekolah. Angka ini terpisah dari kuota upload internal aplikasi pada \`media_storage_quotas\`.

## Yang dipantau

- Path default: \`storage/app/private\`.
- Total kapasitas filesystem.
- Ruang terpakai dan ruang kosong.
- Persentase penggunaan filesystem.
- Status normal, peringatan, atau kritis.

Nilai default dapat diatur melalui konfigurasi berikut:

- \`SERVER_STORAGE_PATH\` (default \`storage/app/private\`).
- \`SERVER_STORAGE_WARNING_PERCENTAGE\` (default \`80\`).
- \`SERVER_STORAGE_CRITICAL_PERCENTAGE\` (default \`90\`).

Ambang ini hanya memberi status/ingatan. Sistem tidak menghapus file, memangkas log, atau mengubah kuota upload secara otomatis.

## Status ambang

- Normal: di bawah 80%.
- Peringatan: 80% sampai kurang dari 90%.
- Kritis: 90% atau lebih.

Persentase mengikuti seluruh filesystem tempat \`storage/app/private\` berada. Pemakaian mencakup aplikasi, database bila satu partisi, backup, log, paket sistem, dan file lain di filesystem yang sama. Angkanya memang berbeda dari ukuran media atau kuota aplikasi.

## Pemeriksaan manual

Jalankan dari direktori aplikasi:

\`\`\`bash
php artisan server:storage-monitor
\`\`\`

Command hanya membaca statistik filesystem dan menampilkan hasil. Command tidak mengakses atau mengubah database maupun file media.

## Pemeriksaan otomatis setiap lima menit

Setelah versi kode diterapkan ke server, periksa dahulu user proses PHP-FPM. Secara default installer memakai \`www-data\`:

\`\`\`bash
ps -eo user,group,comm | grep -E 'php-fpm|php8' | grep -v grep
\`\`\`

Jika user runtime aplikasi berbeda, jalankan installer dengan nilai yang sesuai, misalnya:

\`\`\`bash
APP_RUNTIME_USER=www-data ./scripts/install-server-storage-monitor.sh
\`\`\`

Installer menjalankan pemeriksaan awal sebagai user tersebut, memasang unit systemd, lalu mengaktifkan timer. Sesuaikan \`APP_RUNTIME_USER\` dengan user PHP-FPM yang benar.

Periksa timer dan hasil pemeriksaan:

\`\`\`bash
systemctl status galeri-storage-monitor.timer --no-pager
systemctl list-timers galeri-storage-monitor.timer --no-pager
journalctl -u galeri-storage-monitor.service -n 50 --no-pager
\`\`\`

Hasil warning dan critical ditulis ke standard output/error service dan dapat dibaca melalui systemd journal. Bagian dashboard Admin juga membaca kapasitas saat halaman dibuka.

## Batasan MVP

- Belum mengirim email, Telegram, atau push notification. Tujuan notifikasi eksternal harus dipilih dan dikonfigurasi terpisah.
- Monitoring hanya membaca filesystem yang menampung \`SERVER_STORAGE_PATH\`; filesystem lain tidak dipantau.
- Tidak ada penghapusan otomatis atau tindakan pembersihan disk.
- Jika filesystem tidak dapat dibaca, dashboard menampilkan status tidak tersedia dan command keluar dengan status gagal.
- Pemeriksaan otomatis berjalan setelah systemd timer dipasang dan diaktifkan di server.

## Keamanan dan dampak data

Fitur ini read-only. Tidak membutuhkan migrasi database, tidak menambah tabel, tidak mengubah permission akun, tidak menghapus file, dan tidak memindahkan media. Unit systemd menjalankan command sebagai user runtime aplikasi yang dipilih installer.
