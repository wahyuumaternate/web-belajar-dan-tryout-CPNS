<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Mahasiswa - LMS Prodi Informatika</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0F172A; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 16px 0 6px; }
        .muted { color: #64748B; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #CBD5E1; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #EEF2F7; font-weight: bold; }
        .num { text-align: right; }
        .pass { color: #059669; font-weight: bold; }
        .fail { color: #DC2626; }
    </style>
</head>
<body>
    <h1>Rekap Progres & Nilai Kuis Mahasiswa</h1>
    <p class="muted">LMS Prodi Informatika — Universitas Khairun · Dibuat {{ $generatedAt->locale('id')->translatedFormat('j F Y, H:i') }} · {{ $rows->count() }} mahasiswa</p>

    <h2>Ringkasan per section</h2>
    <table>
        <thead>
            <tr>
                <th>Section</th>
                <th class="num">Peserta kuis</th>
                <th class="num">Lulus</th>
                <th class="num">Tingkat kelulusan</th>
                <th class="num">Rata-rata nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sectionRecap as $row)
                <tr>
                    <td>{{ $row['section']->label() }}</td>
                    <td class="num">{{ $row['takers'] }}</td>
                    <td class="num">{{ $row['passed'] }}</td>
                    <td class="num">{{ $row['pass_rate'] !== null ? number_format($row['pass_rate'], 1).'%' : '-' }}</td>
                    <td class="num">{{ $row['average_score'] !== null ? number_format($row['average_score'], 1) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada section yang dipublikasikan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rekap per mahasiswa</h2>
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama</th>
                <th class="num">Progres</th>
                <th class="num">Section selesai</th>
                <th class="num">Rata-rata</th>
                @foreach ($sections as $section)
                    <th class="num">{{ $section->course?->code }} S{{ $section->sort_order }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['user']->nim ?? '-' }}</td>
                    <td>{{ $row['user']->name }}</td>
                    <td class="num">{{ $row['summary']['percent'] }}%</td>
                    <td class="num">{{ $row['summary']['completed_sections'] }}/{{ $row['summary']['total_sections'] }}</td>
                    <td class="num">{{ $row['summary']['average_best_score'] !== null ? number_format($row['summary']['average_best_score'], 1) : '-' }}</td>
                    @foreach ($sections as $section)
                        @php $item = $row['progress']->get($section->id); @endphp
                        <td class="num {{ $item?->bestScore === null ? '' : ($item->hasPassedQuiz ? 'pass' : 'fail') }}">
                            {{ $item === null ? '·' : ($item->bestScore !== null ? number_format($item->bestScore, 0) : '-') }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 5 + $sections->count() }}">Belum ada mahasiswa.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top: 8px;">S1, S2, … = nilai kuis terbaik per section sesuai nomor urut. Hijau = lulus, merah = belum lulus, "-" = belum mengerjakan.</p>
</body>
</html>
