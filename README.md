# E-Absensi ASN

Technical Assessment Flutter Mobile Developer · REG-2026-013 · MHIDAYATPAHLEVI

Aplikasi pegawai untuk mencatat presensi masuk dan pulang. Flutter mengambil profil, jadwal, dan status dari REST API Laravel. Portal web digunakan admin untuk mengelola pegawai, unit kerja, jadwal, serta rekap.

| Masuk | Beranda | Riwayat |
| --- | --- | --- |
| ![Login](screenshots/login.png) | ![Beranda](screenshots/home.png) | ![Riwayat](screenshots/history.png) |

Pratinjau dibuat dengan data simulasi pada widget test. Tampilan font dapat berbeda di perangkat.

## Menjalankan backend

Gunakan PHP 8.5, Composer 2, PostgreSQL, dan ekstensi PHP pdo_pgsql, pdo_sqlite, mbstring, XML, ZIP, dan GD. Jalankan dari direktori utama repository.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database PostgreSQL kosong bernama `e_presensi`, misalnya melalui `createdb e_presensi`. Sesuaikan DB_HOST, DB_PORT, DB_USERNAME dan DB_PASSWORD di `.env` dengan PostgreSQL lokal. Jangan gunakan kredensial produksi.

```bash
php artisan migrate
php artisan pegawai:buat pegawai@example.org 001 "Sari" "Staf" "Keuangan"
php artisan admin:buat admin@example.org "Administrator"
php artisan serve --host=127.0.0.1 --port=8000
```

Tentukan kata sandi uji masing-masing akun saat diminta (12–72 karakter). Masuk di aplikasi Flutter dengan akun pegawai. Akun admin dipakai pada halaman utama web di port 8000. Aset SB Admin 2 sudah disertakan.

## Menjalankan Flutter di emulator Android

Gunakan Flutter 3.47.2 dengan Dart 3.13.2, Android SDK, dan emulator Android yang aktif. Biarkan backend berjalan. Di terminal kedua dari direktori utama repository, jalankan perintah berikut.

```bash
cd mobile
flutter pub get
flutter devices
flutter run -d emulator-5554
```

Ganti `emulator-5554` sesuai hasil `flutter devices`. Emulator Android memakai host `10.0.2.2:8000` dengan jalur `/api/v1`. Untuk perangkat Android fisik yang terhubung lewat USB debugging, gunakan port forwarding.

```bash
adb reverse tcp:8000 tcp:8000
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1
```

HTTP lokal ditujukan untuk pengembangan. Gunakan HTTPS untuk server di luar lingkungan lokal.

## Cara menguji

1. Masuk sebagai pegawai. Periksa identitas dan jam kerja di Home.
2. Tekan Absen Masuk. Kartu menampilkan waktu server dan tombol berubah menjadi Absen Pulang.
3. Ketuk kartu waktu untuk melihat sisa durasi kerja. Tekan Absen Pulang di Home untuk menyelesaikan presensi. Pulang sebelum jadwal diberi penanda.
4. Buka Riwayat Absen dan pilih bulan. Jika belum ada catatan, aplikasi menampilkan pesan kosong.
5. Buka Profil untuk melihat kartu pegawai atau keluar. Gunakan pegawai uji lain jika perlu mengulangi satu siklus pada hari yang sama.

## Arsitektur dan keputusan teknis

- `mobile/lib/app/modules/home/bindings` mendaftarkan HomeController dengan GetX. Controller mengatur sesi, status proses, navigasi tab dan riwayat bulanan. Obx memperbarui tampilan saat nilai reaktif berubah.
- `mobile/lib/app/data/presensi_api.dart` menggunakan GetConnect. Token Bearer disimpan dalam memori sehingga aplikasi meminta login lagi setelah ditutup penuh.
- `backend/app/Services/CatatPresensi.php` memakai transaksi database dan penguncian baris pegawai. Batas unik pegawai dan tanggal mencegah presensi ganda. Waktu dihitung di server dalam WIB. Toleransi masuk dan jadwal pulang diatur oleh admin.
- Tabel users terhubung ke pegawai melalui user_id unik. Satu unit_kerja menaungi banyak pegawai. Presensi mengacu pada pegawai_id. Tabel jam_kerja menyimpan jadwal bersama.
- API menolak masuk berulang, pulang sebelum masuk dan pulang berulang dengan HTTP 409. Saat penyimpanan tidak terkonfirmasi, aplikasi meminta pengguna memperbarui status sebelum mencoba kembali.

## REST API

Semua jalur memakai awalan `/api/v1`. Gunakan JSON dan sertakan header Authorization Bearer setelah login.

| Metode | Jalur | Fungsi |
| --- | --- | --- |
| POST | /login | Email dan password pegawai untuk memperoleh token |
| GET | /me | Profil pegawai |
| GET | /presensi/hari-ini | Jadwal, waktu server, riwayat bulan ini, aksi berikutnya |
| POST | /presensi/masuk | Catat masuk |
| POST | /presensi/pulang | Catat pulang |
| GET | /presensi?bulan=2026-12 | Riwayat pegawai per bulan |
| POST | /logout | Cabut token |

## Pengujian dan keterbatasan

Jalankan `php artisan test --compact` dari backend. PHPUnit menggunakan SQLite dalam memori. Dari mobile, jalankan `flutter analyze` dan `flutter test test/widget_test.dart`. Tes integrasi laravel_test.dart bersifat opsional dan memerlukan server uji terisolasi di port 8027. Data dalam tes merupakan contoh fiktif.

Pengujian sebelumnya mencakup widget Flutter dan integrasi API pada database uji. Verifikasi langsung pada emulator Android belum dilakukan. Jadwal berlaku untuk semua unit. Sistem belum menghitung alpa dari kalender hari libur.

## Bantuan AI

OpenAI Codex digunakan untuk membantu implementasi Flutter GetX dan Laravel, penyusunan tampilan, penanganan kesalahan, pembuatan tes, dan dokumentasi.
