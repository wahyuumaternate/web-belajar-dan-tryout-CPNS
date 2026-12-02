# Tutorial Deploy — Tongkrongan IT (Belajar & Tryout SKD CPNS)

Dokumen ini menjelaskan cara deploy aplikasi ke server production, baik otomatis
(lewat GitHub Actions) maupun manual (lewat SSH).

## 1. Arsitektur deploy

- **Repo**: `https://github.com/wahyuumaternate/web-belajar-dan-tryout-CPNS`
- **Branch production**: `master`.
- **Server & path aplikasi**: ditentukan oleh GitHub Secrets `VPS_HOST`,
  `VPS_USER`, `VPS_PORT`, `VPS_APP_PATH` (contoh path: `/var/www/tryout-cpns`).
  Tidak di-hardcode di repo; kalau server pindah, cukup ganti secrets.
- **Workflow**: `.github/workflows/deploy.yml`
  1. Job `test`: `composer install`, `npm run build`, `php artisan test`.
  2. Job `deploy` (hanya jika test lolos): build asset → `rsync` ke server →
     jalankan `deploy/deploy.sh` lewat SSH.
  Selama secrets `VPS_*` belum diisi, job deploy otomatis **dilewati** (test tetap jalan).

File yang **tidak pernah** diupload: `.git/`, `.github/`, `.env`, `storage/`,
`vendor/`, `node_modules/`, `public/storage`, serta folder sumber PDF
`PAKET BELAJAR DAN SOAL/` dan `SOAL & LATIHAN/` (besar & berlisensi, juga tidak ada di Git).

### Secrets GitHub yang dibutuhkan

Isi di **Settings → Secrets and variables → Actions**:

| Secret | Isi |
| --- | --- |
| `VPS_HOST` | IP/domain server |
| `VPS_USER` | User SSH (mis. `root` atau `deploy`) |
| `VPS_PORT` | Port SSH, biasanya `22` |
| `VPS_APP_PATH` | Path aplikasi di server, mis. `/var/www/tryout-cpns` |
| `VPS_SSH_KEY` | Private key SSH yang public key-nya ada di `~/.ssh/authorized_keys` server |
| `VPS_KNOWN_HOSTS` | Hasil `ssh-keyscan -p PORT HOST` |

## 2. Deploy otomatis (cara normal)

```bash
git push origin master
```

Pantau di tab **Actions**. Sebelum push, pastikan lolos lokal:

```bash
php artisan test --compact
vendor/bin/pint --dirty
npm run build
```

Re-deploy komit yang sama: **Actions → Tryout SKD CPNS CI/CD → Run workflow**.

## 3. Deploy manual (lewat SSH)

Dipakai bila workflow belum disetel/gagal. Ganti `user@SERVER_IP` dan path.

```bash
# 1. Build asset di lokal (public/build tidak ada di Git)
npm run build

# 2. Upload kode
rsync -az --delete \
  --exclude='.git/' --exclude='.github/' --exclude='.env' \
  --exclude='storage/' --exclude='vendor/' --exclude='node_modules/' \
  --exclude='public/storage' --exclude='public/hot' \
  --exclude='bootstrap/cache/*.php' \
  --exclude='PAKET BELAJAR DAN SOAL/' --exclude='SOAL & LATIHAN/' \
  ./ user@SERVER_IP:/var/www/tryout-cpns/

# 3. Jalankan skrip deploy
ssh user@SERVER_IP 'cd /var/www/tryout-cpns && bash ./deploy/deploy.sh'

# 4. Hak akses storage & cache
ssh user@SERVER_IP 'chown -R www-data:www-data /var/www/tryout-cpns/storage /var/www/tryout-cpns/bootstrap/cache'
```

> **Dry-run dulu** untuk melihat file yang akan berubah/terhapus: tambahkan
> `-n --itemize-changes` pada perintah rsync di atas.

## 4. Apa yang dilakukan `deploy/deploy.sh`

Jalan **di server** setelah file terupload:

1. `php artisan down` (otomatis `up` lagi di akhir lewat `trap`, walau gagal di tengah).
2. `composer install --no-dev --optimize-autoloader`.
3. `php artisan migrate --force`.
4. `optimize:clear` lalu `config:cache`, `route:cache`, `view:cache`.
5. `chmod -R ug+rwX storage bootstrap/cache`.
6. `php artisan storage:link || true` (pesan "link already exists" normal).
7. `php artisan queue:restart` agar worker antrean memakai kode baru.

## 5. Setup server pertama kali

Hanya sekali saat server masih kosong. Kebutuhan: PHP 8.3 (ekstensi `mbstring`,
`pdo_mysql`/`pdo_pgsql`, `gd`, `zip`, `bcmath`), Composer, Node 20, MySQL/PostgreSQL,
Nginx/Apache dengan document root ke `public/`, dan HTTPS.

```bash
ssh user@SERVER_IP
cd /var/www/tryout-cpns

# 1. .env (tidak pernah diupload, buat manual) — lihat bagian 7
cp .env.example .env
php artisan key:generate
nano .env

# 2. Dependency
composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev
npm ci && npm run build

# 3. Migrasi + data awal — lihat bagian 6
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force

# 4. Akun super admin pertama — lihat bagian 8

# 5. Cache & storage
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan storage:link
chown -R www-data:www-data storage bootstrap/cache
```

### Scheduler (wajib)

Percobaan tryout yang waktunya habis ditutup & dinilai otomatis oleh perintah
terjadwal `kuis:tutup-kedaluwarsa` (tiap menit). Tambahkan cron (`crontab -e -u www-data`):

```
* * * * * cd /var/www/tryout-cpns && php artisan schedule:run >> /dev/null 2>&1
```

### Queue worker

`QUEUE_CONNECTION=database`. Jalankan worker lewat Supervisor/systemd:

```
php /var/www/tryout-cpns/artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

## 6. Isi data awal

Semua seeder di bawah **tanpa Faker**, aman dijalankan di production dan aman
diulang (bagian yang sudah ada dilewati), kecuali yang ditandai ⚠️.

```bash
php artisan db:seed --class=RoleSeeder --force        # peran super-admin & peserta
php artisan db:seed --class=SkdDemoSeeder --force     # ambang batas, instansi contoh, bank soal + "Tryout SKD 1", berita BKN (bila masih kosong)
php artisan db:seed --class=HelpDemoSeeder --force    # FAQ & kontak CS (bila masih kosong)
```

Seeder lain yang berguna:

| Seeder | Fungsi |
| --- | --- |
| `SkdQuestionBankSeeder` ⚠️ | **Menghapus semua soal, tryout, dan percobaan**, lalu mengisi ulang bank soal (1.089 soal dari `database/seeders/data/*.json`) + "Tryout SKD 1". Jangan dijalankan bila peserta sudah mengerjakan tryout. |
| `SimulasiCpns2024QuestionSeeder` | Menambahkan soal TWK/TIU Simulasi CPNS 2024 tanpa menghapus soal lain (tidak menggandakan). |
| `BknNewsSeeder` | Mengisi/memperbarui berita dari rilis resmi BKN. |
| `PaketBelajarMaterialSeeder` ⚠️ | **Menghapus semua materi** lalu mengunggah 18 PDF bab. Butuh folder `PAKET BELAJAR DAN SOAL/` di akar project — upload manual dulu: `rsync -az "PAKET BELAJAR DAN SOAL/" user@SERVER_IP:"/var/www/tryout-cpns/PAKET BELAJAR DAN SOAL/"` |

**Jangan** jalankan `DatabaseSeeder` di production: ia juga membuat akun demo
`peserta@example.com` dengan password bawaan.

Setelah seed:

```bash
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 7. Variabel `.env` penting di production

| Variabel | Keterangan |
| --- | --- |
| `APP_NAME` | `"Tongkrongan IT"` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | URL publik HTTPS, mis. `https://bismillah-pns.heartware.digital` |
| `DB_CONNECTION`, `DB_*` | `mysql` atau `pgsql` beserta kredensialnya. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Dari Google Cloud Console (OAuth client "Web application"). **Wajib** — peserta hanya bisa masuk lewat Google. |
| `GOOGLE_REDIRECT_URI` | `${APP_URL}/auth/google/callback` — harus sama persis dengan "Authorized redirect URI" di Google Console. |
| `MAIL_MAILER`, `MAIL_*` | SMTP sungguhan. Kode OTP login super admin dikirim lewat email; dengan `log` OTP tidak terkirim. |
| `TWO_FACTOR_ENABLED` | `true` (default) = login super admin wajib OTP. `false` hanya sementara selama SMTP belum siap. |
| `QUEUE_CONNECTION` | `database` (butuh queue worker, bagian 5). |

**Setiap kali `.env` diubah**, jalankan `php artisan config:cache`.

## 8. Akun

- **Peserta** tidak perlu dibuatkan akun: cukup klik **Masuk dengan Google**,
  akun langsung aktif tanpa persetujuan.
- **Super admin** masuk dengan email + kata sandi (+ OTP email) lewat bagian
  "Masuk sebagai super admin" di halaman login. Buat akun pertama di server:

```bash
php artisan tinker
```

```php
$admin = \App\Models\User::updateOrCreate(
    ['email' => 'admin@contoh.id'],
    ['name' => 'Super Admin', 'password' => 'ISI_PASSWORD_KUAT']
);
$admin->forceFill(['email_verified_at' => now(), 'status' => 'aktif'])->save();
$admin->syncRoles(['super-admin']);
```

Hanya ada dua peran: `super-admin` dan `peserta`
(`App\Support\AppPermissions::SYSTEM_ROLES`). Super admin tidak bisa masuk lewat Google.

> Kirim password sebagai teks polos. Di WhatsApp, backtick tunggal ikut
> terkirim dan membuat login gagal bila di-copy-paste.

## 9. Troubleshooting cepat

- **Push ke `master` tidak ter-deploy** → cek tab Actions: test gagal, secrets
  `VPS_*` belum diisi/salah, atau `VPS_KNOWN_HOSTS` tidak cocok dengan host key server.
- **"Masuk dengan Google" error `redirect_uri_mismatch`** → `GOOGLE_REDIRECT_URI`
  tidak sama dengan URI di Google Console (perhatikan `https` dan tanpa garis miring di akhir), lalu `config:cache`.
- **Super admin tidak menerima OTP** → `MAIL_MAILER` masih `log` atau SMTP salah.
- **Tryout yang waktunya habis tidak tertutup** → cron `schedule:run` belum dipasang.
- **Materi PDF tidak bisa dibuka (404)** → berkas ada di `storage/app/private/learning-materials`;
  pastikan folder `storage/` tidak ikut terhapus saat deploy dan hak aksesnya milik `www-data`.
- **Perubahan `.env` tidak berefek** → lupa `php artisan config:cache`.
- **`The [public/storage] link already exists`** → bukan error, aman diabaikan.
- **Login super admin gagal padahal password benar** → karakter tambahan
  ikut ter-copy (backtick, spasi). Ketik ulang manual.
