<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\User;
use App\Support\Skd;
use Database\Seeders\PaketBelajarMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaketBelajarMaterialSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_old_materials_with_chapter_pdfs(): void
    {
        Storage::fake('local');
        $oldPath = Storage::disk('local')->put('learning-materials/lama.pdf', '%PDF-lama');
        $old = LearningMaterial::factory()->create(['type' => 'dokumen', 'file_path' => 'learning-materials/lama.pdf']);
        $peserta = User::factory()->peserta()->create();
        $peserta->completedMaterials()->attach($old->id, ['completed_at' => now()]);

        $source = sys_get_temp_dir().'/paket-'.uniqid();
        File::ensureDirectoryExists("{$source}/TIU");
        File::ensureDirectoryExists("{$source}/TKP");
        File::put("{$source}/TIU/Bab_5_Deret_Angka_TIU_SKD_2026_unlocked.pdf", '%PDF-deret');
        File::put("{$source}/TKP/TKP_Bab5_TIK_SKD_CPNS_2026_unlocked.pdf", '%PDF-tik');

        $count = (new PaketBelajarMaterialSeeder)->importFrom($source);

        $this->assertTrue($oldPath);
        $this->assertSame(2, $count);
        $this->assertModelMissing($old);
        Storage::disk('local')->assertMissing('learning-materials/lama.pdf');

        $deret = LearningMaterial::where('subcategory', 'numerik')->firstOrFail();
        $this->assertSame(Skd::TIU, $deret->category);
        $this->assertSame('TIU Bab 5 · Deret Angka', $deret->title);
        $this->assertSame('dokumen', $deret->type);
        $this->assertTrue($deret->isPublished());
        Storage::disk('local')->assertExists($deret->file_path);

        $this->assertSame('tik', LearningMaterial::where('category', Skd::TKP)->value('subcategory'));

        $this->actingAs($peserta)->get(route('materi.index', ['subtes' => Skd::TIU]))->assertOk()->assertSee('TIU Bab 5 · Deret Angka');
        $this->actingAs($peserta)->get(route('materi.berkas', $deret))->assertOk()->assertHeader('content-type', 'application/pdf');

        File::deleteDirectory($source);
    }
}
