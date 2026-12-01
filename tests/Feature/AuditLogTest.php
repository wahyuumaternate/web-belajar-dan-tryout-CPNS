<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_audited_model_writes_a_created_log(): void
    {
        $section = Section::factory()->create(['title' => 'Website Dasar']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => Section::class,
            'auditable_id' => $section->id,
        ]);
    }

    public function test_updating_an_audited_model_writes_an_updated_log_with_only_changed_fields(): void
    {
        $section = Section::factory()->create(['title' => 'Website Dasar']);
        AuditLog::query()->delete();

        $section->update(['title' => 'Website Lanjut']);

        $log = AuditLog::where('auditable_type', Section::class)
            ->where('auditable_id', $section->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame(['title' => 'Website Dasar'], $log->old_values);
        $this->assertSame(['title' => 'Website Lanjut'], $log->new_values);
    }

    public function test_deleting_an_audited_model_writes_a_deleted_log(): void
    {
        $section = Section::factory()->create(['title' => 'Website Dasar']);
        $sectionId = $section->id;

        $section->delete();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deleted',
            'auditable_type' => Section::class,
            'auditable_id' => $sectionId,
        ]);
    }

    public function test_user_password_is_never_written_to_the_audit_log(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('action', 'created')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->new_values);
    }
}
