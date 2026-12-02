# Tutorial Deploy — Tongkrongan IT (Belajar & Tryout SKD CPNS)

Dokumen ini menjelaskan cara deploy aplikasi ke server production secara manual:
server mengambil kode terbaru dari GitHub lalu menjalankan skrip deploy.

## 1. Arsitektur deploy

- **Repo**: `https://github.com/wahyuumaternate/web-belajar-dan-tryout-CPNS` (branch `master`).
- **Domain**: `https://bismillah-pns.heartware.digital`
- **Server**: `ssh root@187.124.139.193`, path aplikasi `/var/www/tryout-cpns`.
- **Cara deploy**: manual — server mengambil kode langsung dari GitHub (`git`),
  lalu menjalankan `deploy/deploy.sh`. Tidak ada deploy otomatis/CI.

Yang **tidak** ada di Git dan harus disiapkan sendiri di server: `.env`,
isi `storage/` (berkas materi PDF, log, sesi), `vendor/`, `node_modules/`,
`public/build/` (dibangun oleh `deploy.sh`), dan folder sumber PDF
`PAKET BELAJAR DAN SOAL/` (hanya perlu untuk `PaketBelajarMaterialSeeder`).

## 2. Deploy rutin (setiap ada perubahan)

Di laptop: pastikan kode lolos test lalu push.

```bash
php artisan test --compact
vendor/bin/pint --dirty
git push origin master
```

Di server:

```bash
ssh root@187.124.139.193
cd /var/www/tryout-cpns
bash deploy/deploy.sh
```

Selesai. Skrip menampilkan komit yang sedang aktif di baris terakhir.

## 3. Apa yang dilakukan `deploy/deploy.sh`

1. `php artisan down` (otomatis `up` lagi di akhir lewat `trap`, walau gagal di tengah).
2. `git fetch` + `git reset --hard origin/master` — kode server disamakan persis
   dengan GitHub. **Jangan mengedit file kode langsung di server**; perubahan
   itu akan hilang. `.env` dan `storage/` aman karena tidak dilacak Git.
3. `composer install --no-dev --optimize-autoloader`.
4. `npm ci && npm run build` — membangun asset CSS/JS (`public/build`).
5. `php artisan migrate --force`.
6. `optimize:clear` lalu `config:cache`, `route:cache`, `view:cache`.
7. `chmod` storage & cache, `storage:link`, `queue:restart`.

Deploy branch lain (mis. untuk uji): `BRANCH=nama-branch bash deploy/deploy.sh`.

## 4. Akses server ke GitHub

Bila repo **private**, server perlu izin baca. Cara yang disarankan: *deploy key*
(hanya-baca, khusus repo ini).

```bash
# di server
ssh-keygen -t ed25519 -C "deploy tryout-cpns" -f ~/.ssh/tryout_cpns_deploy -N ""
cat ~/.ssh/tryout_cpns_deploy.pub
```

Tempel public key itu di GitHub: **repo → Settings → Deploy keys → Add deploy key**
(jangan centang *write access*). Lalu tambahkan ke `~/.ssh/config` server:

```
Host github-tryout
    HostName github.com
    User git
    IdentityFile ~/.ssh/tryout_cpns_deploy
```

dan clone memakai alias itu (bagian 5): `git@github-tryout:wahyuumaternate/web-belajar-dan-tryout-CPNS.git`.
Bila repo publik, cukup `https://github.com/wahyuumaternate/web-belajar-dan-tryout-CPNS.git`.

## 5. Setup server pertama kali

Hanya sekali saat server masih kosong. Kebutuhan: PHP 8.3 (ekstensi `mbstring`,
`pdo_mysql`/`pdo_pgsql`, `gd`, `zip`, `bcmath`), Composer, Node 20, MySQL/PostgreSQL,
Nginx/Apache dengan document root ke `public/`, dan HTTPS.

```bash
ssh root@187.124.139.193

# 0. Ambil kode dari GitHub (lihat bagian 4 untuk repo private)
git clone git@github-tryout:wahyuumaternate/web-belajar-dan-tryout-CPNS.git /var/www/tryout-cpns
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
| `PaketBelajarMaterialSeeder` ⚠️ | **Menghapus semua materi** lalu mengunggah 18 PDF bab. Butuh folder `PAKET BELAJAR DAN SOAL/` di akar project — upload dulu dari laptop (cukup subfolder `TIU`, `TWK`, `TKP`): `rsync -az --progress "PAKET BELAJAR DAN SOAL/" root@187.124.139.193:"/var/www/tryout-cpns/PAKET BELAJAR DAN SOAL/"` |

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

- **`git fetch` minta password / `Permission denied (publickey)`** → deploy key
  belum dipasang atau `~/.ssh/config` server belum memakai alias `github-tryout` (bagian 4).
- **`npm ci` gagal di server** → Node belum terpasang atau versinya terlalu lama (butuh Node 20+).
- **SSH dari laptop menggantung tanpa pesan** → coba `ssh -o KexAlgorithms=curve25519-sha256 root@187.124.139.193`.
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
