<x-layouts.dashboard active="mata-kuliah" title="Tambah Section">

    @php
        $currentCourse = $courses->firstWhere('id', $section->course_id);
        $crumbs = ['Mata kuliah' => route('admin.courses.index')];
        if ($currentCourse) {
            $crumbs[$currentCourse->name] = route('admin.courses.show', $currentCourse);
        }
        $crumbs['Tambah section'] = null;
    @endphp

    <x-dashboard.breadcrumb :items="$crumbs" />
    <x-dashboard.page-heading title="Tambah Section" subtitle="Section dipelajari berurutan; setiap section berisi materi dan satu kuis penutup." />

    <x-dashboard.form-card :action="route('admin.sections.store')" submit-label="Simpan Section" :cancel-url="$currentCourse ? route('admin.courses.show', $currentCourse) : route('admin.courses.index')">
        @include('admin.sections._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
