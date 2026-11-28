<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display a paginated, filterable, read-only list of admin audit logs.
     */
    public function index(Request $request): View
    {
        Gate::authorize('access-admin-only');
        $query = AdminAuditLog::query()->with('admin:id,name,email');

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        if ($modelType = $request->query('model_type')) {
            $query->where('model_type', $modelType);
        }

        if ($adminId = $request->query('admin_user_id')) {
            $query->where('admin_user_id', (int) $adminId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('model_id', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('created_at')->latest('id')->paginate(10)->withQueryString();

        $actions = AdminAuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $modelTypes = AdminAuditLog::query()->select('model_type')->distinct()->orderBy('model_type')->pluck('model_type');
        $admins = User::query()->where('role', 'admin')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'modelTypes' => $modelTypes,
            'admins' => $admins,
            'currentAction' => $request->query('action'),
            'currentModelType' => $request->query('model_type'),
            'currentAdminId' => $request->query('admin_user_id'),
            'search' => $request->query('search'),
        ]);
    }
}
