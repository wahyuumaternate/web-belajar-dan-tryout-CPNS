<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Contoh struktur pembelajaran: mata kuliah → section → materi → kuis, beserta bank soal. Mahasiswa dan dosen
 * demo (bila ada) langsung terdaftar di mata kuliah contoh.
 */
class LmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Section::exists()) {
            return;
        }

        $course = Course::create([
            'code' => 'IF201',
            'name' => 'Pemrograman Website',
            'slug' => 'pemrograman-website',
            'description' => 'Dari struktur halaman web hingga sisi server.',
            'enrollment_code' => Course::generateEnrollmentCode(),
            'status' => 'dipublikasikan',
        ]);

        $course->syncLecturers(User::where('email', 'dosen@example.com')->pluck('id')->all());

        if ($mahasiswa = User::where('email', 'mahasiswa@example.com')->first()) {
            $course->enroll($mahasiswa);
        }

        $website = $this->section($course, 1, 'Website Dasar', 'Fondasi pembuatan halaman web: struktur, tampilan, dan interaksi.');

        $this->material($website, 1, 'Pengenalan HTML', "## Apa itu HTML?\n\nHTML (*HyperText Markup Language*) menyusun **struktur** halaman web memakai elemen seperti `<h1>`, `<p>`, dan `<a>`.\n\n- Elemen dibuka dan ditutup dengan tag\n- Atribut memberi informasi tambahan, mis. `href` pada `<a>`");
        $this->material($website, 2, 'Dasar CSS', "## Mengatur tampilan dengan CSS\n\nCSS (*Cascading Style Sheets*) mengatur **tampilan**: warna, ukuran huruf, tata letak.\n\nSelektor memilih elemen, lalu deklarasi `properti: nilai;` diterapkan padanya.");
        $this->material($website, 3, 'Dasar JavaScript', "## Interaksi dengan JavaScript\n\nJavaScript menambahkan **perilaku** pada halaman: merespons klik, memvalidasi formulir, dan memperbarui isi halaman tanpa memuat ulang.");

        $this->questions($website, [
            ['Tag HTML untuk membuat tautan adalah?', ['<a>', '<link>', '<href>', '<url>'], 'HTML'],
            ['Tag HTML untuk judul tingkat paling tinggi adalah?', ['<h1>', '<h6>', '<head>', '<title>'], 'HTML'],
            ['Atribut yang menentukan alamat tujuan tautan adalah?', ['href', 'src', 'alt', 'rel'], 'HTML'],
            ['Properti CSS untuk mengubah warna teks adalah?', ['color', 'font-color', 'text-color', 'background'], 'CSS'],
            ['Selektor CSS untuk elemen dengan id "menu" adalah?', ['#menu', '.menu', 'menu', '*menu'], 'CSS'],
            ['Kata kunci JavaScript untuk mendeklarasikan variabel yang nilainya tidak berubah adalah?', ['const', 'let', 'var', 'static'], 'JavaScript'],
            ['Method untuk mencetak pesan ke konsol peramban adalah?', ['console.log()', 'print()', 'echo()', 'alert.log()'], 'JavaScript'],
            ['Bahasa yang mengatur struktur halaman web adalah?', ['HTML', 'CSS', 'JavaScript', 'SQL'], null],
        ]);

        $website->quiz()->create([
            'title' => 'Kuis Section 1 — Website Dasar',
            'description' => 'Uji pemahamanmu tentang HTML, CSS, dan JavaScript dasar.',
            'question_count' => 5,
            'duration_minutes' => 15,
            'passing_score' => 70,
            'max_attempts' => null,
            'show_discussion' => true,
            'status' => 'dipublikasikan',
        ]);

        $backend = $this->section($course, 2, 'Pemrograman Backend', 'Mengenal sisi server: HTTP, basis data, dan framework.');

        $this->material($backend, 1, 'Konsep Client-Server dan HTTP', "## Client dan server\n\nPeramban (*client*) mengirim **request** HTTP ke server, lalu server membalas dengan **response** berisi status dan data.");
        $this->material($backend, 2, 'Pengantar Basis Data Relasional', "## Tabel, baris, dan kolom\n\nBasis data relasional menyimpan data dalam **tabel** yang saling terhubung melalui *primary key* dan *foreign key*.");

        $this->questions($backend, [
            ['Kode status HTTP untuk "tidak ditemukan" adalah?', ['404', '200', '500', '301'], 'HTTP'],
            ['Method HTTP yang umum dipakai untuk mengirim data formulir adalah?', ['POST', 'GET', 'HEAD', 'OPTIONS'], 'HTTP'],
            ['Perintah SQL untuk mengambil data adalah?', ['SELECT', 'INSERT', 'UPDATE', 'DELETE'], 'SQL'],
            ['Kolom yang mengidentifikasi setiap baris secara unik disebut?', ['Primary key', 'Foreign key', 'Index', 'View'], 'SQL'],
            ['Kode status HTTP untuk respons berhasil adalah?', ['200', '404', '403', '302'], 'HTTP'],
        ]);

        $backend->quiz()->create([
            'title' => 'Kuis Section 2 — Pemrograman Backend',
            'question_count' => 5,
            'duration_minutes' => 15,
            'passing_score' => 70,
            'status' => 'dipublikasikan',
        ]);
    }

    private function section(Course $course, int $order, string $title, string $description): Section
    {
        return Section::create([
            'course_id' => $course->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => $description,
            'sort_order' => $order,
            'status' => 'dipublikasikan',
        ]);
    }

    private function material(Section $section, int $order, string $title, string $body): void
    {
        LearningMaterial::create([
            'section_id' => $section->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'type' => 'artikel',
            'body' => $body,
            'sort_order' => $order,
            'status' => 'dipublikasikan',
        ]);
    }

    /**
     * @param  list<array{0: string, 1: list<string>, 2: ?string}>  $items  pilihan pertama adalah kunci jawaban
     */
    private function questions(Section $section, array $items): void
    {
        foreach ($items as [$text, $options, $topic]) {
            $question = Question::create([
                'section_id' => $section->id,
                'question_text' => $text,
                'explanation' => "Jawaban yang benar adalah {$options[0]}.",
                'topic' => $topic,
                'difficulty' => 'mudah',
                'status' => 'siap',
            ]);

            foreach ($options as $i => $option) {
                $question->options()->create(['option_text' => $option, 'is_correct' => $i === 0, 'order' => $i]);
            }
        }
    }
}
