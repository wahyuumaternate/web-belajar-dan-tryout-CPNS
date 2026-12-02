<x-layouts.dashboard active="bank-soal" title="Ubah Soal">

    <x-dashboard.breadcrumb :items="['Bank soal' => route('admin.questions.index', ['category' => $question->category]), 'Ubah soal' => null]" />
    <x-dashboard.page-heading title="Ubah Soal" subtitle="Perbarui soal, pilihan jawaban, dan pembahasannya." />

    @if ($locked)
        <div class="mb-5 flex max-w-3xl gap-3 rounded-xl border border-amber-500/30 bg-amber-50 px-4 py-3 text-sm text-amber-700">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
            <div>
                <p class="font-semibold">Soal ini sudah muncul di percobaan tryout peserta.</p>
                <p class="mt-0.5 text-xs">Subtes, pertanyaan, gambar, pilihan, kunci, dan poin terkunci agar riwayat hasil tetap konsisten. Subkategori, kesulitan, pembahasan, dan status tetap bisa diubah. Untuk merevisi isi, buat soal baru lalu arsipkan soal ini.</p>
            </div>
        </div>
    @endif

    <x-dashboard.form-card :action="route('admin.questions.update', $question)" method="PUT" files submit-label="Simpan Perubahan" :cancel-url="route('admin.questions.index', ['category' => $question->category])">
        @include('admin.questions._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
