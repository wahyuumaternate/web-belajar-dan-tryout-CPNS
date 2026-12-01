# PRD Sistem Pembelajaran SKD CPNS

Nov 30, 2026 · @wahyu

## Ringkasan

Produk baru ini adalah platform belajar dan tryout SKD CPNS yang dibangun dari salinan kode TIFA MALUT (bimbel sekolah kedinasan BKD Maluku Utara). Sebagian besar fitur dipakai ulang; perubahan utamanya adalah fokus tunggal pada SKD CPNS dan formasi instansi, bukan sekolah tujuan.

Alasannya: mesin tryout CAT TIFA MALUT (bank soal TWK/TIU/TKP, soal acak per peserta, pengawasan ujian, penilaian TKP berbobot, pembahasan, leaderboard) sudah teruji dengan 548 tes otomatis dan sama persis dengan yang dibutuhkan peserta SKD CPNS. Yang berbeda hanya konteksnya: peserta CPNS adalah lulusan D3/S1 yang memilih instansi dan jabatan, bukan lulusan SMA yang memilih sekolah.

Stack tetap sama: Laravel 13, PHP 8.3, PostgreSQL, Blade + Tailwind + Alpine, Spatie Permission. Aplikasi dibuat sebagai repository dan database terpisah, bukan modul di dalam TIFA MALUT.

Produk ini bernama Tongkrongan IT, diselenggarakan oleh Tongkrongan IT, untuk lingkaran terbatas: hanya orang yang dikenal pemilik. Produk ini 100% gratis untuk peserta: tidak ada paket berbayar, langganan, atau modul pembayaran. Hanya ada dua peran, super admin dan peserta.

## Sasaran & metrik keberhasilan

Target utama: peserta yang rutin berlatih mencapai nilai di atas ambang batas SKD sebelum ujian resmi. Angka target di bawah adalah usulan awal untuk disepakati pemilik produk.

| Metrik | Target 6 bulan setelah rilis | Cara ukur |
| --- | --- | --- |
| Peserta aktif mingguan | 80% dari peserta terdaftar | Peserta yang menyelesaikan ≥ 1 tryout per minggu |
| Peserta lolos ambang batas di tryout | 60% dari peserta aktif | Nilai resmi terakhir memenuhi ketiga ambang batas |
| Kenaikan nilai rata-rata | +40 poin dari tryout pertama ke kelima | Riwayat nilai per peserta |
| Tryout yang selesai tanpa error | 99% | Percobaan berstatus selesai ÷ percobaan dimulai |
| Waktu muat halaman ujian | < 2 detik di 4G | Pengukuran browser |

Di luar sasaran: ujian resmi, pendaftaran ke SSCASN, pembayaran, dan Seleksi Kompetensi Bidang (SKB).

## Pengguna & peran

Hanya dua peran, memakai Spatie Permission seperti di TIFA MALUT. Peran pimpinan, tutor, polisi, dan tentara dihapus; tugas menyusun soal dan melihat laporan dipegang super admin.

| Peran | Siapa | Bisa melakukan |
| --- | --- | --- |
| Super admin | Pengelola platform | Semua fitur: pengguna, bank soal, tryout, konten, pengaturan ambang batas, dan dashboard laporan |
| Peserta | Pelamar CPNS lulusan SMA, D3, atau S1 | Berlatih tryout, melihat nilai dan pembahasan, membaca materi dan berita, memilih instansi incaran; semua gratis |

## Ruang lingkup: pakai ulang, ubah, buang

Tiap modul TIFA MALUT diputuskan satu per satu. Modul yang diubah tetap memakai kode lama sebagai titik awal.

| Modul TIFA MALUT | Keputusan | Catatan |
| --- | --- | --- |
| Autentikasi, OTP email, profil | Pakai ulang | Biodata ditambah pendidikan terakhir dan jurusan |
| Bank soal, paket soal, kategori TWK/TIU/TKP | Pakai ulang | Hapus kategori TKBI, TPA, Psikologi, MI |
| Tryout CAT, pengawasan ujian, ketahanan jaringan | Pakai ulang | Tanpa perubahan aturan |
| Penilaian, pembahasan, hasil per kategori | Ubah | Tambah cek ambang batas per subtes (bagian Aturan penilaian) |
| Leaderboard | Pakai ulang | Filter per instansi incaran |
| Materi belajar | Pakai ulang | Hapus pembagian jalur |
| Berita, banner, FAQ, kontak CS, grup WhatsApp | Pakai ulang | Konten baru |
| Dashboard pimpinan & laporan | Ubah | Pindah ke dashboard super admin; ganti metrik sekolah dengan metrik instansi |
| Sekolah tujuan, grade, prediksi peluang | Ubah | Menjadi Instansi & formasi (bagian Kebutuhan fungsional) |
| Jalur Kedinasan / Akmil / Akpol | Buang | Satu jalur saja: CPNS |
| Tryout sekolah lanjutan & tes akademik | Buang | Hanya tipe SKD |
| Peran pimpinan, tutor, polisi, tentara | Buang | Tersisa super admin dan peserta |
| Dokumen & persyaratan sekolah | Buang | Diganti daftar dokumen pendaftaran CPNS umum |
| Branding TIFA, logo BKD Malut, foto pejabat | Buang | Diganti identitas Tongkrongan IT |

## Kebutuhan fungsional

P1 wajib ada saat rilis pertama, P2 menyusul di rilis berikutnya.

### AUTH — Akun & profil (P1)

1. Pendaftaran tertutup: peserta daftar dengan email, lalu akun aktif setelah disetujui super admin; super admin juga bisa membuat akun langsung. Login dengan OTP email (pakai ulang).
2. Biodata: nama, NIK, tanggal lahir, pendidikan terakhir (SMA/D3/S1/S2), jurusan, provinsi domisili.
3. Peserta memilih hingga 3 instansi incaran; pilihan dapat diubah kapan saja.

### BANK — Bank soal (P1)

1. Soal pilihan ganda 5 opsi dengan pembahasan, editor teks kaya (TinyMCE) dan gambar.
2. TWK dan TIU: satu jawaban benar. TKP: setiap opsi berpoin 1–5.
3. Subkategori mengikuti kisi-kisi resmi: TWK (nasionalisme, integritas, bela negara, pilar negara, bahasa negara), TIU (verbal, numerik, figural), TKP (pelayanan publik, jejaring kerja, sosial budaya, TIK, profesionalisme, antiradikalisme).
4. Tingkat kesulitan mudah/sedang/sulit, impor dan ekspor Excel (pakai ulang).

### TRY — Tryout CAT (P1)

1. Format baku SKD: 30 TWK, 35 TIU, 45 TKP, 100 menit; admin boleh membuat tryout mini per subtes.
2. Soal tetap atau diacak per peserta dari paket soal sesuai komposisi kesulitan (pakai ulang).
3. Pengawasan ujian, ragu-ragu, simpan otomatis, dan ketahanan jaringan sesuai aturan tryout TIFA MALUT.
4. Percobaan pertama resmi, berikutnya latihan.

### HASIL — Nilai & analisis (P1)

1. Nilai per subtes dan total, status lolos/tidak per ambang batas.
2. Pembahasan per soal setelah selesai, analisis subkategori terlemah.
3. Grafik perkembangan nilai antar tryout.
4. Leaderboard nasional dan per instansi incaran.

### INSTANSI — Instansi & formasi (P2)

1. Admin mengelola daftar instansi pusat dan daerah, jumlah formasi, dan jadwal seleksi tahun berjalan.
2. Halaman instansi menampilkan formasi, kualifikasi pendidikan, dan tautan resmi SSCASN.
3. Peserta melihat posisi nilainya dibanding peserta lain dengan instansi incaran yang sama.

### KONTEN — Materi, berita, bantuan (P1)

1. Materi belajar per subkategori (PDF, video tautan, artikel).
2. Berita dan pengumuman jadwal CPNS, banner beranda, FAQ, kontak CS (pakai ulang).

### RPT — Laporan (P2)

1. Dashboard laporan di akun super admin: peserta aktif, tryout selesai, persentase lolos ambang batas, sebaran per instansi dan provinsi.
2. Ekspor rekap ke Excel.

## Aturan penilaian SKD

Peserta dinyatakan lolos hanya bila ketiga subtes memenuhi ambang batas masing-masing; total tinggi tidak menutupi subtes yang kurang. Angka di bawah adalah perkiraan dari ketentuan seleksi CPNS beberapa tahun terakhir dan wajib dicek ulang dengan Peraturan Menteri PANRB terbaru sebelum rilis.

| Subtes | Jumlah soal | Penilaian per soal | Nilai maks | Ambang batas (perkiraan) |
| --- | --- | --- | --- | --- |
| TWK | 30 | Benar 5, salah/kosong 0 | 150 | 65 |
| TIU | 35 | Benar 5, salah/kosong 0 | 175 | 80 |
| TKP | 45 | Poin opsi 1–5, kosong 0 | 225 | 166 |
| Total | 110 |  | 550 | Tidak ada ambang total |

Perubahan dari TIFA MALUT:

- Penilaian TKP memakai poin opsi apa adanya (1–5), bukan rasio poin ÷ poin tertinggi × bobot.
- Ambang batas disimpan sebagai pengaturan yang bisa diubah admin per tahun seleksi, bukan konstanta di kode.
- Halaman hasil menampilkan status lolos per subtes, selisih ke ambang batas, dan peringkat.

## Kebutuhan non-fungsional

- **Kapasitas**: 100 peserta mengerjakan tryout bersamaan tanpa penurunan respons (cukup untuk lingkaran terbatas; satu VPS kecil); jawaban tersimpan < 1 detik per soal.
- **Keamanan**: kunci jawaban dan poin TKP tidak pernah dikirim ke browser sebelum jawaban dikirim; semua penilaian di server (pakai ulang).
- **Data pribadi**: NIK dan tanggal lahir disimpan terenkripsi dan tidak tampil di leaderboard atau laporan.
- **Ketersediaan**: 99,5% per bulan; backup database harian dengan retensi 30 hari.
- **Perangkat**: berjalan baik di HP Android kelas menengah dan koneksi 3G/4G.
- **Aksesibilitas**: animasi mengikuti pengaturan reduce motion; kontras teks memenuhi WCAG AA.
- **Mutu kode**: setiap fitur punya tes fitur PHPUnit; format kode dengan Pint; deploy otomatis lewat GitHub Actions dengan migrasi teruji di PostgreSQL.

## Rencana rilis

&#91;embedded content: rencana rilis · 3 fase, 3 gerbang\]

Setiap fase baru dimulai setelah gerbangnya terpenuhi. Durasi adalah perkiraan untuk satu pengembang penuh waktu; target 500 soal di fase 2 adalah usulan yang perlu disepakati dengan tim konten.

## Risiko & pertanyaan terbuka

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Ambang batas atau format SKD berubah tahun ini | Nilai lolos di tryout menyesatkan | Ambang batas dan komposisi soal bisa diatur admin tanpa ubah kode |
| Bank soal kurang banyak | Soal acak cepat berulang, peserta bosan | Target minimal 500 soal sebelum uji coba; impor Excel |
| Soal mirip soal resmi yang dirahasiakan | Masalah hukum | Semua soal disusun sendiri, tidak menyalin soal ujian resmi |
| Lonjakan peserta menjelang ujian | Tryout lambat atau gagal kirim | Uji beban 100 peserta bersamaan sebelum rilis |
| Kode TIFA MALUT dan produk baru berkembang terpisah | Perbaikan bug harus dikerjakan dua kali | Catat perbaikan mesin tryout dan terapkan ke kedua repo |

Keputusan pemilik produk:

| Pertanyaan | Keputusan |
| --- | --- |
| Penyelenggara, nama, identitas visual | Tongkrongan IT |
| Cakupan peserta | Hanya orang yang dikenal pemilik; pendaftaran tertutup dengan persetujuan super admin |
| PPPK ikut dicakup? | Tidak, hanya CPNS |
| Penyusun dan pemeriksa bank soal awal | Pemilik produk sendiri, lewat akun super admin |

Masih terbuka:

- [ ] Apakah SKB masuk rencana tahun depan?
