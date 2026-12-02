<x-layouts.dashboard active="tryout-admin" title="Ubah Tryout">

    <x-dashboard.breadcrumb :items="['Tryout' => route('admin.quizzes.index'), $quiz->title => null]" />
    <x-dashboard.page-heading :title="'Ubah: '.$quiz->title" subtitle="Atur komposisi, durasi, dan status tryout.">
        @if ($quiz->usesFixedQuestions())
            <a href="{{ route('admin.quizzes.questions', $quiz) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pilih soal tetap</a>
        @endif
        <a href="{{ route('tryout.show', $quiz) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pratinjau</a>
    </x-dashboard.page-heading>

    <x-dashboard.form-card :action="route('admin.quizzes.update', $quiz)" method="PUT" submit-label="Simpan Perubahan" :cancel-url="route('admin.quizzes.index')">
        @include('admin.quizzes._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
