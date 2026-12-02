# Tutorial Deploy — TIFA MALUT

Dokumen ini menjelaskan cara deploy aplikasi ke server production, baik secara
otomatis (lewat GitHub Actions) maupun manual (lewat SSH langsung).

## 1. Arsitektur deploy

- **Repo**: `https://github.com/aryddntaabbss/bimbel-bkd-malut`
- **Server production**: `ssh root@187.124.139.193`, path aplikasi di
  `/var/www/tifa`.
- **Trigger otomatis**: setiap push ke branch `main` menjalankan workflow
  `.github/workflows/deploy.yml`.
- **Server tujuan**: ditentukan oleh GitHub Secrets `VPS_HOST`, `VPS_USER`,
  `VPS_PORT`, `VPS_APP_PATH` — **bukan** di-hardcode di repo. Jika server
  production pindah, cukup update secrets ini, tidak perlu ubah workflow.
- **Proses**: build asset frontend di CI → upload file via `rsync` → jalankan
  `deploy/deploy.sh` di server lewat SSH.

File yang **tidak pernah** diupload (lihat exclude di workflow & contoh rsync
di bawah): `.git/`, `.github/`, `.env`, `storage/`, `vendor/`,
`node_modules/`, `public/storage` (symlink storage publik).

## 2. Deploy otomatis (cara normal sehari-hari)

```bash
git push origin main
```

Push ke `main` otomatis men-trigger workflow. Pantau progres & hasilnya di
tab **Actions** pada repo GitHub. Workflow akan:

1. `npm ci && npm run build` — build ulang asset (CSS/JS) di runner CI.
2. `rsync` seluruh project (minus file yang di-exclude) ke `$VPS_APP_PATH`.
3. SSH ke server lalu jalankan `bash ./deploy/deploy.sh`.

Tidak perlu SSH manual untuk kasus ini — cukup pastikan kode sudah lolos test
lokal sebelum push (`php artisan test`, `vendor/bin/pint --dirty`,
`npm run build`).

Bisa juga trigger manual tanpa push baru lewat tab **Actions → BIMBEL-BKD-MALUT
CI/CD → Run workflow** (workflow_dispatch), berguna untuk re-deploy komit yang
sama (misal setelah ganti secrets).

## 3. Deploy manual (lewat SSH)

Dipakai saat: workflow CI tidak tersedia/gagal, atau perlu deploy dari mesin
lokal untuk debugging cepat. Ganti `user@host` dan path sesuai server tujuan.

```bash
# 1. Build asset frontend dulu di lokal
npm run build

# 2. Upload kode (jangan timpa .env, storage, vendor, node_modules)
rsync -az --delete \
  --exclude='.git/' \
  --exclude='.github/' \
  --exclude='.env' \
  --exclude='storage/' \
  --exclude='vendor/' \
  --exclude='node_modules/' \
  --exclude='public/storage' \
  --exclude='public/hot' \
  --exclude='bootstrap/cache/*.php' \
  ./ root@SERVER_IP:/var/www/tifa/

# 3. Jalankan skrip deploy di server
ssh root@SERVER_IP 'cd /var/www/tifa && bash ./deploy/deploy.sh'

# 4. Pastikan storage & cache bisa ditulis oleh web server
ssh root@SERVER_IP 'chown -R www-data:www-data /var/www/tifa/storage /var/www/tifa/bootstrap/cache'
```

**Selalu `npm run build` sebelum rsync.** `public/build/` diabaikan oleh Git
(lihat `.gitignore`), jadi asset terkompilasi tidak ikut saat `git push` —
harus dibangun ulang dan diupload manual tiap kali ada perubahan CSS/JS saat
deploy manual. Deploy otomatis lewat GitHub Actions sudah menangani ini
sendiri di langkah `npm run build`.

> **Uji dulu dengan dry-run** sebelum upload sungguhan, supaya tahu persis
> file apa yang akan berubah/terhapus di server:
>
> ```bash
> rsync -azn --delete --itemize-changes \
>   --exclude='.git/' --exclude='.github/' --exclude='.env' \
>   --exclude='storage/' --exclude='vendor/' --exclude='node_modules/' \
>   --exclude='public/storage' --exclude='public/hot' \
>   --exclude='bootstrap/cache/*.php' \
>   ./ root@SERVER_IP:/var/www/tifa/
> ```

## 4. Apa yang dilakukan `deploy/deploy.sh`

Skrip ini jalan **di server**, setelah file terupload:

1. `php artisan down` — aktifkan mode maintenance (otomatis `up` lagi di akhir
   lewat `trap`, bahkan kalau skrip gagal di tengah jalan).
2. `composer install --no-dev --optimize-autoloader` — install dependency PHP
   production saja (tanpa Faker, dsb — lihat catatan Faker di bagian 6).
3. `php artisan migrate --force` — jalankan migrasi database yang belum jalan.
4. `php artisan optimize:clear` lalu `config:cache`, `route:cache`,
   `view:cache` — bersihkan & bangun ulang semua cache. **Wajib** setelah
   ubah apapun di `.env` atau `config/*.php`, karena `config:cache` membekukan
   nilai env saat itu juga.
5. `chmod -R ug+rwX storage bootstrap/cache` — pastikan folder writable.
6. `php artisan storage:link || true` — buat symlink `public/storage` kalau
   belum ada (error "link already exists" saat run ulang itu normal, aman
   diabaikan).

## 5. Setup server pertama kali

Langkah ini **hanya sekali** saat server masih kosong / baru.

```bash
ssh root@SERVER_IP
cd /var/www/tifa   # atau path project sesuai VPS_APP_PATH

# 1. Isi .env (tidak pernah diupload otomatis, harus dibuat manual)
cp .env.example .env
php artisan key:generate
nano .env   # isi DB_*, APP_URL, MAIL_*, dll — lihat bagian 7

# 2. Install dependency
composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev
npm ci && npm run build

# 3. Migrasi + seed role (wajib, berisi role & permission dasar)
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force

# 4. Buat akun pertama (super admin) — lihat bagian 8
php artisan tinker

# 5. Cache & link storage
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan storage:link
chown -R www-data:www-data storage bootstrap/cache
```

Setelah ini, update terusnya cukup lewat workflow (`git push origin main`)
atau deploy manual (bagian 3) — tidak perlu ulang setup di atas.

## 6. Isi data contoh (dummy) ke production

Beberapa seeder di `database/seeders/` butuh Faker (`fakerphp/faker`), yang
**tidak terpasang** di production karena `composer install --no-dev`. Jangan
jalankan seeder berikut langsung di production — akan error `Class "Faker\\..."
not found`:

- `DatabaseSeeder` (memanggil banyak seeder dev sekaligus)
- `TryoutDemoSeeder`
- (seeder lain yang pakai factory `::factory()`)

**Untuk production, pakai `ProductionDemoSeeder`** — ditulis khusus tanpa
Faker, dan aman dijalankan berkali-kali (setiap bagian dicek dulu, dilewati
kalau datanya sudah ada, jadi tidak membuat duplikat).

Urutan seeder yang aman untuk production (dari database kosong):

```bash
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=SchoolSeeder --force
php artisan db:seed --class=HelpDemoSeeder --force
php artisan db:seed --class=DocumentTypeSeeder --force
php artisan db:seed --class=ProductionDemoSeeder --force
```

`ProductionDemoSeeder` mengisi: detail & jadwal sekolah, bank soal (TWK/TIU/
TKP/TKBI dengan tingkat kesulitan dan pembahasan), beberapa tryout contoh
(termasuk mode "acak soal per peserta"), berita, dan materi belajar. Semua
konten contoh ditandai sebagai data dummy di isinya.

Setelah seed, jangan lupa:

```bash
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 7. Variabel `.env` penting di production

| Variabel | Keterangan |
| --- | --- |
| `APP_ENV` | Harus `production` di server live. |
| `APP_DEBUG` | Harus `false` di server live (jangan bocorkan stack trace). |
| `APP_URL` | URL publik aplikasi, mis. `https://tifa.heartware.digital`. |
| `DB_CONNECTION`, `DB_DATABASE`, dst | Koneksi database (project ini pakai PostgreSQL). |
| `MAIL_MAILER` | Kalau masih `log`, OTP email tidak benar-benar terkirim — lihat catatan di bawah. |
| `TWO_FACTOR_ENABLED` | `true` (default) = login wajib OTP email. Set `false` untuk **melewati OTP sementara** — hanya dipakai kalau `MAIL_MAILER` belum dikonfigurasi beneran, dan harus dikembalikan ke `true` begitu email sudah jalan. |

**Setiap kali `.env` diubah di server**, wajib jalankan ulang:

```bash
php artisan config:cache
```

Kalau tidak, aplikasi tetap pakai nilai config lama yang sudah dibekukan.

## 8. Membuat akun (super admin / peserta) langsung di server

Dipakai saat perlu akun pertama atau akun tambahan tanpa lewat form
pendaftaran. Jalankan di server:

```bash
php artisan tinker
```

Lalu di dalam tinker:

```php
$admin = \App\Models\User::updateOrCreate(
    ['email' => 'admin@contoh.id'],
    ['name' => 'Super Admin', 'password' => 'ISI_PASSWORD_KUAT']
);
$admin->forceFill(['email_verified_at' => now(), 'status' => 'aktif'])->save();
$admin->syncRoles(['super-admin']);

$peserta = \App\Models\User::updateOrCreate(
    ['email' => 'peserta@contoh.id'],
    ['name' => 'Peserta Demo', 'password' => 'ISI_PASSWORD_KUAT']
);
$peserta->forceFill(['email_verified_at' => now(), 'status' => 'aktif'])->save();
$peserta->syncRoles(['peserta']);
```

Role yang tersedia ada di `App\Support\AppPermissions::SYSTEM_ROLES` (antara
lain `super-admin`, `peserta`, `pimpinan`, dll — sesuaikan dengan kebutuhan).

> **Jangan bagikan password lewat pesan yang membungkusnya dengan backtick
> tunggal** (format <code>&#96;password&#96;</code>). Di WhatsApp, backtick tunggal tidak
> diformat jadi monospace — karakter backtick-nya ikut terkirim apa adanya,
> dan kalau di-copy-paste utuh akan membuat login gagal karena password
> dianggap salah. Kirim password sebagai teks polos saja.

## 9. Troubleshooting cepat

- **Push ke `main` tidak ter-deploy** → cek tab Actions, kemungkinan secrets
  (`VPS_SSH_KEY`, `VPS_HOST`, dll) salah/kadaluarsa, atau `VPS_KNOWN_HOSTS`
  tidak cocok dengan host key server saat ini.
- **Error `Class "Faker\..." not found` saat seed** → sedang menjalankan
  seeder dev (butuh `composer install` dengan `--dev`) di server production.
  Pakai `ProductionDemoSeeder`, bukan `DatabaseSeeder`/`TryoutDemoSeeder`.
- **Perubahan `.env` tidak berefek** → lupa `php artisan config:cache` ulang
  setelah edit `.env`.
- **`ERROR The [public/storage] link already exists`** saat `deploy.sh` jalan
  → bukan error sungguhan, symlink memang sudah ada dari deploy sebelumnya.
  Aman diabaikan, deploy tetap lanjut (skrip punya `|| true`).
- **Login selalu gagal padahal yakin password benar** → kemungkinan besar
  karakter tambahan ikut ter-copy (backtick, spasi di awal/akhir). Coba ganti
  password baru dan ketik ulang manual, jangan copy-paste dari pesan berformat.
- **Mau tahu apa yang akan berubah sebelum upload sungguhan** → selalu jalankan
  rsync dengan tambahan flag `-n` (dry-run) dan `--itemize-changes` dulu, baru
  hapus `-n` kalau hasilnya sesuai ekspektasi.
