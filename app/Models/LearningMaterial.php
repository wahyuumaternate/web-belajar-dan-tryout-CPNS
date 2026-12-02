<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\SafeMarkdown;
use App\Support\Skd;
use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Materi belajar per subkategori SKD (PRD KONTEN-01): PDF, video, tautan, atau artikel.
 */
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use Auditable, HasFactory;

    public const TYPES = [
        'artikel' => 'Teks',
        'dokumen' => 'PDF',
        'presentasi' => 'Presentasi (PPTX)',
        'video' => 'Video',
        'gambar' => 'Gambar',
        'tautan' => 'Tautan',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'dipublikasikan' => 'Dipublikasikan',
        'diarsipkan' => 'Diarsipkan',
    ];

    /**
     * Tipe materi berbasis berkas unggahan beserta format & batas ukurannya (kilobyte).
     * Berkas selalu disimpan di disk privat dan hanya disajikan lewat route terotorisasi.
     * Video juga boleh berupa tautan YouTube/Vimeo sehingga berkasnya opsional.
     *
     * @var array<string, array{extensions: list<string>, mimes: list<string>, max_kb: int, accept: string, hint: string}>
     */
    public const FILE_TYPES = [
        'dokumen' => [
            'extensions' => ['pdf'],
            'mimes' => ['pdf'],
            'max_kb' => 10240,
            'accept' => 'application/pdf,.pdf',
            'hint' => 'PDF, maksimal 10 MB.',
        ],
        'presentasi' => [
            'extensions' => ['pptx'],
            // Sebagian sistem mendeteksi PPTX sebagai arsip ZIP (format Office Open XML).
            'mimes' => ['pptx', 'zip'],
            'max_kb' => 20480,
            'accept' => '.pptx,application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'hint' => 'PowerPoint (.pptx), maksimal 20 MB.',
        ],
        'gambar' => [
            'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            'max_kb' => 5120,
            'accept' => 'image/jpeg,image/png,image/webp,image/gif',
            'hint' => 'JPG, PNG, WebP, atau GIF, maksimal 5 MB.',
        ],
        'video' => [
            'extensions' => ['mp4', 'webm'],
            'mimes' => ['mp4', 'webm'],
            'max_kb' => 102400,
            'accept' => 'video/mp4,video/webm',
            'hint' => 'MP4 atau WebM, maksimal 100 MB.',
        ],
    ];

    protected $fillable = [
        'category', 'subcategory', 'title', 'slug', 'type', 'description', 'body', 'file_path', 'file_name',
        'video_url', 'link_url', 'sort_order', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     * @return Builder<LearningMaterial>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'dipublikasikan');
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     * @return Builder<LearningMaterial>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function completions(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'learning_material_user')->withPivot('completed_at');
    }

    public function isPublished(): bool
    {
        return $this->status === 'dipublikasikan';
    }

    public function categoryLabel(): string
    {
        return Skd::categoryLabel($this->category);
    }

    public function subcategoryLabel(): string
    {
        return Skd::subcategoryLabel($this->category, $this->subcategory);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function usesFile(string $type): bool
    {
        return array_key_exists($type, self::FILE_TYPES);
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    /**
     * Video yang diunggah sebagai berkas (bukan tautan YouTube/Vimeo).
     */
    public function isUploadedVideo(): bool
    {
        return $this->type === 'video' && $this->hasFile();
    }

    /**
     * Ukuran maksimal berkas untuk tipe ini dalam format yang mudah dibaca (mis. "10 MB").
     */
    public static function maxFileSizeLabel(string $type): string
    {
        return ((int) (self::FILE_TYPES[$type]['max_kb'] / 1024)).' MB';
    }

    public function bodyHtml(): string
    {
        return SafeMarkdown::toHtml((string) $this->body);
    }

    /**
     * Alamat sematan (iframe) hanya untuk YouTube dan Vimeo dengan ID yang valid. Selain itu null,
     * sehingga tautan lain tidak pernah dijadikan sumber iframe.
     */
    public function videoEmbedUrl(): ?string
    {
        $url = (string) $this->video_url;

        if (preg_match('~^https://(?:www\.|m\.)?youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)([A-Za-z0-9_-]{11})(?:[&?#/].*)?$~', $url, $match)
            || preg_match('~^https://youtu\.be/([A-Za-z0-9_-]{11})(?:[?#/].*)?$~', $url, $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }

        if (preg_match('~^https://(?:www\.)?vimeo\.com/(\d{6,12})(?:[?#/].*)?$~', $url, $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }
}
