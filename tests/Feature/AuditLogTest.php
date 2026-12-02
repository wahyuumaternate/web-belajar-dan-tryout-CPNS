<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_audited_model_writes_a_created_log(): void
    {
        $agency = Agency::factory()->create(['name' => 'Kementerian A']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => Agency::class,
            'auditable_id' => $agency->id,
        ]);
    }

    public function test_updating_an_audited_model_writes_an_updated_log_with_only_changed_fields(): void
    {
        $agency = Agency::factory()->create(['name' => 'Kementerian A']);
        AuditLog::query()->delete();

        $agency->update(['name' => 'Kementerian B']);

        $log = AuditLog::where('auditable_type', Agency::class)
            ->where('auditable_id', $agency->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame(['name' => 'Kementerian A'], $log->old_values);
        $this->assertSame(['name' => 'Kementerian B'], $log->new_values);
    }

    public function test_deleting_an_audited_model_writes_a_deleted_log(): void
    {
        $agency = Agency::factory()->create(['name' => 'Kementerian A']);
        $agencyId = $agency->id;

        $agency->delete();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deleted',
            'auditable_type' => Agency::class,
            'auditable_id' => $agencyId,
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
