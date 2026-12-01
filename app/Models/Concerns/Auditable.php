<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Menulis baris ke `audit_logs` setiap kali model dibuat, diubah, atau dihapus.
 * Hanya mencatat kolom yang berubah (bukan seluruh atribut) untuk kolom `new_values`/`old_values`.
 */
trait Auditable
{
    /**
     * Kolom yang tidak boleh dicatat ke audit log (data sensitif).
     *
     * @return array<int, string>
     */
    protected function auditExcluded(): array
    {
        return ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];
    }

    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $model->writeAuditLog('created', [], $model->redactForAudit($model->getAttributes()));
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $original = array_intersect_key($model->getOriginal(), $changes);

            $model->writeAuditLog('updated', $model->redactForAudit($original), $model->redactForAudit($changes));
        });

        static::deleted(function ($model) {
            $model->writeAuditLog('deleted', $model->redactForAudit($model->getAttributes()), []);
        });
    }

    private function redactForAudit(array $attributes): array
    {
        return array_diff_key($attributes, array_flip($this->auditExcluded()));
    }

    private function writeAuditLog(string $action, array $oldValues, array $newValues): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
