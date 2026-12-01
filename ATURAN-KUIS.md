# Aturan & Cara Kerja Kuis Section — LMS Prodi Informatika

Dokumen ini menjelaskan bagaimana kuis akhir section berjalan, aturan yang berlaku bagi mahasiswa, cara penilaian,
dan bagaimana sistem menangani jaringan yang buruk. Dipakai sebagai acuan dosen dan admin prodi ketika menjelaskan
kuis kepada mahasiswa atau menangani keluhan, serta sebagai referensi teknis bagi pengembang.

Aturan ini menjabarkan PRD §8.3 (QUIZ-01 s.d. QUIZ-07). Nilai batas teknis (mis. 3 peringatan, 60 detik, toleransi
15 detik, jeda 10 menit antar percobaan) diatur di
`App\Models\QuizAttempt`; nilai per kuis (jumlah soal, durasi, nilai lulus, batas percobaan) diatur dosen di menu
**Kuis section**. Jika nilai di kode diubah, perbarui juga dokumen ini.

---

## 1. Ringkasan untuk mahasiswa

1. Pelajari semua materi di section dan tekan **Tandai selesai** pada setiap materi.
2. Setelah semua materi selesai, kuis section **terbuka**. Buka halaman kuis, baca ketentuannya, lalu tekan
   **Mulai kuis**. Waktu **belum** berjalan.
3. Baca aturan pengerjaan, lalu tekan **Masuk layar penuh & mulai**. **Waktu mulai berjalan sejak tombol ini
   ditekan**, dan soal baru dikirim ke browser saat itu. Kuis **wajib dikerjakan dalam layar penuh**; soal tertutup selama di luar layar penuh. Jangan keluar layar penuh, pindah tab/aplikasi, memuat ulang halaman, atau menekan tombol kembali.
4. Jawab soal. Setiap jawaban **tersimpan otomatis**; tanda ✓ *Tersimpan* di pojok kanan atas berarti semua jawaban
   sudah diterima server.
5. Tekan **Selesai & kirim**. Jika waktu habis, jawaban dikirim otomatis.
6. Lihat nilai. Bila diaktifkan dosen, kunci jawaban serta pembahasan tampil setelah kamu **lulus** atau jatah
   percobaanmu habis.
7. **Lulus** (nilai ≥ nilai lulus kuis) membuat section dinyatakan **selesai** dan section berikutnya terbuka. Belum
   lulus? Ulangi materi lalu kerjakan ulang kuis selama jatah percobaan masih ada (jeda **10 menit** antar percobaan).

### Larangan dan akibatnya

| Tindakan | Akibat |
| --- | --- |
| Keluar dari layar penuh | 1 peringatan; soal tertutup sampai kembali ke layar penuh |
| Pindah tab, pindah aplikasi, atau jendela kuis kehilangan fokus | 1 peringatan |
| Memuat ulang (refresh) halaman, atau menutup lalu membukanya lagi | 1 peringatan; kembali ke percobaan yang sama, jawaban tersimpan tetap ada, waktu tidak diulang |
| Menekan tombol **Kembali** di browser | 1 peringatan; halaman tidak ditinggalkan |
| Membuka kuis di tab atau perangkat lain | 1 peringatan; kuis pindah ke tab/perangkat baru dan halaman lama tidak dapat lagi menyimpan jawaban |
| Memblokir atau mematikan sinyal kehadiran halaman | Jawaban tidak diterima server sampai sinyal kembali; jeda tanpa sinyal dicatat untuk dosen |
| Pelanggaran ke-4 (setelah 3 peringatan) | Kuis **dikirim dan dinilai otomatis** |
| Berada di luar halaman kuis **lebih dari 60 detik** | Kuis **langsung dikirim dan dinilai otomatis**, walaupun belum pernah mendapat peringatan |

### Situasi lain

| Situasi | Yang terjadi |
| --- | --- |
| Materi section belum semua selesai | Kuis terkunci; tombol Mulai tidak tersedia dan server menolak memulai kuis |
| Menekan Mulai kuis tetapi tidak menekan Masuk layar penuh & mulai dalam 24 jam | Percobaan dibatalkan tanpa memakai jatah; tekan Mulai kuis lagi untuk soal baru |
| Waktu habis | Jawaban yang sudah tersimpan dikirim dan dinilai otomatis |
| Soal tidak dijawab | Dihitung salah |

Kuis yang dikirim karena pelanggaran **tetap dinilai** dengan jawaban yang sudah tersimpan dan **memakai satu jatah
percobaan**. Klik kanan dan salin-tempel dinonaktifkan di halaman pengerjaan.

---

## 2. Kapan kuis bisa dikerjakan

Kuis dapat dimulai hanya jika **semua** syarat berikut terpenuhi. Semua syarat diperiksa di server.

1. Section dan kuisnya berstatus **Dipublikasikan**.
2. Section sudah **terbuka** bagi mahasiswa: section pertama selalu terbuka; section berikutnya terbuka setelah
   section sebelumnya **selesai** (PRD §8.2 aturan 4).
3. **Semua materi Dipublikasikan** di section tersebut sudah ditandai selesai (QUIZ-02). Materi Draft dan
   **Diarsipkan tidak dihitung** sebagai syarat.
4. Jatah percobaan belum habis (lihat §4).
5. Bank soal section memiliki soal berstatus **Siap** minimal sebanyak jumlah soal kuis.

Jika syarat 5 tidak terpenuhi (mis. dosen mengarsipkan soal setelah kuis dipublikasikan), mahasiswa melihat pesan
*"Kuis belum dapat dikerjakan karena soal di bank soal belum mencukupi"* dan dosen/admin melihat peringatan di
dashboard.

### Definisi selesai

| Istilah | Arti |
| --- | --- |
| Materi selesai | Mahasiswa menekan **Tandai selesai**; dapat dibatalkan |
| Kuis lulus | Ada **minimal satu** percobaan dengan nilai ≥ nilai lulus |
| Section selesai | Semua materi dipublikasikan selesai **dan** kuis lulus |
| Section tanpa kuis dipublikasikan | Dianggap selesai cukup dengan menyelesaikan semua materinya, agar section berikutnya tidak terkunci hanya karena kuis belum disiapkan |

### Status progres section

| Status | Arti |
| --- | --- |
| Terkunci | Section sebelumnya belum selesai |
| Sedang Dipelajari | Section terbuka, masih ada materi yang belum selesai |
| Kuis Terbuka | Semua materi selesai, kuis belum lulus |
| Selesai | Semua materi selesai dan kuis lulus |

---

## 3. Alur pengerjaan

```
Halaman section ──► Halaman kuis (ketentuan & riwayat) ──[Mulai kuis]──► Layar aturan (waktu belum berjalan)
                                                     ▲                                 │
                                                     │                  [Masuk layar penuh & mulai] ← waktu mulai dihitung di sini
                                                     │                                 ▼
                                                     │                      Mengerjakan soal (layar penuh)
                                                     │                                 │
                                            [Kerjakan ulang]          [Selesai & kirim], waktu habis, atau pelanggaran
                                                     │                                 ▼
                                                     └──────────────────── Halaman hasil & pembahasan
```

- **Menekan Mulai kuis** membuat percobaan baru: sistem mengambil soal **acak** sebanyak jumlah soal kuis dari bank
  soal section (hanya soal berstatus Siap), lalu mengacak **urutan soal dan urutan pilihan**. Urutan ini disimpan
  sehingga tidak berubah saat halaman dimuat ulang (QUIZ-03).
- **Menekan Masuk layar penuh & mulai** untuk pertama kali mencatat waktu mulai di server dan baru saat itulah
  **soal dikirim ke browser**. Sebelumnya halaman hanya berisi layar aturan, sehingga soal tidak dapat dibaca lewat
  View Source/DevTools lalu dicari jawabannya sebelum waktu berjalan; gambar soal pun baru dapat dibuka setelahnya.
  Batas waktu = waktu mulai + durasi kuis saat percobaan dibuat, dihitung dengan **jam server**. Menekan tombol itu
  lagi (mis. setelah peringatan) tidak mengatur ulang waktu.
- Selama waktu belum berjalan, jawaban belum dapat disimpan dan pelanggaran belum dihitung. Memuat ulang halaman pada
  tahap ini tidak dihitung sebagai pelanggaran. Percobaan yang waktunya **tidak dimulai dalam 24 jam**, atau yang
  kuisnya sudah tidak dipublikasikan, **dibatalkan** (dihapus) tanpa memakai jatah percobaan.
- Hanya ada **satu percobaan berlangsung** per mahasiswa per kuis. Menekan Mulai lagi saat masih ada percobaan
  berlangsung akan membuka percobaan tersebut, bukan membuat yang baru.

### Di halaman pengerjaan

- **Navigasi soal**: panel di kanan (di HP: tombol nomor soal di bilah atas). Warna: hijau = terjawab,
  kuning = ragu-ragu, putih = belum dijawab, cincin biru = soal yang sedang dibuka.
- **Ragu-ragu**: menandai soal untuk diperiksa ulang. Soal ragu-ragu yang sudah dijawab tetap dinilai.
- **Pintasan keyboard**: `A`–`E` memilih jawaban, `←` `→` pindah soal, `F` tandai ragu-ragu.
- **Timer** berubah kuning saat sisa 5 menit dan merah berkedip saat sisa 1 menit.
- Saat mengirim, mahasiswa melihat ringkasan jumlah soal terjawab, ragu-ragu, dan kosong. Soal kosong dihitung salah.

---

## 4. Percobaan ulang dan nilai yang dicatat

- Percobaan yang dikirim otomatis karena pelanggaran atau waktu habis dihitung sebagai percobaan selesai.
- Mahasiswa boleh mengerjakan ulang kuis selama jatah percobaan masih ada, **termasuk setelah lulus**.
- Ada **jeda 10 menit** sejak percobaan terakhir dikirim sebelum percobaan berikutnya dapat dimulai. Jeda ini mencegah
  kunci jawaban ditebak dengan mengulang kuis berkali-kali secara cepat (mis. menjawab satu soal per percobaan lalu
  melihat jumlah jawaban benar).
- **Batas percobaan** diatur dosen per kuis. Kosong = tanpa batas (default). Hanya percobaan yang **selesai** yang
  dihitung terhadap batas ini.
- Nilai yang dicatat untuk section adalah **nilai tertinggi** dari seluruh percobaan (PRD §8.3 aturan 4). Mengerjakan
  ulang tidak pernah menurunkan nilai yang dicatat.
- Semua percobaan tetap tersimpan dan tampil di **Hasil & progres** milik mahasiswa serta di halaman pemantauan dosen.

---

## 5. Pengawasan kuis

Jumlah peringatan, waktu meninggalkan halaman, pembukaan ulang halaman, sinyal kehadiran, dan perangkat yang sedang
mengerjakan **disimpan dan ditegakkan di server**, sehingga tetap berlaku walaupun mahasiswa memuat ulang halaman,
menutup lalu membukanya lagi, atau membuka kuis di tab/perangkat lain.

Batasan yang perlu dipahami dosen: kejadian seperti keluar layar penuh atau pindah tab **dideteksi oleh browser**
lalu dilaporkan ke server. Server menolak jawaban bila halaman berhenti mengirim sinyal kehadiran dan mencatat jeda
tanpa sinyal, sehingga mematikan atau memblokir sinyal tidak lagi menguntungkan. Namun mahasiswa yang menulis ulang
program browser secara khusus tetap dapat memalsukan sinyal; hal ini tidak dapat dicegah sepenuhnya oleh aplikasi web
(lihat §5.5).

### 5.1 Layar penuh dan peringatan (maksimal 3)

- Halaman pengerjaan dibuka dengan layar **Masuk layar penuh & mulai**. Browser hanya mengizinkan layar penuh dari
  klik pengguna, sehingga mahasiswa harus menekan tombol itu. Selama di luar layar penuh, **soal tertutup** dan tidak
  dapat dijawab, tetapi **waktu tetap berjalan**.
- Satu peringatan diberikan untuk setiap kejadian berikut:
  - keluar dari mode layar penuh (mis. menekan `Esc`);
  - pindah tab, pindah aplikasi, atau jendela browser kehilangan fokus;
  - memuat ulang halaman, atau menutup lalu membuka kembali halaman kuis (dicatat server saat halaman dibuka lagi);
  - membuka halaman kuis di tab atau perangkat lain (dicatat server);
  - menekan tombol **Kembali** di browser.
- Percobaan **terikat ke satu halaman** (token perangkat dari server). Permintaan dari tab atau perangkat lain ditolak.
  Untuk pindah perangkat (mis. baterai habis), buka halaman kuis di perangkat baru: dihitung 1 peringatan, lalu
  halaman lama berhenti menyimpan jawaban dan menampilkan banner merah.
- Agar mahasiswa tidak terlempar bolak-balik ke layar peringatan karena peringatan palsu, jendela yang kehilangan fokus
  **kurang dari 1 detik** tidak dihitung, dan kedipan fokus/halaman tersembunyi selama **2 detik pertama** setelah masuk
  layar penuh (animasi browser, umum di macOS) baru dihitung bila masih berlangsung setelah 2 detik itu. Pindah tab
  atau aplikasi yang sungguhan tetap selalu dihitung.
- Jika saat peringatan mahasiswa masih berada dalam layar penuh, cukup tekan **Saya mengerti, lanjutkan kuis**; layar
  penuh tidak perlu dimasuki ulang. Jika sudah keluar dari layar penuh, tombolnya **Kembali ke layar penuh & lanjutkan**.
- Beberapa kejadian yang terjadi karena satu tindakan (mis. pindah aplikasi yang sekaligus mengeluarkan dari layar
  penuh) dihitung **satu** peringatan. Peringatan berikutnya baru dapat terjadi setelah mahasiswa menekan
  **Kembali ke layar penuh & lanjutkan**.
- Jumlah peringatan **disimpan di server** dan tidak kembali ke nol. Pelanggaran ke-4 membuat percobaan **dikirim dan
  dinilai otomatis** dengan jawaban yang sudah tersimpan. Sebelum mengirim pelanggaran terakhir, halaman menunggu
  jawaban yang masih di antrean terkirim (maksimal 5 detik).
- Pintasan muat ulang (`F5`, `Ctrl/Cmd+R`) diblokir, dan browser menampilkan konfirmasi sebelum halaman ditutup.

### 5.2 Batas 60 detik di luar halaman

Saat mahasiswa meninggalkan halaman kuis (pindah tab/aplikasi), server mencatat waktu keluarnya. Jika mahasiswa berada
di luar **lebih dari 60 detik**, percobaan **dikirim dan dinilai otomatis**, walaupun belum pernah mendapat peringatan.

Batas ini dicek saat mahasiswa kembali, saat membuka ulang halaman, saat menyimpan jawaban, saat mengirim jawaban,
dan oleh tugas terjadwal setiap menit. Jadi tetap berlaku walaupun mahasiswa tidak pernah kembali ke halaman. Batas
ini juga tetap diawasi saat layar peringatan tampil setelah halaman dimuat ulang (waktu tetap berjalan).

**Sinyal kehadiran wajib.** Halaman mengirim sinyal kehadiran (heartbeat) setiap **15 detik**. Server **menolak
jawaban** bila tidak menerima sinyal selama lebih dari **45 detik**; halaman otomatis mengirim sinyal lalu mengulang
jawaban, jadi mahasiswa dengan koneksi normal tidak merasakannya. Jeda tanpa sinyal (bukan saat tercatat pergi)
dijumlahkan dan ditampilkan kepada dosen di halaman hasil sebagai *"N detik tanpa sinyal kehadiran"* untuk ditinjau.
Jeda ini **tidak** mengirim kuis otomatis, karena bisa disebabkan koneksi buruk (§9).

### 5.3 Perangkat tanpa layar penuh

Beberapa browser (mis. Safari di iPhone) tidak mendukung layar penuh untuk halaman web. Di perangkat seperti itu soal
tidak dikunci oleh layar penuh, tetapi pindah tab/aplikasi, memuat ulang, tombol kembali, dan batas 60 detik tetap
berlaku.

### 5.4 Lainnya

- Kunci jawaban **tidak pernah dikirim** ke browser sebelum percobaan selesai.
- Browser hanya mengenal **posisi** soal dan pilihan pada urutan acak percobaan, bukan ID aslinya. Dengan begitu urutan
  saat soal dibuat (mis. kunci yang selalu ditulis di pilihan A) tidak dapat dibaca dari halaman.
- Klik kanan, salin, potong, dan tempel dinonaktifkan di halaman pengerjaan.
- Urutan soal dan pilihan diacak untuk setiap percobaan.
- Dosen melihat jumlah pelanggaran, alasan pengiriman, dan jeda tanpa sinyal kehadiran setiap percobaan; mahasiswa
  melihat jumlah pelanggaran dan alasan pengiriman di halaman hasil.

### 5.5 Yang tidak dapat dicegah aplikasi

Memotret layar dengan HP lain, mencari jawaban di perangkat kedua, joki yang duduk di samping, berbagi jawaban lewat
chat, atau program browser yang dimodifikasi tidak dapat dicegah sepenuhnya oleh aplikasi web. Untuk kuis bernilai
penting, gunakan sesi terjadwal dengan pengawas, bank soal yang jauh lebih besar dari jumlah soal kuis, variasi soal,
dan tinjau catatan pelanggaran serta jeda tanpa sinyal.

---

## 6. Penilaian

Penilaian dilakukan otomatis oleh server saat jawaban dikirim (`QuizGradingService`, QUIZ-06).

```
Nilai = jumlah jawaban benar ÷ jumlah soal pada percobaan × 100   (dibulatkan 2 desimal)
Lulus  = Nilai ≥ nilai lulus kuis   (default 70)
```

| Jawaban | Dihitung |
| --- | --- |
| Memilih kunci jawaban | Benar |
| Memilih pilihan lain | Salah |
| Tidak dijawab | Salah |

Contoh: kuis 3 soal, 2 benar → nilai 66,67 → belum lulus bila nilai lulus 70.

- Penilaian bersifat **idempoten**: menekan Kirim berkali-kali, atau kirim manual yang bersamaan dengan kirim
  otomatis, tidak membuat percobaan ganda dan tidak mengubah nilai yang sudah ada (QUIZ-05).
- Rilis awal hanya mendukung **pilihan ganda dengan satu jawaban benar** (2–5 pilihan) (PRD §12.2 No. 5).

---

## 7. Hasil, kunci jawaban, dan pembahasan

- Setelah percobaan **Selesai**, mahasiswa melihat nilai, status Lulus/Belum Lulus, jumlah jawaban benar, dan tinjauan
  per soal (benar/salah/tidak dijawab) (QUIZ-07).
- **Kunci jawaban dan pembahasan** hanya tampil jika dosen mengaktifkan *Tampilkan kunci & pembahasan* pada kuis,
  dan baru tampil setelah mahasiswa **lulus kuis tersebut** (di percobaan mana pun) **atau jatah percobaannya habis**.
  Sebelum itu mahasiswa hanya melihat nilai, status, dan jumlah jawaban benar. Aturan ini mencegah "percobaan tumbal":
  mengirim kuis kosong, membaca kunci, lalu mengulang kuis dengan soal yang sama.
- Jika *Tampilkan kunci & pembahasan* dinonaktifkan, mahasiswa **hanya melihat nilai, status, dan jumlah jawaban
  benar**; tinjauan per soal ikut disembunyikan karena tanda benar/salah pada jawaban sendiri sudah membocorkan kunci.
- Kunci jawaban **tidak pernah dikirim ke browser** sebelum percobaan selesai. Halaman hasil tidak dapat dibuka
  selama percobaan masih berlangsung.
- Dosen dan admin (permission *pantau-progres*) dapat membuka hasil percobaan mahasiswa mana pun, selalu lengkap
  dengan kunci dan pembahasan. Kaprodi hanya melihat statistik agregat.

---

## 8. Ketentuan untuk dosen

### 8.1 Mengatur kuis

| Pengaturan | Ketentuan |
| --- | --- |
| Jumlah soal | 1–200, diambil acak dari soal Siap di bank soal section. Sebaiknya bank soal jauh lebih besar dari jumlah soal agar percobaan ulang mendapat soal berbeda |
| Durasi | 1–600 menit |
| Nilai lulus | 0–100, default 70 |
| Batas percobaan | Kosong = tanpa batas, atau 1–100 |
| Tampilkan kunci & pembahasan | Aktif secara default |
| Status | Draft, Dipublikasikan, Nonaktif |

- Kuis **tidak dapat dipublikasikan** bila soal Siap di bank soal section kurang dari jumlah soal yang diminta (QUIZ-01).
- Kuis berstatus Draft atau Nonaktif tidak tampil dan tidak dapat dimulai mahasiswa. Percobaan yang **sudah
  berlangsung** saat kuis dinonaktifkan tetap dapat diselesaikan hingga waktunya habis.
- Soal, urutan pilihan, dan **durasi** sebuah percobaan disalin saat percobaan dimulai. Mengubah jumlah soal, bank soal,
  atau durasi kuis hanya berlaku untuk percobaan **berikutnya**; batas waktu mahasiswa yang sedang mengerjakan tidak
  bergeser. Mengubah nilai lulus tidak menilai ulang percobaan lama.

### 8.2 Bank soal dan penguncian soal

- Setiap soal terkait ke satu section; hanya soal berstatus **Siap** yang dapat muncul di kuis.
- Begitu soal **muncul di percobaan mana pun** (sejak percobaan dimulai, walaupun belum dijawab), soal tersebut
  **terkunci**: section, pertanyaan, gambar, pilihan, dan kunci jawaban tidak dapat diubah, dan soal tidak dapat
  dihapus. Topik, kesulitan, pembahasan, dan status tetap dapat diubah (BANK-05).
- Untuk merevisi isi soal yang terkunci, buat soal baru lalu ubah status soal lama menjadi **Diarsipkan**. Riwayat
  hasil mahasiswa tetap konsisten.

---

## 9. Ketahanan terhadap jaringan buruk

Banyak mahasiswa mengerjakan dari HP dengan sinyal yang tidak stabil. Sistem dirancang agar **jawaban tidak hilang**
(QUIZ-04).

| Masalah | Cara sistem menanganinya |
| --- | --- |
| Jawaban gagal tersimpan | Masuk **antrean** di perangkat dan dikirim ulang otomatis (jeda bertambah hingga 15 detik), dan langsung dikirim begitu koneksi kembali |
| Halaman tertutup/di-refresh saat ada jawaban belum terkirim | Antrean disimpan di perangkat (`localStorage`) dan dikirim saat halaman dibuka lagi. Pilihan mahasiswa tetap tampil. Browser meminta konfirmasi sebelum halaman ditutup selama masih ada antrean |
| Jawaban lama tiba belakangan dan menimpa jawaban baru | Setiap perubahan membawa **nomor urut**. Server mengabaikan perubahan yang lebih lama dari yang sudah tersimpan |
| Mahasiswa menekan Kirim saat jawaban masih dikirim | Pengiriman **menunggu antrean kosong** (maksimal 15 detik). Jika masih gagal, mahasiswa diminta memeriksa koneksi lalu menekan Kirim lagi |
| Waktu habis saat jawaban terakhir masih di jalan | Server memberi **toleransi 15 detik** setelah batas waktu. Kirim otomatis menunggu antrean selama masa toleransi itu |
| Waktu habis saat mahasiswa offline atau sudah menutup halaman | Server menilai otomatis dengan jawaban yang sudah tersimpan: saat halaman kuis dibuka lagi, atau oleh tugas terjadwal `kuis:tutup-kedaluwarsa` yang berjalan setiap menit |
| Jam HP/laptop mahasiswa tidak tepat | Timer memakai **jam server**; selisih jam perangkat dikoreksi saat halaman dimuat |
| Sesi login habis pada kuis yang panjang | Sinyal kehadiran setiap 15 detik sekaligus menjaga sesi. Jika sesi tetap berakhir, banner merah meminta mahasiswa masuk kembali; jawaban yang belum terkirim tetap tersimpan di perangkat |
| Server belum menerima sinyal kehadiran (mis. baru kembali online) | Jawaban ditolak sementara; halaman langsung mengirim sinyal kehadiran lalu mengulang jawaban secara otomatis |
| Respons tombol Masuk layar penuh & mulai hilang di jaringan | Menekan tombol lagi dalam 30 detik tetap melanjutkan percobaan yang sama tanpa peringatan |
| Sinyal "kembali ke halaman" gagal terkirim sehingga mahasiswa dikira masih di luar | Sinyal kehadiran ikut antrean yang sama dengan jawaban, dikirim berurutan dan diulang sampai berhasil, serta membawa nomor urut. Sinyal "pergi" yang terlambat tiba setelah "kembali" diabaikan server |

### Indikator yang dilihat mahasiswa

- **✓ Tersimpan**: semua jawaban sudah diterima server.
- **Menyimpan… / Mencoba ulang…**: ada perubahan yang sedang atau akan dikirim ulang.
- **Offline**, disertai banner kuning *"Koneksi terputus. N perubahan akan dikirim otomatis saat koneksi kembali.
  Jangan tutup halaman ini."*
- Banner merah jika sesi login berakhir.

### Batasan yang tetap ada

- Jika mahasiswa **mengganti perangkat atau browser** saat ada jawaban yang belum terkirim, jawaban itu tidak ikut
  pindah, karena antrean disimpan di perangkat lama. Membuka kuis di perangkat baru dihitung 1 peringatan.
- Offline lebih dari 45 detik tanpa meninggalkan halaman tidak dihitung pelanggaran, tetapi dicatat sebagai jeda
  tanpa sinyal kehadiran yang dapat dilihat dosen.
- Jawaban yang tiba **lebih dari 15 detik setelah batas waktu** ditolak server.
- Jika mahasiswa **offline sambil meninggalkan halaman lebih dari 60 detik**, aturan §5.2 tetap berlaku. Offline saja
  tanpa meninggalkan halaman **tidak** dihitung pelanggaran.
- Jendela browser yang kehilangan fokus (mis. karena mengklik notifikasi sistem atau monitor kedua) dihitung sebagai
  pindah aplikasi.

---

## 10. Konstanta dan pengaturan teknis

| Pengaturan | Nilai | Lokasi |
| --- | --- | --- |
| Batas peringatan sebelum dikirim otomatis | 3 | `QuizAttempt::MAX_VIOLATION_WARNINGS` |
| Batas berada di luar halaman | 60 detik | `QuizAttempt::MAX_AWAY_SECONDS` |
| Interval sinyal kehadiran (heartbeat) | 15 detik | `QuizAttempt::HEARTBEAT_SECONDS` |
| Jawaban ditolak bila tanpa sinyal kehadiran lebih dari | 45 detik | `QuizAttempt::HEARTBEAT_TIMEOUT_SECONDS` |
| Selisih maksimum nomor urut `seq` di atas jam server | 60 detik | `QuizAttempt::SEQ_MAX_DRIFT_SECONDS` |
| Percobaan yang waktunya belum dimulai dibatalkan setelah | 24 jam | `QuizAttempt::UNBEGUN_TTL_HOURS` |
| Mengulang tombol mulai setelah respons hilang | 30 detik | `QuizAttempt::BEGIN_RETRY_SECONDS` |
| Jeda antar percobaan | 10 menit | `QuizAttempt::RETRY_COOLDOWN_MINUTES` |
| Toleransi setelah batas waktu | 15 detik | `QuizAttempt::GRACE_SECONDS` |
| Nilai lulus default | 70 | `Quiz::DEFAULT_PASSING_SCORE` |
| Batas penyimpanan jawaban | 120 permintaan/menit per pengguna | `routes/web.php` (`throttle:120,1,kuis-jawab`) |
| Batas sinyal kehadiran / pencatatan pelanggaran | 90 / 30 permintaan/menit | `routes/web.php` |
| Batas mulai kuis / mulai waktu / kirim / buka halaman | 10 / 10 / 10 / 30 permintaan/menit | `routes/web.php` |

Setiap batas memakai penghitung terpisah (parameter ketiga `throttle`, mis. `kuis-pelanggaran`). Tanpa itu semua
endpoint berbagi satu penghitung per pengguna, sehingga banyak permintaan jawaban dapat membuat pencatatan pelanggaran
ditolak.
| Penutupan percobaan kedaluwarsa / ditinggalkan > 60 detik | Setiap menit | `routes/console.php` (`kuis:tutup-kedaluwarsa`) |
| Masa sesi login | 120 menit | `SESSION_LIFETIME` di `.env` |

Penutupan otomatis lewat scheduler hanya berjalan bila cron server menjalankan `php artisan schedule:run` setiap menit.
Tugas yang sama juga membatalkan percobaan yang waktunya tidak pernah dimulai. Bila cron mati, nilai tetap aman (setiap
endpoint menilai percobaan kedaluwarsa saat diakses), tetapi dashboard dapat menampilkan percobaan "berlangsung" yang
sebenarnya sudah habis; pantau cron server.

---

## 11. Referensi teknis singkat

| Endpoint (`/dashboard/kuis/…`) | Fungsi |
| --- | --- |
| `GET  /{section}` | Halaman kuis: ketentuan, status kunci, riwayat percobaan |
| `POST /{section}/mulai` | Mulai percobaan baru (atau lanjutkan yang berlangsung) |
| `GET  /percobaan/{attempt}` | Halaman pengerjaan. Sebelum waktu berjalan hanya layar aturan. Setelahnya berisi soal, setiap pembukaan = 1 peringatan, dan menerbitkan token perangkat baru |
| `POST /percobaan/{attempt}/mulai` | Mulai menghitung waktu (idempoten); mengembalikan batas waktu, jam server, token perangkat, dan HTML soal. Diulang setelah halaman mengirim heartbeat = 409 |
| `POST /percobaan/{attempt}/jawab` | Simpan jawaban / tanda ragu-ragu: `question` (posisi soal), `option` (posisi pilihan), `is_flagged`, `seq` |
| `POST /percobaan/{attempt}/pelanggaran` | Catat satu peringatan; melebihi batas = kirim & nilai |
| `POST /percobaan/{attempt}/kehadiran` | Sinyal `away` / `back` / `ping` (dengan nomor urut `seq`) |
| `POST /percobaan/{attempt}/kirim` | Kirim dan nilai |
| `GET  /percobaan/{attempt}/hasil` | Hasil & pembahasan (pemilik, atau pengguna dengan *pantau-progres*) |

ID percobaan di URL disamarkan (Hashids), bukan ID numerik asli. Permintaan `jawab`, `pelanggaran`, `kehadiran`, dan
`kirim` wajib membawa token perangkat (header `X-Quiz-Token`, atau field `quiz_token` pada form kirim); token yang
tidak cocok = 409 `device_conflict`. Jawaban tanpa heartbeat terbaru = 409 `heartbeat_required`.

| Tabel | Kolom penting |
| --- | --- |
| `quizzes` | `section_id` (unik, satu kuis per section), `question_count`, `duration_minutes`, `passing_score`, `max_attempts`, `show_discussion`, `status` |
| `quiz_attempts` | `attempt_number`, `status` (`berlangsung`/`selesai`), `score`, `is_passed`, `correct_count`, `total_questions`, `duration_minutes` (salinan durasi kuis saat dimulai), `question_order`, `option_order`, `started_at` (kosong = waktu belum berjalan), `submitted_at`, `auto_submitted`, `submit_reason` (`manual`/`waktu_habis`/`pelanggaran`), `violation_count`, `opened_at` (kosong = soal belum pernah dikirim ke browser), `left_at`, `presence_seq`, `last_seen_at` (heartbeat terakhir; kosong sesaat setelah mulai), `unmonitored_seconds` (jeda tanpa heartbeat), `client_token` (hash SHA-256 token perangkat) |
| `quiz_attempt_answers` | `question_option_id` (kosong = tidak dijawab), `is_correct`, `is_flagged`, `answer_seq`, `flag_seq` |

| Bagian | Berkas |
| --- | --- |
| Halaman & endpoint | `app/Http/Controllers/QuizController.php` |
| Mulai, simpan jawaban, pelanggaran, kehadiran, tutup kedaluwarsa | `app/Services/QuizAttemptService.php` |
| Penilaian | `app/Services/QuizGradingService.php` |
| Kunci section & progres | `app/Services/LearningProgressService.php`, `app/Support/SectionProgress.php` |
| Logika halaman pengerjaan (layar penuh, pelanggaran, antrean, heartbeat) | `resources/js/quiz-exam.js` |
| Soal (dikirim setelah waktu berjalan) | `resources/views/kuis/_questions.blade.php` |
| Test | `tests/Feature/QuizFlowTest.php`, `tests/Unit/QuizGradingServiceTest.php`, `tests/Feature/Security/` |
