# Deployment Poliklinik dengan Docker Compose

Gunakan Docker Engine dengan BuildKit, Docker Compose v2.35.1 dan Tailscale aktif di host. Jalankan perintah dari root proyek. Hanya Nginx yang menerbitkan port pada IPv4 Tailscale host. PHP-FPM dan MariaDB tetap privat. Build membutuhkan akses ke registry, repositori Debian, Composer, npm dan Bunny Fonts.

## Konfigurasi pertama

Gunakan direktori proyek baru di host tujuan. Jangan menyalin database, direktori storage atau .env pengembangan. Gunakan nama proyek Compose yang unik dan tetap untuk instalasi ini. Contoh berikut menggunakan nama bawaan poliklinik.

```sh
umask 077
test ! -e .env.docker && cp .env.docker.example .env.docker
chmod 600 .env.docker
```

Simpan alamat aktual dan seluruh konfigurasi privat hanya di `.env.docker` pada server. Jangan isi template di repositori. Jangan commit atau bagikan berkas server.

- Pastikan Tailscale tersambung sebelum menjalankan Compose. Isi `TAILSCALE_IP` dengan IPv4 server dari `tailscale ip -4`. Jangan gunakan alamat wildcard atau LAN.
- Gunakan `APP_PORT=8085` atau port lain yang tersedia. Compose membentuk `APP_URL` otomatis sebagai `http://${TAILSCALE_IP}:${APP_PORT:-8085}`. Tidak perlu mengatur URL terpisah.
- Isi `DB_DATABASE` dan `DB_USERNAME` khusus aplikasi. Gunakan akun non-root. Buat APP_KEY dengan awalan base64: diikuti hasil `openssl rand -base64 32`. Jalankan `openssl rand -hex 32` dua kali untuk DB_PASSWORD dan MARIADB_ROOT_PASSWORD yang berbeda. Pertahankan APP_KEY saat memperbarui aplikasi.

Gunakan shell bersih tanpa variabel yang menimpa .env.docker. Variabel shell lebih diutamakan oleh Compose. Gunakan --env-file pada setiap perintah. Hindari mencetak konfigurasi yang sudah diinterpolasi.

```sh
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker build --pull app web
docker volume ls --filter label=com.docker.compose.project=poliklinik
```

## Inisialisasi database kosong

Pastikan nama proyek belum digunakan dan volume poliklinik_db-data serta poliklinik_app-storage belum ada. Jika sudah ada, hentikan prosedur instalasi baru dan periksa kepemilikan volume. MariaDB hanya membaca kredensial inisialisasi saat volume kosong.

```sh
docker compose --env-file .env.docker up -d --wait db
docker compose --env-file .env.docker run --rm --no-deps app php artisan migrate --force
docker compose --env-file .env.docker run --rm --no-deps app php artisan migrate:status
```

Lanjutkan hanya jika semua 15 migrasi berstatus Ran. Tidak ada seeding atau akun bawaan. Jika migrasi gagal, hentikan proses dan periksa ledger serta skema sebelum tindakan lanjutan. DDL MariaDB dapat diterapkan sebagian. Jangan menghapus volume atau menjalankan reset.

```sh
docker compose --env-file .env.docker up -d --wait
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker exec web nginx -t
docker compose --env-file .env.docker exec web wget -qO /dev/null http://127.0.0.1/up
```

Periksa ketiga layanan healthy. Healthcheck memeriksa InnoDB, ping FastCGI dan endpoint Laravel /up. Periksa status migrasi secara terpisah untuk memverifikasi koneksi database aplikasi.

## Akses HTTP melalui Tailscale

Batasi akses ke port aplikasi dengan kebijakan akses tailnet dan firewall host. HTTP mengandalkan enkripsi tunnel Tailscale. Cookie sesi menggunakan HttpOnly dan SameSite=Lax dengan Secure dinonaktifkan. Jangan menerbitkan port aplikasi ke internet.

1. Periksa `docker compose --env-file .env.docker port web 80`. Pastikan hanya IPv4 Tailscale dan port pilihan yang tampil. Jangan bagikan hasilnya.
2. Dari perangkat tailnet yang diizinkan, buka origin HTTP aplikasi pada jalur `/up` dan `/login`. Pastikan keduanya merespons 200.
3. Gunakan akun yang disiapkan secara resmi. Pastikan sesi bertahan saat membuka profil dan URL aset lokal memakai skema, host serta port yang sama.

Akun yang dibuat image MariaDB memiliki hak migrasi pada skema aplikasi. Batasi hak runtime sebelum rilis dengan tetap mempertahankan definer trigger.

## Operasi

Volume db-data menyimpan MariaDB dan app-storage menyimpan sesi file serta berkas Laravel. Cadangkan keduanya dan uji pemulihan terpisah sebelum perubahan. Gunakan `docker compose --env-file .env.docker stop` untuk menghentikan layanan tanpa menghapus data. Untuk pembaruan, pertahankan nama proyek, bangun ulang kedua image dari revisi yang sama dan tinjau migrasi secara manual saat penulisan dihentikan. Restart tidak menjalankan migrasi. Jika perlu kembali ke image sebelumnya, verifikasi kompatibilitas skema terlebih dahulu. Pemulihan data memerlukan persetujuan terpisah.
