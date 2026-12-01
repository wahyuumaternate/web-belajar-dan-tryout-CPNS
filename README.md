# LMS Prodi Informatika

Learning Management System Program Studi Informatika, Universitas Khairun. Pembelajaran disusun ke dalam **section**
yang dipelajari berurutan: setiap section berisi **materi**, dan di akhir section ada **kuis** yang soalnya diambil
dari **bank soal**. Website tidak memiliki halaman publik — pengunjung langsung diarahkan ke halaman login.

Spesifikasi lengkap ada di [`PRD-LMS-PRODI-INFORMATIKA.md`](PRD-LMS-PRODI-INFORMATIKA.md); aturan kuis untuk dosen dan
mahasiswa ada di [`ATURAN-KUIS.md`](ATURAN-KUIS.md).

## Daftar Isi

- [Fitur](#fitur)
- [Peran & hak akses](#peran--hak-akses)
- [Tech stack](#tech-stack)
- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Konfigurasi penting](#konfigurasi-penting)
- [Deploy ke server](#deploy-ke-server)
- [Upgrade dari TIFA MALUT](#upgrade-dari-tifa-malut)
- [Pengujian](#pengujian)
- [Struktur kode](#struktur-kode)

---

## Fitur

| Modul | Isi |
| --- | --- |
| **Section & Materi** | Section berurutan; materi berupa teks (Markdown), PDF, presentasi PPTX, video (tautan YouTube/Vimeo atau unggah MP4/WebM), gambar, dan tautan. Mahasiswa menandai materi selesai; section berikutnya terbuka setelah section sebelumnya selesai. |
| **Kuis akhir section** | Satu kuis per section, wajib layar penuh dengan pengawasan (3 peringatan, batas 60 detik di luar halaman), soal & pilihan diacak, timer server, simpan otomatis, kirim otomatis saat waktu habis atau pelanggaran, nilai = benar ÷ jumlah soal × 100, nilai tertinggi yang dicatat. Lihat [`ATURAN-KUIS.md`](ATURAN-KUIS.md). |
| **Bank soal** | Pilihan ganda 2–5 opsi dengan satu kunci, gambar opsional, topik, tingkat kesulitan, status Draft/Siap/Diarsipkan, impor & ekspor Excel. Soal yang sudah dipakai di kuis terkunci. |
| **Progres & hasil** | Dashboard mahasiswa, riwayat kuis, pemantauan per mahasiswa, rekap per section, dan soal yang paling sering salah dijawab. |
| **Dashboard & laporan** | Dashboard Kaprodi (agregat), tren aktivitas mingguan, ekspor rekap mahasiswa ke Excel dan PDF. |
| **Autentikasi** | Daftar dengan NIM, login email/NIM + OTP email, Google Sign-In, lupa password, profil. |
| **Bantuan** | FAQ dan kontak admin prodi yang dikelola admin. |

## Peran & hak akses

| Peran (role) | Dapat melakukan |
| --- | --- |
| **Mahasiswa** (`mahasiswa`) | Mempelajari materi, mengerjakan kuis, melihat hasil & progres miliknya sendiri |
| **Dosen** (`dosen`) | Mengelola section, materi, kuis, dan bank soal; memantau progres & hasil kuis mahasiswa |
| **Admin** (`admin`) | Semua akses, termasuk pengguna, role, FAQ, dan kontak |
| **Kaprodi** (`kaprodi`) | Melihat dashboard statistik agregat dan mengekspor laporan (hanya-baca) |

Hak akses diatur dengan permission (Spatie Laravel Permission) dan dapat diubah admin di menu **Role & hak akses**.
Daftar permission ada di `app/Support/AppPermissions.php`. Role `admin` selalu lolos semua pengecekan.

## Tech stack

| Komponen | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.3 |
| Frontend | Blade, Tailwind CSS 3, Alpine.js, Chart.js, Vite |
| Database | MySQL (produksi); SQLite untuk lokal & pengujian |
| Role & permission | `spatie/laravel-permission` |
| Login Google | `laravel/socialite` |
| Excel / PDF | `maatwebsite/excel`, `barryvdh/laravel-dompdf` |
| ID tersamar di URL | `hashids/hashids` |
| Pengujian | PHPUnit |

---

## Menjalankan secara lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20.19+ atau 22.12+.

```sh
composer install
cp .env.example .env
php artisan key:generate

# Database: default SQLite. Untuk MySQL, ubah DB_* di .env terlebih dahulu.
touch database/database.sqlite
php artisan migrate
php artisan db:seed            # role, akun demo, contoh section/materi/kuis, FAQ
php artisan storage:link       # foto profil disimpan di disk public

npm install
composer run dev               # server, queue, log, dan Vite sekaligus
```

### Akun demo

| Akun | Password | Catatan |
| --- | --- | --- |
| `mahasiswa@example.com` | `Admin#Lokal2026` | Selalu dibuat oleh seeder |
| Nilai `DEV_LOGIN_EMAIL` | Nilai `DEV_LOGIN_PASSWORD` | Admin; hanya dibuat bila `APP_ENV=local` dan `DEV_LOGIN_EMAIL` diisi |
| `dosen@example.com` | Nilai `DEV_LOGIN_PASSWORD` | Sama seperti di atas |
| `kaprodi@example.com` | Nilai `DEV_LOGIN_PASSWORD` | Sama seperti di atas |

Login email memakai OTP yang dikirim ke email. Dengan `MAIL_MAILER=log`, kodenya ada di `storage/logs/laravel.log`.
Untuk melewati OTP saat development, set `TWO_FACTOR_ENABLED=false` (hanya berlaku bila `APP_ENV=local`).

## Konfigurasi penting

| Variabel `.env` | Fungsi |
| --- | --- |
| `APP_NAME` | Nama aplikasi (default `LMS Prodi Informatika`) |
| `DB_*` | Koneksi database |
| `MAIL_*` | Pengiriman OTP login dan reset password |
| `TWO_FACTOR_ENABLED` | `false` melewati OTP, hanya di lingkungan `local` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google Sign-In; buat OAuth client di Google Cloud Console |
| `SESSION_LIFETIME` | Masa sesi login (menit). Halaman kuis memperpanjang sesi otomatis selama dikerjakan |
| `DEV_LOGIN_EMAIL`, `DEV_LOGIN_PASSWORD` | Akun staf demo saat seeding di lokal |

### Batas unggah berkas

Batas per tipe materi diatur di `LearningMaterial::FILE_TYPES` (`app/Models/LearningMaterial.php`):

| Tipe | Format | Maksimal |
| --- | --- | --- |
| PDF | `.pdf` | 10 MB |
| Presentasi | `.pptx` | 20 MB |
| Gambar | JPG, PNG, WebP, GIF | 5 MB |
| Video | MP4, WebM | 100 MB |
| Gambar soal | JPG, PNG, WebP | 2 MB |

Batas PHP dan web server harus **lebih besar** dari batas aplikasi, misalnya `upload_max_filesize = 110M` dan
`post_max_size = 110M` di `php.ini`, serta `client_max_body_size 110m;` di Nginx. Jika tidak, unggahan video besar
gagal sebelum sampai ke aplikasi.

Semua berkas materi dan gambar soal disimpan di disk privat (`storage/app/private`) dan hanya disajikan lewat route
yang memeriksa login dan hak akses.

---

## Deploy ke server

```sh
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan optimize
```

Wajib ada di server:

1. **Scheduler** — cron setiap menit agar percobaan kuis yang waktunya habis dinilai otomatis
   (`kuis:tutup-kedaluwarsa`):

   ```
   * * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
   ```

2. **Queue worker** — `php artisan queue:work` (driver `database`), dijalankan lewat Supervisor atau sejenisnya.
3. **Backup rutin** — database **dan** `storage/app/private` (berisi seluruh berkas materi).

## Upgrade dari TIFA MALUT

Kode ini berasal dari TIFA MALUT (platform tryout sekolah kedinasan). Migrasi
`2026_11_23_000001_remove_legacy_tryout_modules` menyelaraskan database lama dengan PRD:

- **menghapus permanen** tabel modul lama: tryout, bank soal & paket lama, sekolah kedinasan, berita, dokumen,
  prediksi, peringkat, grup WhatsApp, dan notifikasi;
- mengganti kolom `users.nik` dengan `users.nim` (nilai NIK lama **tidak** dipindahkan; mahasiswa diminta mengisi NIM
  di profil);
- mengganti nama role: `peserta` → `mahasiswa`, `tutor` → `dosen`, `super-admin` → `admin`, `pimpinan` → `kaprodi`,
  dan menghapus role `polisi`/`tentara` serta permission yang tidak dipakai lagi. Penugasan role pengguna tetap terjaga.

Migrasi ini **tidak dapat di-rollback**. Sebelum menjalankan `php artisan migrate` (atau `composer run setup`, yang juga
menjalankan migrate) pada database lama:

1. Backup database dan folder `storage/`.
2. Uji migrasi pada salinan database produksi.
3. Setelah migrate, jalankan `php artisan db:seed --class=RoleSeeder --force` untuk membuat permission baru.

Pada instalasi baru migrasi ini tidak melakukan apa pun.

---

## Pengujian

```sh
php artisan test --compact            # seluruh test
php artisan test --filter=QuizFlowTest
vendor/bin/pint --dirty               # format kode PHP
```

Test memakai SQLite in-memory dan tidak menyentuh database lokal. Area utama yang diuji:

| Berkas | Cakupan |
| --- | --- |
| `tests/Feature/LearningFlowTest.php` | Kunci section berurutan, materi, tandai selesai, berkas privat |
| `tests/Feature/QuizFlowTest.php` | Kunci kuis, undian soal, simpan jawaban, timer, penilaian, kirim otomatis |
| `tests/Feature/Admin/QuestionBankTest.php` | Validasi soal, filter, penguncian, impor/ekspor Excel |
| `tests/Feature/Admin/SectionManagementTest.php` | Kelola section & materi semua tipe |
| `tests/Feature/Admin/MonitoringTest.php` | Pemantauan dosen dan batas akses Kaprodi |
| `tests/Feature/LegacyCleanupMigrationTest.php` | Migrasi pembersihan data TIFA MALUT |
| `tests/Feature/PageSmokeTest.php` | Setiap halaman tampil untuk role yang berhak |

## Struktur kode

| Lokasi | Isi |
| --- | --- |
| `app/Models` | `Section`, `LearningMaterial`, `Quiz`, `QuizAttempt`, `QuizAttemptAnswer`, `Question`, `QuestionOption`, `User`, `Faq`, `CsContact` |
| `app/Services` | `LearningProgressService` (progres & kunci section), `QuizAttemptService`, `QuizGradingService`, `LearningStatisticsService` |
| `app/Support` | `AppPermissions` (role & permission), `SectionProgress`, `SafeMarkdown` |
| `app/Http/Controllers` | Halaman mahasiswa (`SectionController`, `LearningMaterialController`, `QuizController`, `HasilController`) |
| `app/Http/Controllers/Admin` | Halaman dosen/admin (section, materi, kuis, bank soal, pemantauan, laporan, pengguna, role) |
| `resources/views/belajar`, `materi`, `kuis`, `hasil` | Tampilan mahasiswa |
| `resources/views/admin` | Tampilan pengelolaan |
| `resources/js/quiz-exam.js` | Logika halaman pengerjaan kuis (antrean jawaban, timer) |
| `routes/web.php` | Semua route; seluruhnya di bawah `/dashboard` dan wajib login |
