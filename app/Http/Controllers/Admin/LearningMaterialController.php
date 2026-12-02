<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Support\Skd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola materi belajar per subkategori SKD (PRD KONTEN-01).
 */
class LearningMaterialController extends Controller
{
    /**
     * Daftar materi, dapat disaring per subtes.
     */
    public function index(Request $request): View
    {
        $category = array_key_exists($request->string('category')->toString(), Skd::CATEGORIES) ? $request->string('category')->toString() : null;

        return view('admin.materials.index', [
            'materials' => LearningMaterial::query()
                ->when($category, fn ($query) => $query->where('category', $category))
                ->orderBy('category')
                ->orderBy('subcategory')
                ->ordered()
                ->paginate($this->perPage($request))
                ->withQueryString(),
            'category' => $category,
        ]);
    }

    public function create(Request $request): View
    {
        $category = array_key_exists($request->string('category')->toString(), Skd::CATEGORIES) ? $request->string('category')->toString() : Skd::TWK;

        return view('admin.materials.create', [
            'material' => new LearningMaterial(['category' => $category, 'type' => 'artikel', 'status' => 'draft', 'sort_order' => 1]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data = $this->applyFile($request, $data, null);

        LearningMaterial::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.materi-belajar.index', ['category' => $data['category']])->with('status', 'Materi berhasil disimpan.');
    }

    public function edit(LearningMaterial $material): View
    {
        return view('admin.materials.edit', ['material' => $material]);
    }

    public function update(Request $request, LearningMaterial $material): RedirectResponse
    {
        $data = $this->validated($request, $material);
        $data = $this->applyFile($request, $data, $material);

        // Slug tetap agar tautan materi yang sudah dibagikan tidak rusak.
        $material->update($data);

        return redirect()->route('admin.materi-belajar.index', ['category' => $material->category])->with('status', 'Materi berhasil diperbarui.');
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $this->deleteFile($material);
        $material->delete();

        return back()->with('status', 'Materi berhasil dihapus.');
    }

    /**
     * Simpan atau ganti berkas sesuai tipe materi. Berkas lama dibuang bila diganti, bila tipe berubah
     * ke tipe tanpa berkas, atau bila video beralih ke tautan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyFile(Request $request, array $data, ?LearningMaterial $material): array
    {
        $keepsFile = LearningMaterial::usesFile($data['type'])
            && ! ($data['type'] === 'video' && $data['video_source'] === 'url');

        unset($data['file'], $data['video_source']);

        if (! $keepsFile) {
            if ($material) {
                $this->deleteFile($material);
            }

            return $data + ['file_path' => null, 'file_name' => null];
        }

        if ($request->hasFile('file')) {
            if ($material) {
                $this->deleteFile($material);
            }

            $upload = $request->file('file');
            $data['file_path'] = $upload->store('learning-materials', 'local');
            $data['file_name'] = Str::limit(basename($upload->getClientOriginalName()), 150, '');
        }

        return $data;
    }

    private function deleteFile(LearningMaterial $material): void
    {
        if ($material->file_path && Storage::disk('local')->exists($material->file_path)) {
            Storage::disk('local')->delete($material->file_path);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 80, '') ?: 'materi';
        $slug = $base;
        $suffix = 2;

        while (LearningMaterial::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Hanya kolom yang relevan dengan tipe materi yang disimpan; kolom lain dikosongkan.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LearningMaterial $material = null): array
    {
        $type = $request->string('type')->toString();
        $videoSource = $request->string('video_source')->toString();
        $fileRules = LearningMaterial::FILE_TYPES[$type] ?? null;

        // Berkas wajib bila tipe memakai berkas dan materi belum punya berkas untuk tipe yang sama.
        $wantsFile = $fileRules !== null && ($type !== 'video' || $videoSource === 'file');
        $hasExistingFile = $material?->hasFile() && $material->type === $type;
        $needsFile = $wantsFile && ! $hasExistingFile;

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Skd::CATEGORIES))],
            'subcategory' => ['required', Rule::in(Skd::subcategoryKeys($request->string('category')->toString()))],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(array_keys(LearningMaterial::TYPES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => $fileRules ? [
                $needsFile ? 'required' : 'nullable',
                'file',
                'extensions:'.implode(',', $fileRules['extensions']),
                'mimes:'.implode(',', $fileRules['mimes']),
                'max:'.$fileRules['max_kb'],
            ] : ['prohibited'],
            'video_source' => ['nullable', 'required_if:type,video', Rule::in(['url', 'file'])],
            'video_url' => ['nullable', Rule::requiredIf($type === 'video' && $videoSource === 'url'), 'url:https', 'max:255'],
            'link_url' => ['nullable', 'required_if:type,tautan', 'url:https', 'max:255'],
            'body' => ['nullable', 'required_if:type,artikel', 'string', 'max:100000'],
            'status' => ['required', Rule::in(array_keys(LearningMaterial::STATUSES))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'video_url.url' => 'Tautan video harus diawali https://.',
            'video_url.required' => 'Isi tautan video, atau pilih "Unggah berkas video".',
            'link_url.url' => 'Tautan harus diawali https://.',
            'file.required' => 'Pilih berkas untuk materi ini.',
            'file.extensions' => 'Format berkas tidak didukung untuk tipe materi ini.',
            'file.mimes' => 'Format berkas tidak didukung untuk tipe materi ini.',
            'file.max' => 'Ukuran berkas maksimal '.($fileRules ? LearningMaterial::maxFileSizeLabel($type) : '').'.',
            'file.prohibited' => 'Tipe materi ini tidak memakai berkas.',
        ]);

        $data['video_source'] = $type === 'video' ? $data['video_source'] : null;
        $data['video_url'] = $type === 'video' && $videoSource === 'url' ? ($data['video_url'] ?? null) : null;
        $data['link_url'] = $type === 'tautan' ? ($data['link_url'] ?? null) : null;
        $data['body'] = $type === 'artikel' ? ($data['body'] ?? null) : null;

        return $data;
    }
}
