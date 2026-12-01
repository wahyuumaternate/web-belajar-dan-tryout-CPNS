@props(['quizzes'])

{{-- Peringatan kuis dipublikasikan yang soal siapnya tidak lagi mencukupi (mis. soal diarsipkan). --}}
@if ($quizzes->isNotEmpty())
    <div class="mt-6 rounded-xl bg-amber-50 px-5 py-4 text-sm text-amber-700">
        <p class="font-semibold">{{ $quizzes->count() }} kuis tidak dapat dikerjakan karena soal siap di bank soal kurang dari jumlah soal kuis:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($quizzes as $quiz)
                <li>
                    {{ $quiz->section->title }} — butuh {{ $quiz->question_count }} soal.
                    @can('kelola-bank-soal')
                        <a href="{{ route('admin.sections.show', ['section' => $quiz->section, 'tab' => 'soal']) }}" class="font-semibold underline">Kelola bank soal</a>
                    @endcan
                </li>
            @endforeach
        </ul>
    </div>
@endif
