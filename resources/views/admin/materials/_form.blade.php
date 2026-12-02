@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    $isEdit = $material->exists;
    $currentType = old('type', $material->type ?? 'artikel');
    $currentVideoSource = old('video_source', ($isEdit && $material->isUploadedVideo()) ? 'file' : 'url');
    $fileTypes = collect(\App\Models\LearningMaterial::FILE_TYPES)->map(fn ($rules) => ['accept' => $rules['accept'], 'hint' => $rules['hint']]);
    $existingFile = $isEdit && $material->hasFile() ? ['type' => $material->type, 'name' => $material->file_name] : null;
@endphp

<div x-data="{
    category: @js(old('category', $material->category)),
    subcategories: @js(\App\Support\Skd::SUBCATEGORIES),
    subcategory: @js(old('subcategory', $material->subcategory)),
    type: @js($currentType),
    videoSource: @js($currentVideoSource),
    fileTypes: @js($fileTypes),
    existingFile: @js($existingFile),
    get needsUpload() { return this.fileTypes[this.type] !== undefined && (this.type !== 'video' || this.videoSource === 'file') },
    get fileAccept() { return this.fileTypes[this.type]?.accept ?? '' },
    get fileHint() { return this.fileTypes[this.type]?.hint ?? '' },
}">
    <div class="grid sm:grid-cols-[1fr_1fr_9rem] gap-4 mb-5">
        <div>
            <label for="category" class="block text-sm font-semibold text-slate-700 mb-1.5">Subtes <span class="text-danger-600">*</span></label>
            <select id="category" name="category" x-model="category" @change="subcategory = Object.keys(subcategories[category])[0]" required class="{{ $fieldClass }}">
                @foreach (\App\Support\Skd::CATEGORIES as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category')" class="mt-1.5" />
        </div>
        <div>
            <label for="subcategory" class="block text-sm font-semibold text-slate-700 mb-1.5">Subkategori <span class="text-danger-600">*</span></label>
            <select id="subcategory" name="subcategory" x-model="subcategory" required class="{{ $fieldClass }}">
                <template x-for="(label, key) in subcategories[category]" :key="key">
                    <option :value="key" x-text="label" :selected="key === subcategory"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('subcategory')" class="mt-1.5" />
        </div>
        <div>
            <label for="sort_order" class="block text-sm font-semibold text-slate-700 mb-1.5">Urutan <span class="text-danger-600">*</span></label>
            <input id="sort_order" type="number" min="0" max="9999" name="sort_order" value="{{ old('sort_order', $material->sort_order ?? 1) }}" required class="{{ $fieldClass }}">
            <x-input-error :messages="$errors->get('sort_order')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid sm:grid-cols-[1fr_14rem] gap-4 mb-5">
        <div>
            <label for="title" class="block text-sm font-semibold text-slate-700 mb-1.5">Judul <span class="text-danger-600">*</span></label>
            <input id="title" name="title" value="{{ old('title', $material->title ?? '') }}" required maxlength="200" class="{{ $fieldClass }}">
            <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
        </div>
        <div>
            <label for="type" class="block text-sm font-semibold text-slate-700 mb-1.5">Tipe materi</label>
            <select id="type" name="type" x-model="type" required class="{{ $fieldClass }}">
                @foreach (\App\Models\LearningMaterial::TYPES as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-1.5" />
        </div>
    </div>

    <div class="mb-5">
        <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Deskripsi singkat</label>
        <textarea id="description" name="description" rows="2" maxlength="1000" class="{{ $fieldClass }}">{{ old('description', $material->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    <div x-show="type === 'artikel'" x-cloak class="mb-5">
        <label for="body" class="block text-sm font-semibold text-slate-700 mb-1.5">Isi artikel</label>
        <textarea id="body" name="body" rows="14" class="{{ $fieldClass }} font-mono">{{ old('body', $material->body ?? '') }}</textarea>
        <p class="mt-1.5 text-xs text-slate-400">Mendukung Markdown (<code>## Judul</code>, <code>**tebal**</code>, daftar dengan <code>-</code>, <code>`kode`</code>, tautan). Kode HTML tidak diproses.</p>
        <x-input-error :messages="$errors->get('body')" class="mt-1.5" />
    </div>

    <div x-show="type === 'video'" x-cloak class="mb-5">
        <p class="block text-sm font-semibold text-slate-700 mb-2">Sumber video</p>
        <div class="flex flex-wrap gap-4">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="radio" name="video_source" value="url" x-model="videoSource" class="text-navy-700 focus:ring-navy-500/30">
                Tautan YouTube / Vimeo
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="radio" name="video_source" value="file" x-model="videoSource" class="text-navy-700 focus:ring-navy-500/30">
                Unggah berkas video
            </label>
        </div>
        <x-input-error :messages="$errors->get('video_source')" class="mt-1.5" />

        <div x-show="videoSource === 'url'" class="mt-3">
            <label for="video_url" class="block text-sm font-semibold text-slate-700 mb-1.5">Tautan video</label>
            <input id="video_url" type="url" name="video_url" value="{{ old('video_url', $material->video_url ?? '') }}" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." class="{{ $fieldClass }}">
            <p class="mt-1.5 text-xs text-slate-400">YouTube dan Vimeo tampil langsung di halaman materi. Tautan HTTPS lain tampil sebagai tombol buka video.</p>
            <x-input-error :messages="$errors->get('video_url')" class="mt-1.5" />
        </div>
    </div>

    <div x-show="needsUpload" x-cloak class="mb-5">
        <label for="file" class="block text-sm font-semibold text-slate-700 mb-1.5">Berkas materi</label>
        <template x-if="existingFile && existingFile.type === type">
            <p class="mb-2 text-xs text-slate-500">Berkas saat ini: <span class="font-semibold" x-text="existingFile.name"></span>. Pilih berkas baru hanya bila ingin menggantinya.</p>
        </template>
        <x-file-input id="file" name="file" x-bind:accept="fileAccept" />
        <p class="mt-1.5 text-xs text-slate-400"><span x-text="fileHint"></span> Disimpan privat; hanya pengguna yang masuk yang bisa membukanya.</p>
        <x-input-error :messages="$errors->get('file')" class="mt-1.5" />
    </div>

    <div x-show="type === 'tautan'" x-cloak class="mb-5">
        <label for="link_url" class="block text-sm font-semibold text-slate-700 mb-1.5">Tautan eksternal</label>
        <input id="link_url" type="url" name="link_url" value="{{ old('link_url', $material->link_url ?? '') }}" maxlength="255" placeholder="https://..." class="{{ $fieldClass }}">
        <p class="mt-1.5 text-xs text-slate-400">Harus diawali https://. Dibuka di tab baru.</p>
        <x-input-error :messages="$errors->get('link_url')" class="mt-1.5" />
    </div>

    <div class="max-w-xs">
        <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
        <select id="status" name="status" required class="{{ $fieldClass }}">
            @foreach (\App\Models\LearningMaterial::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $material->status ?? 'draft') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="mt-1.5 text-xs text-slate-400">Hanya materi Dipublikasikan yang tampil ke peserta.</p>
        <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
    </div>
</div>
