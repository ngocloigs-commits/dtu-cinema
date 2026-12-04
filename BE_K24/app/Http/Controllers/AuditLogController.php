<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends BaseController
{
    public function getData(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        if (!Schema::hasTable('audit_logs')) {
            return $this->emptyResponse(false);
        }

        $query = AuditLog::query()->orderByDesc('created_at');

        if ($request->filled('begin')) {
            $query->whereDate('created_at', '>=', $request->begin);
        }

        if ($request->filled('end')) {
            $query->whereDate('created_at', '<=', $request->end);
        }

        if ($request->filled('method')) {
            $query->where('method', strtoupper($request->method));
        }

        if ($request->filled('keyword')) {
            $keyword = '%' . $request->keyword . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('path', 'like', $keyword)
                    ->orWhere('ten_nhan_vien', 'like', $keyword)
                    ->orWhere('ip_address', 'like', $keyword);
            });
        }

        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);
        $page = max((int) $request->input('page', 1), 1);
        $summaryQuery = clone $query;
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'status' => true,
            'data' => $paginator->items(),
            'schema_ready' => true,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'summary' => [
                'total' => (clone $summaryQuery)->count(),
                'success' => (clone $summaryQuery)->where('is_success', true)->count(),
                'failed' => (clone $summaryQuery)->where('is_success', false)->count(),
                'write_actions' => (clone $summaryQuery)->whereIn('method', ['POST', 'PUT', 'PATCH', 'DELETE'])->count(),
            ],
        ]);
    }

    private function emptyResponse(bool $schemaReady = true)
    {
        return response()->json([
            'status' => true,
            'data' => [],
            'schema_ready' => $schemaReady,
            'message' => $schemaReady ? null : 'Bang audit_logs chua duoc migrate.',
            'pagination' => [
                'current_page' => 1,
                'per_page' => 50,
                'total' => 0,
                'last_page' => 1,
                'from' => null,
                'to' => null,
            ],
            'summary' => [
                'total' => 0,
                'success' => 0,
                'failed' => 0,
                'write_actions' => 0,
            ],
        ]);
    }
}
