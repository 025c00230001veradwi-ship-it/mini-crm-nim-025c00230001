<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /** Kolom yang nilainya tidak boleh tersimpan di log (hanya ditandai berubah). */
    public const REDACTED = ['password', 'remember_token'];

    /** Kolom berisik yang tidak bernilai audit. */
    public const IGNORED = ['updated_at', 'created_at', 'last_login_at', 'remember_token', 'lead_score', 'score_version', 'scored_at'];

    public function created(Model $model): void
    {
        $this->write('created', $model, $this->scrub($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = [];
        foreach ($model->getChanges() as $key => $new) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            $changes[$key] = in_array($key, self::REDACTED, true)
                ? ['old' => '[disembunyikan]', 'new' => '[disembunyikan]']
                : ['old' => $this->value($model, $key, $model->getOriginal($key)), 'new' => $this->value($model, $key, $new)];
        }

        if ($changes !== []) {
            $this->write('updated', $model, $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write('deleted', $model, $this->scrub($model->getAttributes()));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function write(string $action, Model $model, array $changes): void
    {
        $user = auth()->user();

        AuditLog::create([
            'user_id' => $user?->getAuthIdentifier(),
            'action' => $action,
            'model_type' => class_basename($model),
            'model_id' => $model->getKey(),
            'description' => $this->describe($action, $model, $changes),
            'changes' => $changes,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private function value(Model $model, string $key, mixed $value): mixed
    {
        return method_exists($model, 'auditValue') ? $model->auditValue($key, $value) : $value;
    }

    /** @param array<string, mixed> $changes */
    private function describe(string $action, Model $model, array $changes): string
    {
        $verb = ['created' => 'Membuat', 'updated' => 'Mengubah', 'deleted' => 'Menghapus'][$action] ?? $action;
        $label = method_exists($model, 'auditLabel') ? $model->auditLabel() : '#'.$model->getKey();
        $text = "{$verb} ".class_basename($model)." {$label}";

        if ($action === 'updated') {
            $parts = [];
            foreach ($changes as $field => $change) {
                $parts[] = $field.': '.(is_scalar($change['old'] ?? null) ? $change['old'] : '—').' → '.(is_scalar($change['new'] ?? null) ? $change['new'] : '—');
            }
            $text .= ' ('.implode(', ', $parts).')';
        }

        return mb_substr($text, 0, 500);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function scrub(array $attributes): array
    {
        foreach (array_merge(self::REDACTED, self::IGNORED) as $key) {
            unset($attributes[$key]);
        }

        return $attributes;
    }
}
