<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Support\Skd;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'category' => Skd::TWK,
            'subcategory' => 'nasionalisme',
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'type' => 'artikel',
            'description' => null,
            'body' => fake()->paragraphs(2, true),
            'status' => 'dipublikasikan',
            'sort_order' => 0,
        ];
    }

    public function video(string $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'): static
    {
        return $this->state(['type' => 'video', 'video_url' => $url, 'body' => null]);
    }

    public function document(string $path = 'learning-materials/modul.pdf', string $name = 'modul.pdf'): static
    {
        return $this->state(['type' => 'dokumen', 'file_path' => $path, 'file_name' => $name, 'body' => null]);
    }

    public function presentation(string $path = 'learning-materials/slide.pptx', string $name = 'slide.pptx'): static
    {
        return $this->state(['type' => 'presentasi', 'file_path' => $path, 'file_name' => $name, 'body' => null]);
    }

    public function image(string $path = 'learning-materials/diagram.png', string $name = 'diagram.png'): static
    {
        return $this->state(['type' => 'gambar', 'file_path' => $path, 'file_name' => $name, 'body' => null]);
    }

    public function uploadedVideo(string $path = 'learning-materials/kuliah.mp4', string $name = 'kuliah.mp4'): static
    {
        return $this->state(['type' => 'video', 'file_path' => $path, 'file_name' => $name, 'video_url' => null, 'body' => null]);
    }

    public function link(string $url = 'https://developer.mozilla.org/id/docs/Web/HTML'): static
    {
        return $this->state(['type' => 'tautan', 'link_url' => $url, 'body' => null]);
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'diarsipkan']);
    }
}
