<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        return $admin;
    }

    public function test_admin_can_create_a_faq(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.faqs.store'), [
            'question' => 'Bagaimana cara mendaftar?',
            'answer' => 'Klik tombol daftar di halaman utama.',
            'category' => 'Pendaftaran',
            'order' => 1,
            'status' => 'dipublikasikan',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('faqs', [
            'question' => 'Bagaimana cara mendaftar?',
            'status' => 'dipublikasikan',
        ]);
    }

    public function test_admin_can_update_a_faq(): void
    {
        $admin = $this->admin();
        $faq = Faq::create([
            'question' => 'Pertanyaan lama',
            'answer' => 'Jawaban lama',
            'status' => 'draft',
            'managed_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.faqs.update', $faq), [
            'question' => 'Pertanyaan baru',
            'answer' => 'Jawaban baru',
            'status' => 'dipublikasikan',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('faqs', [
            'id' => $faq->id,
            'question' => 'Pertanyaan baru',
            'status' => 'dipublikasikan',
        ]);
    }

    public function test_admin_can_delete_a_faq(): void
    {
        $admin = $this->admin();
        $faq = Faq::create([
            'question' => 'Akan dihapus',
            'answer' => 'Jawaban',
            'status' => 'draft',
            'managed_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.faqs.destroy', $faq));

        $response->assertRedirect();
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_non_admin_cannot_manage_faqs(): void
    {
        $this->seed(RoleSeeder::class);
        $peserta = User::factory()->create();
        $peserta->assignRole('peserta');

        $response = $this->actingAs($peserta)->post(route('admin.faqs.store'), [
            'question' => 'Pertanyaan',
            'answer' => 'Jawaban',
            'status' => 'draft',
        ]);

        $response->assertForbidden();
    }

    public function test_store_requires_a_question_and_answer(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.faqs.store'), [
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['question', 'answer']);
    }
}
