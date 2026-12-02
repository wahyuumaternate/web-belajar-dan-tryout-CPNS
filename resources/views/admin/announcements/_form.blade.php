@php $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500'; @endphp

<div class="space-y-5">
    <div>
        <label for="title" class="block text-sm font-semibold text-slate-700 mb-1.5">Judul <span class="text-danger-600">*</span></label>
        <input id="title" name="title" value="{{ old('title', $announcement->title) }}" required maxlength="200" class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
    </div>
    <div>
        <label for="summary" class="block text-sm font-semibold text-slate-700 mb-1.5">Ringkasan</label>
        <input id="summary" name="summary" value="{{ old('summary', $announcement->summary) }}" maxlength="500" class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('summary')" class="mt-1.5" />
    </div>
    <div>
        <label for="body" class="block text-sm font-semibold text-slate-700 mb-1.5">Isi <span class="text-danger-600">*</span></label>
        <textarea id="body" name="body" rows="12" required class="{{ $fieldClass }} font-mono">{{ old('body', $announcement->body) }}</textarea>
        <p class="mt-1 text-xs text-slate-400">Mendukung Markdown (**tebal**, daftar, tautan).</p>
        <x-input-error :messages="$errors->get('body')" class="mt-1.5" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="published_at" class="block text-sm font-semibold text-slate-700 mb-1.5">Terbit pada</label>
            <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $announcement->published_at?->format('Y-m-d\TH:i')) }}" class="{{ $fieldClass }}">
            <p class="mt-1 text-xs text-slate-400">Kosongkan untuk menyimpan sebagai draf.</p>
            <x-input-error :messages="$errors->get('published_at')" class="mt-1.5" />
        </div>
        <label class="flex items-center gap-2 self-center text-sm text-slate-700">
            <input type="hidden" name="is_banner" value="0">
            <input type="checkbox" name="is_banner" value="1" @checked(old('is_banner', $announcement->is_banner)) class="rounded border-slate-300 text-navy-700">
            Tampilkan sebagai banner di beranda peserta
        </label>
    </div>
</div>
