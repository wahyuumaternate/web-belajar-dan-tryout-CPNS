@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    $canManageLecturers = auth()->user()->can('atur-mata-kuliah');
    $selected = collect(old('lecturers', $selectedLecturers))->map(fn ($id) => (int) $id)->all();
@endphp

<div class="grid sm:grid-cols-[10rem_1fr] gap-4 mb-5">
    <div>
        <label for="code" class="block text-sm font-semibold text-slate-700 mb-1.5">Kode MK <span class="text-danger-600">*</span></label>
        <input id="code" name="code" value="{{ old('code', $course->code) }}" required maxlength="20" placeholder="mis. IF201" class="{{ $fieldClass }} uppercase">
        <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
    </div>
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama mata kuliah <span class="text-danger-600">*</span></label>
        <input id="name" name="name" value="{{ old('name', $course->name) }}" required maxlength="200" placeholder="mis. Pemrograman Website" class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>
</div>

<div class="mb-5">
    <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Deskripsi</label>
    <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $fieldClass }}">{{ old('description', $course->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
</div>

<div class="mb-5 max-w-xs">
    <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
    <select id="status" name="status" required class="{{ $fieldClass }}">
        @foreach (\App\Models\Course::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $course->status) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <p class="mt-1.5 text-xs text-slate-400">Mahasiswa hanya dapat bergabung dan belajar di mata kuliah berstatus Dipublikasikan.</p>
    <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
</div>

<fieldset>
    <legend class="block text-sm font-semibold text-slate-700 mb-1.5">Dosen pengampu</legend>
    @if ($canManageLecturers)
        <div class="grid sm:grid-cols-2 gap-2 max-h-64 overflow-y-auto rounded-lg border border-slate-200 p-3">
            @forelse ($lecturerOptions as $lecturer)
                <label class="flex items-start gap-2.5 rounded-md px-2 py-1.5 text-sm hover:bg-slate-50">
                    <input type="checkbox" name="lecturers[]" value="{{ $lecturer->id }}" @checked(in_array($lecturer->id, $selected, true)) class="mt-0.5 rounded border-slate-300 text-navy-700 focus:ring-navy-500">
                    <span><span class="font-medium text-slate-800">{{ $lecturer->name }}</span><span class="block text-xs text-slate-400">{{ $lecturer->email }}</span></span>
                </label>
            @empty
                <p class="text-sm text-slate-400">Belum ada pengguna dengan role Dosen.</p>
            @endforelse
        </div>
        <p class="mt-1.5 text-xs text-slate-400">Hanya dosen pengampu yang dapat mengelola section, materi, bank soal, kuis, dan melihat progres mahasiswa mata kuliah ini.</p>
    @else
        <p class="text-sm text-slate-600">{{ $lecturerOptions->whereIn('id', $selected)->pluck('name')->join(', ') ?: '—' }}</p>
        <p class="mt-1 text-xs text-slate-400">Dosen pengampu diatur oleh admin prodi.</p>
    @endif
    <x-input-error :messages="$errors->get('lecturers')" class="mt-1.5" />
    <x-input-error :messages="$errors->get('lecturers.*')" class="mt-1.5" />
</fieldset>
