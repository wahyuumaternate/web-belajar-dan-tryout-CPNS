<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Database\Seeder;

/**
 * FAQ halaman Bantuan. Diselaraskan dengan aturan aplikasi (login Google, aturan tryout CAT, penilaian SKD).
 * Pertanyaan yang sudah ada diperbarui jawabannya, yang belum ada ditambahkan. FAQ buatan admin lain tidak disentuh.
 */
class FaqSeeder extends Seeder
{
    /**
     * @return list<array{0: string, 1: string, 2: string}> [kategori, pertanyaan, jawaban]
     */
    public static function items(): array
    {
        $warnings = QuizAttempt::MAX_VIOLATION_WARNINGS;
        $away = QuizAttempt::MAX_AWAY_SECONDS;
        $cooldown = QuizAttempt::RETRY_COOLDOWN_MINUTES;

        return [
            ['Akun', 'Bagaimana cara mendaftar?', 'Cukup klik "Masuk dengan Google" di halaman masuk. Akunmu langsung dibuat dan aktif tanpa perlu menunggu persetujuan admin.'],
            ['Akun', 'Apakah platform ini berbayar?', 'Tidak. Semua tryout, materi, pembahasan, dan leaderboard 100% gratis untuk peserta.'],
            ['Akun', 'Bisakah saya masuk dengan email dan kata sandi?', 'Tidak. Peserta hanya masuk lewat akun Google. Form email dan kata sandi di halaman masuk khusus untuk super admin.'],
            ['Akun', 'Saya tidak bisa lagi memakai akun Google yang lama. Bagaimana?', 'Hubungi admin lewat kontak WhatsApp di halaman Bantuan. Admin dapat memindahkan akunmu ke email Google yang baru sehingga riwayat nilaimu tetap ada.'],
            ['Akun', 'Bagaimana mengubah nama, foto, atau nomor WhatsApp?', 'Buka menu Pengaturan akun (ikon roda gigi di bagian bawah sidebar), ubah datanya, lalu tekan Simpan.'],

            ['Tryout', 'Berapa jumlah soal dan waktu tryout SKD?', 'Tryout SKD format baku berisi 110 soal: 30 TWK, 35 TIU, dan 45 TKP dengan waktu 100 menit, sama seperti ujian resmi. Admin juga dapat membuka tryout mini per subtes dengan jumlah soal dan waktu yang lebih singkat.'],
            ['Tryout', 'Apa beda percobaan resmi dan latihan?', 'Percobaan pertama di setiap tryout adalah percobaan resmi dan masuk leaderboard. Percobaan berikutnya adalah latihan: nilainya tetap tercatat di riwayatmu, tetapi tidak mengubah peringkat.'],
            ['Tryout', 'Kapan waktu tryout mulai berjalan?', 'Waktu baru berjalan saat kamu menekan "Masuk layar penuh & mulai" di halaman pengerjaan, dan mengikuti jam server, bukan jam perangkatmu.'],
            ['Tryout', 'Apa saja aturan selama mengerjakan tryout?', "Tryout wajib dikerjakan dalam layar penuh. Keluar layar penuh, pindah tab atau aplikasi, memuat ulang halaman, atau menekan tombol kembali masing-masing dihitung 1 peringatan. Setelah {$warnings} peringatan, pelanggaran berikutnya membuat tryout dikirim dan dinilai otomatis. Berada di luar halaman tryout lebih dari {$away} detik juga langsung mengirim tryout."],
            ['Tryout', 'Bagaimana jika koneksi internet saya terputus?', 'Setiap jawaban tersimpan otomatis begitu dipilih, jadi jawaban yang sudah tersimpan tidak hilang. Setelah koneksi kembali, buka lagi halaman tryout untuk melanjutkan. Membuka ulang halaman dihitung 1 peringatan, dan waktu tetap berjalan selama koneksi terputus.'],
            ['Tryout', 'Apa yang terjadi saat waktu habis?', 'Tryout dikirim otomatis dan semua jawaban yang sudah tersimpan langsung dinilai. Soal yang belum dijawab bernilai 0.'],
            ['Tryout', 'Bisakah saya menandai soal yang masih ragu?', 'Bisa. Tekan "Tandai ragu-ragu" pada soal tersebut. Nomornya akan ditandai di navigasi soal supaya mudah ditinjau ulang sebelum mengirim.'],
            ['Tryout', 'Berapa kali saya boleh mengerjakan ulang tryout?', "Tanpa batas, dengan jeda {$cooldown} menit antar percobaan. Ingat, hanya percobaan pertama yang masuk leaderboard."],
            ['Tryout', 'Bisakah tryout dikerjakan lewat HP?', 'Bisa, lewat browser di HP maupun laptop. Gunakan koneksi yang stabil dan jangan berpindah aplikasi selama mengerjakan, karena itu dihitung sebagai pelanggaran.'],

            ['Penilaian', 'Bagaimana penilaian TWK dan TIU?', 'Setiap jawaban benar bernilai 5. Jawaban salah dan soal kosong bernilai 0, jadi sebaiknya jangan mengosongkan soal.'],
            ['Penilaian', 'Bagaimana penilaian TKP?', 'Setiap pilihan jawaban TKP memiliki poin 1 sampai 5 sesuai kualitas sikapnya. Soal yang tidak dijawab bernilai 0.'],
            ['Penilaian', 'Kapan saya dinyatakan lolos ambang batas?', 'Hanya bila nilai TWK, TIU, dan TKP masing-masing memenuhi ambang batasnya. Total nilai yang tinggi tidak menutupi subtes yang kurang. Tryout mini tidak dinilai lolos atau tidaknya.'],
            ['Penilaian', 'Berapa ambang batas yang dipakai?', 'Ambang batas mengikuti pengaturan admin untuk tahun seleksi berjalan dan tampil di Beranda serta halaman hasil. Angkanya bisa berubah mengikuti peraturan Menteri PANRB terbaru.'],
            ['Penilaian', 'Di mana saya bisa melihat pembahasan soal?', 'Setelah tryout dikirim, buka halaman hasilnya atau menu Nilai & perkembangan, lalu pilih "Pembahasan". Di sana ada kunci, poin TKP setiap pilihan, pembahasan per soal, dan subkategori yang paling perlu kamu pelajari.'],

            ['Leaderboard & Instansi', 'Siapa saja yang masuk leaderboard?', 'Hanya percobaan resmi (percobaan pertama) setiap peserta. Kamu bisa melihat peringkat nasional atau memfilternya per instansi incaran.'],
            ['Leaderboard & Instansi', 'Bisakah nama saya disembunyikan di leaderboard?', 'Bisa. Tekan "Jadi anonim" di halaman Leaderboard atau centang pilihannya di Pengaturan akun. Peserta lain akan melihatmu sebagai "Peserta Anonim" tanpa provinsi, sementara peringkatmu tetap dihitung.'],
            ['Leaderboard & Instansi', 'Apa gunanya instansi incaran?', 'Kamu bisa memilih hingga 3 instansi incaran di menu Instansi & formasi. Pilihan ini dipakai untuk membandingkan nilaimu dengan peserta lain yang mengincar instansi yang sama di leaderboard dan halaman hasil.'],

            ['Materi', 'Apa saja isi materi belajar?', 'Materi berupa PDF per bab untuk TWK, TIU, dan TKP, dikelompokkan per subkategori sesuai kisi-kisi SKD. Setelah selesai membaca, tandai materi sebagai selesai untuk memantau progresmu.'],

            ['Seleksi CPNS', 'Apakah soal di sini sama dengan soal ujian resmi?', 'Tidak. Soal di sini adalah latihan dan simulasi yang disusun mengikuti kisi-kisi SKD. Nilai tryout tidak berpengaruh pada seleksi resmi.'],
            ['Seleksi CPNS', 'Di mana pendaftaran CPNS resmi?', 'Pendaftaran CPNS resmi hanya melalui portal SSCASN BKN di sscasn.bkn.go.id dan tidak dipungut biaya. Waspadai pihak yang menjanjikan kelulusan dengan imbalan uang. Ikuti juga informasi terbaru di menu Berita CPNS.'],
        ];
    }

    public function run(): void
    {
        $adminId = User::role(AppPermissions::ROLE_SUPER_ADMIN)->value('id') ?? User::value('id');

        if ($adminId === null) {
            return;
        }

        // Pertanyaan lama yang tidak lagi sesuai: peserta tidak memakai kata sandi.
        Faq::where('question', 'Bagaimana jika saya lupa kata sandi?')->delete();

        foreach (self::items() as $order => [$category, $question, $answer]) {
            Faq::updateOrCreate(['question' => $question], [
                'answer' => $answer,
                'category' => $category,
                'order' => $order + 1,
                'status' => 'dipublikasikan',
                'managed_by' => Faq::where('question', $question)->value('managed_by') ?? $adminId,
            ]);
        }
    }
}
