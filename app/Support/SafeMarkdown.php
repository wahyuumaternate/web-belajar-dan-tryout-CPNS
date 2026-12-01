<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Markdown untuk konten yang ditulis admin tetapi dibaca banyak orang: HTML mentah dibuang
 * dan tautan berbahaya (mis. javascript:) dinonaktifkan sebelum dirender.
 */
class SafeMarkdown
{
    public static function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
