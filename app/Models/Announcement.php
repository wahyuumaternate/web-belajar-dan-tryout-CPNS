<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\SafeMarkdown;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Berita & pengumuman jadwal CPNS (PRD KONTEN-02). Yang ditandai banner tampil di beranda peserta.
 */
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['title', 'slug', 'summary', 'body', 'is_banner', 'published_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'is_banner' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function bodyHtml(): string
    {
        return SafeMarkdown::toHtml($this->body);
    }
}
