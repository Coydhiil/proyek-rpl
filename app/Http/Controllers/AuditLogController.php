<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $logs = AuditLog::with(['user:id,name,role', 'asset:id,code,item_name'])
            ->when($request->action, fn ($q, $action) => $q->where('action', $action))
            ->when($request->search, function ($q, $search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereHas('asset', fn ($aq) => $aq->where('item_name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%"));
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Audit/Index', [
            'logs'    => $logs,
            'filters' => $request->only(['action', 'search']),
        ]);
    }

    public function show(AuditLog $auditLog): Response
    {
        $auditLog->load(['user:id,name,employee_number,role', 'asset']);

        return Inertia::render('Audit/Show', [
            'auditLog' => $auditLog,
        ]);
    }
}
