<?php

namespace Tests\Feature\Admin;

use App\Models\CsContact;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsContactControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        return $admin;
    }

    public function test_admin_can_create_a_cs_contact(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.cs-contacts.store'), [
            'label' => 'CS Utama',
            'phone_number' => '081234567890',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cs_contacts', [
            'label' => 'CS Utama',
            'phone_number' => '081234567890',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_a_cs_contact(): void
    {
        $admin = $this->admin();
        $contact = CsContact::create(['label' => 'Lama', 'phone_number' => '081111111111']);

        $response = $this->actingAs($admin)->put(route('admin.cs-contacts.update', $contact), [
            'label' => 'Baru',
            'phone_number' => '082222222222',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cs_contacts', [
            'id' => $contact->id,
            'label' => 'Baru',
            'phone_number' => '082222222222',
        ]);
    }

    public function test_admin_can_delete_a_cs_contact(): void
    {
        $admin = $this->admin();
        $contact = CsContact::create(['label' => 'Hapus', 'phone_number' => '083333333333']);

        $response = $this->actingAs($admin)->delete(route('admin.cs-contacts.destroy', $contact));

        $response->assertRedirect();
        $this->assertDatabaseMissing('cs_contacts', ['id' => $contact->id]);
    }

    public function test_non_admin_cannot_manage_cs_contacts(): void
    {
        $this->seed(RoleSeeder::class);
        $peserta = User::factory()->create();
        $peserta->assignRole('peserta');

        $response = $this->actingAs($peserta)->post(route('admin.cs-contacts.store'), [
            'label' => 'CS',
            'phone_number' => '081234567890',
        ]);

        $response->assertForbidden();
    }

    public function test_store_requires_label_and_phone_number(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.cs-contacts.store'), []);

        $response->assertSessionHasErrors(['label', 'phone_number']);
    }
}
