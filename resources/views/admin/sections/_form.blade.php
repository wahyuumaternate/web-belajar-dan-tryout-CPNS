@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
@endphp

<div class="mb-5">
    <label for="course_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Mata kuliah <span class="text-danger-600">*</span></label>
    <select id="course_id" name="course_id" required class="{{ $fieldClass }}">
        @foreach ($courses as $course)
            <option value="{{ $course->id }}" @selected((int) old('course_id', $section->course_id) === $course->id)>{{ $course->code }} · {{ $course->name }}</option>
        @endforeach
    </select>
    @if ($courses->isEmpty())
        <p class="mt-1.5 text-xs text-danger-600">Kamu belum menjadi dosen pengampu mata kuliah mana pun. Minta admin prodi menambahkanmu sebagai pengampu.</p>
    @endif
    <x-input-error :messages="$errors->get('course_id')" class="mt-1.5" />
</div>

<div class="grid sm:grid-cols-[1fr_9rem] gap-4 mb-5">
    <div>
        <label for="title" class="block text-sm font-semibold text-slate-700 mb-1.5">Judul section <span class="text-danger-600">*</span></label>
        <input id="title" name="title" value="{{ old('title', $section->title) }}" required maxlength="200" placeholder="mis. Website Dasar" class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
    </div>
    <div>
        <label for="sort_order" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor urut <span class="text-danger-600">*</span></label>
        <input id="sort_order" type="number" min="1" max="9999" name="sort_order" value="{{ old('sort_order', $section->sort_order) }}" required class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('sort_order')" class="mt-1.5" />
    </div>
</div>

<div class="mb-5">
    <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Deskripsi</label>
    <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $fieldClass }}">{{ old('description', $section->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
</div>

<div class="max-w-xs">
    <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
    <select id="status" name="status" required class="{{ $fieldClass }}">
        @foreach (\App\Models\Section::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $section->status) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <p class="mt-1.5 text-xs text-slate-400">Hanya section Dipublikasikan yang tampil ke mahasiswa mata kuliah ini, sesuai nomor urut.</p>
    <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
</div>
