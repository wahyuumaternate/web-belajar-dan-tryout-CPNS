<x-layouts.dashboard active="tryout-admin" title="Buat Tryout">

    <x-dashboard.breadcrumb :items="['Tryout' => route('admin.quizzes.index'), 'Buat tryout' => null]" />
    <x-dashboard.page-heading title="Buat Tryout" subtitle="Format baku SKD: 30 TWK, 35 TIU, 45 TKP, 100 menit. Tryout mini per subtes juga bisa." />

    <x-dashboard.form-card :action="route('admin.quizzes.store')" submit-label="Simpan Tryout" :cancel-url="route('admin.quizzes.index')">
        @include('admin.quizzes._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
