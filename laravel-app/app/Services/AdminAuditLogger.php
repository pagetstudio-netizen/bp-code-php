<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AdminAuditLogger
{
    public function record(
        Request $request,
        string $action,
        ?string $targetType = null,
        $targetId = null,
        string $outcome = 'success',
        array $details = []
    ): void {
        try {
            if (!Schema::hasTable('admin_audit_logs')) {
                Log::warning('Admin audit log table is not installed; administrative action could not be recorded.', [
                    'action' => $action,
                    'admin_id' => auth('admin')->id(),
                ]);

                return;
            }

            $admin = auth('admin')->user();

            AdminAuditLog::create([
                'admin_id' => $admin?->id,
                'admin_email' => $admin?->email,
                'action' => mb_substr($action, 0, 120),
                'target_type' => $targetType ? mb_substr($targetType, 0, 80) : null,
                'target_id' => $targetId === null ? null : (string) $targetId,
                'outcome' => $outcome,
                'details' => $details ?: null,
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Could not persist an administrative audit entry.', [
                'action' => $action,
                'admin_id' => auth('admin')->id(),
                'exception' => get_class($exception),
            ]);
        }
    }
}
