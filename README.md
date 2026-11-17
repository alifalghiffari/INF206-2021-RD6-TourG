# TourG 3.0 — Tournament Gampong

Proyek Rekayasa Perangkat Lunak RD6 tahun 2021. TourG membantu pengguna
mengajak teman bermain Tennis atau Badminton. Usulkan dua jam untuk
menentukan jadwal bersama dan simpan lokasi cadangan bila perlu.
Di Lapangan Terbuka, cari sesi dengan tempat kosong atau terbitkan slot
untuk sesi yang kamu adakan.

Lihat [catatan rilis](CHANGELOG.md) dan [desain Figma](https://www.figma.com/design/avLTa2HD98hehXHsGA27Yi?node-id=19-468).
Figma dapat memerlukan akses ke workspace desain.

## Jalankan di Windows

Siapkan PHP 8.3 atau lebih baru dan Composer 2. Aktifkan ekstensi PHP
yang disyaratkan Composer, termasuk OpenSSL, Fileinfo, Mbstring, serta
PDO SQLite untuk langkah di bawah. Aset antarmuka tersedia di `app/public`.

Buka PowerShell di folder hasil ekstrak yang memuat README ini.

```powershell
cd app
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate
php artisan tourg:user pemain1 pemain1@example.test
php artisan tourg:user pemain2 pemain2@example.test
php artisan serve
```

Perintah pembuatan akun meminta nama dan kata sandi. Gunakan kata sandi unik
yang panjangnya minimal 12 karakter. Buka http://127.0.0.1:8000, masuk
sebagai pemain pertama, lalu pilih olahraga dan kirim ajakan ke username
pemain kedua. Masuk sebagai pemain kedua untuk menjawab dari Pemberitahuan.
Tambahkan opsi `--admin` saat membuat akun jika perlu akses ke `/admin`.

### Database lama atau MySQL

Jika sudah memiliki database TourG, salin cadangannya sebelum menjalankan
migrasi. Pertahankan konfigurasi koneksi milik Anda dan jalankan
`php artisan migrate`. Untuk MySQL, isi `DB_CONNECTION=mysql`,
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`
di file `.env` serta aktifkan PDO MySQL. Jika tabel `users` berisi username
ganda, selesaikan duplikatnya sebelum menambahkan indeks unik. Permainan
lama tetap ditampilkan dari tabel `games` milik pengguna. Ajakan baru
menggunakan tabel `game_invitations`.

Jika ada instalasi yang pernah memakai kunci atau kata sandi contoh dari
repositori lama, buat kunci baru, ganti kata sandi akun terkait, dan
akhiri sesi lama. Gunakan `APP_DEBUG=false` untuk instalasi publik dan
`SESSION_SECURE_COOKIE=true` saat tersedia HTTPS.

## Tes

Jalankan dari folder `app`. Tes menggunakan SQLite dalam memori.

```powershell
php vendor/bin/phpunit
composer audit --locked
```
