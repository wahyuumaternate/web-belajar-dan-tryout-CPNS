<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Berita seleksi CASN dari rilis resmi BKN (bkn.go.id), diringkas dengan tautan ke sumbernya.
 * Pengumuman demo dihapus; berita yang sudah ada (berdasarkan slug) diperbarui.
 */
class BknNewsSeeder extends Seeder
{
    /**
     * @var list<array{slug: string, title: string, summary: string, body: string, is_banner: bool, published_at: string}>
     */
    public const NEWS = [
        [
            'slug' => 'pendaftaran-casn-2026-2027-dimulai-27-november',
            'title' => 'Pendaftaran CASN 2026–2027 Dimulai 27 November, Dokumen Pelamar Disederhanakan',
            'summary' => 'Pendaftaran dibuka 27 November 2026 lewat SSCASN dengan 154.052 formasi CPNS. SKD dan SKB direncanakan Januari–Maret 2027.',
            'is_banner' => true,
            'published_at' => '2026-11-25 10:00:00',
            'body' => <<<'MD'
Badan Kepegawaian Negara (BKN) bersama Panitia Seleksi Nasional (Panselnas) mengumumkan bahwa pendaftaran seleksi Calon ASN (CASN) 2026–2027 **dimulai 27 November 2026**. Kepala BKN Prof. Zudan menekankan bahwa seleksi kali ini mengedepankan penyederhanaan, kemudahan, dan keadilan bagi seluruh pelamar.

**Jadwal**

- Pendaftaran: mulai 27 November 2026
- Seleksi administrasi: minggu pertama Desember 2026
- SKD dan SKB: direncanakan Januari–Maret 2027

**Dokumen yang disederhanakan**

- Surat lamaran dan surat pernyataan digabung menjadi satu dokumen.
- Dokumen akademik cukup berupa transkrip nilai.
- Pasfoto tidak lagi wajib diunggah.
- Ketentuan meterai serta tanda tangan (basah maupun elektronik) tetap berlaku.

**Formasi**

Kebutuhan ASN tahun ini 167.113, termasuk **154.052 formasi CPNS**. Sebanyak 118.208 formasi diarahkan untuk program prioritas Presiden, antara lain 70.000 kehutanan, 26.614 dosen, 13.362 tenaga kesehatan, dan 3.621 guru dan tenaga kependidikan. Sisanya, 35.844 formasi, untuk sektor prioritas nasional seperti hukum, statistik, ketahanan pangan, pengawasan keuangan, keamanan siber, dan diplomasi.

**Pelaksanaan ujian**

Peserta diperkirakan sekitar tiga juta orang. BKN menyiapkan 3.995 perangkat ujian dengan kapasitas sekitar 15.980 peserta per hari (empat sesi), di 36 titik kantor BKN dan 107 titik lokasi mandiri di 35 provinsi. Ujian memakai CAT dengan *face recognition* dan *live score*.

Pendaftaran hanya melalui portal resmi [sscasn.bkn.go.id](https://sscasn.bkn.go.id). Kendala teknis dapat diadukan ke Helpdesk BKN. BKN mengimbau masyarakat tidak mudah percaya informasi tanpa sumber jelas.

*Sumber: [BKN, 25 November 2026](https://www.bkn.go.id/dimulai-27-november-bkn-siapkan-proses-pendaftaran-casn-2026-2027-yang-lebih-sederhana-mudah-dan-transparan/)*
MD,
        ],
        [
            'slug' => 'portal-sscasn-dibuka-pppk-bisa-daftar-cpns',
            'title' => 'Portal SSCASN Sudah Dibuka sejak 17 November, PPPK Boleh Ikut Daftar CPNS',
            'summary' => 'Calon pelamar sudah bisa membuat akun SSCASN. Target penetapan NIP CPNS 1 Juni 2027.',
            'is_banner' => false,
            'published_at' => '2026-11-23 10:00:00',
            'body' => <<<'MD'
Dalam rapat dengar pendapat dengan Komisi II DPR RI dan Kementerian PANRB pada 23 November 2026, Kepala BKN Prof. Zudan menyampaikan bahwa **portal SSCASN sudah dibuka sejak 17 November 2026** agar calon peserta dapat menyiapkan akun lebih awal. Saat itu tercatat 278.241 orang telah membuat akun.

**Poin penting**

- Pelamar diproyeksikan sekitar 3 juta orang (asumsi 20 kali jumlah formasi).
- Ujian tetap memakai CAT dengan *face recognition* dan *live score*, dengan kapasitas sekitar 15.980 peserta per hari.
- Lokasi ujian: sekitar 36 titik di kantor BKN dan 107 titik lokasi mandiri di 35 provinsi. Peserta di luar negeri dilayani melalui KBRI, KJRI, konsulat, KDEI Taiwan, serta PTRI di Jenewa dan New York.
- Pada 2026 ada tiga tahapan: pengumuman seleksi, pendaftaran, dan seleksi administrasi (termasuk pengumuman hasil, masa sanggah, dan jawab sanggah). Tujuh tahapan lanjutan berlangsung pada 2027.
- **Target penetapan NIP CPNS: 1 Juni 2027**, dengan keseluruhan proses sekitar 181 hari.
- Materi SKD dan SKB dijadwalkan diserahkan Kemdiktisaintek pada Desember 2026. Panselnas, BRIN, BSSN, dan BPKP ikut menjaga keamanan sistem.

**PPPK boleh melamar CPNS**

Dari sekitar 3,3 juta PPPK, sebanyak 1,47 juta orang memenuhi syarat mengikuti seleksi CPNS. Prof. Zudan menegaskan seluruh PPPK pada prinsipnya boleh melamar CPNS dan tidak terkunci oleh NIP PPPK, selama memenuhi persyaratan.

*Sumber: [BKN, 23 November 2026](https://www.bkn.go.id/pemerintah-matangkan-kesiapan-seleksi-casn-2026-2027-prof-zudan-portal-bkn-sudah-dibuka-dan-pppk-bisa-ikut-daftar-cpns/)*
MD,
        ],
        [
            'slug' => 'waspada-oknum-yang-menjanjikan-kelulusan-casn',
            'title' => 'Waspada Oknum yang Menjanjikan Kelulusan CASN',
            'summary' => 'BKN mengingatkan seleksi CASN tidak dipungut biaya dan pelamar yang menyerahkan uang kepada oknum dapat dikenai pidana.',
            'is_banner' => false,
            'published_at' => '2023-10-19 10:00:00',
            'body' => <<<'MD'
BKN berulang kali mengingatkan pelamar CASN agar tidak tergiur tawaran kelulusan instan dengan imbalan uang. Imbauan ini disampaikan dalam siaran pers BKN pada 19 Oktober 2023 dan tetap relevan untuk seleksi tahun ini.

**Yang perlu diingat**

- Tidak ada jalur lulus tanpa mengikuti tahapan seleksi. Surat pengangkatan ASN yang beredar di luar jalur resmi adalah palsu.
- Pelamar yang menyerahkan uang kepada oknum dianggap ikut bertransaksi; **pelamar dan oknum sama-sama dapat dikenai pidana**. BKN melibatkan pihak berwajib.
- Seleksi tidak dipungut biaya. Pembiayaannya ditanggung APBN.
- Hasil ujian CAT dapat langsung dilihat peserta, dan prosesnya ditayangkan secara terbuka. Seluruh tahapan seleksi diumumkan secara resmi.

**Kanal pengaduan resmi**

- Pengaduan dan konsultasi CASN: [helpdesk-sscasn.bkn.go.id](https://helpdesk-sscasn.bkn.go.id) atau email helpdesk.casn@bkn.go.id
- Pengaduan kepegawaian: [lapor.go.id](https://www.lapor.go.id)

*Sumber: [BKN, siaran pers 19 Oktober 2023](https://www.bkn.go.id/pelamar-casn-diminta-tidak-bertransaksi-dengan-oknum-seleksi/)*
MD,
        ],
    ];

    public function run(): void
    {
        Announcement::where('slug', 'selamat-datang')->delete();

        foreach (self::NEWS as $news) {
            Announcement::updateOrCreate(['slug' => $news['slug']], [
                ...$news,
                'published_at' => Carbon::parse($news['published_at'], 'Asia/Jakarta'),
            ]);
        }
    }
}
