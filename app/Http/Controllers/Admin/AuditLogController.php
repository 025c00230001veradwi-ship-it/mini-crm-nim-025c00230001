<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $type = $request->query('type');
        $action = $request->query('action');

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when(is_string($type) && $type !== '', fn ($q) => $q->where('model_type', $type))
            ->when(is_string($action) && in_array($action, ['created', 'updated', 'deleted'], true), fn ($q) => $q->where('action', $action))
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'types' => ['Contact', 'Lead', 'FollowUp', 'User'],
            'type' => is_string($type) ? $type : null,
            'action' => is_string($action) ? $action : null,
        ]);
    }
}
