<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\NhanVien;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditLogMiddleware
{
    private const SKIP_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!in_array($request->method(), self::SKIP_METHODS, true)) {
            $this->writeAuditLog($request, $response);
        }

        return $response;
    }

    private function writeAuditLog(Request $request, Response $response): void
    {
        try {
            $user = Auth::guard('sanctum')->user();

            AuditLog::create([
                'id_nhan_vien' => $user instanceof NhanVien ? $user->id : null,
                'ten_nhan_vien' => $user instanceof NhanVien ? $user->ho_va_ten : null,
                'method' => $request->method(),
                'path' => $request->path(),
                'action' => optional($request->route())->uri(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
                'payload' => $this->sanitizePayload($request->all()),
                'response_status' => $response->getStatusCode(),
                'is_success' => $response->getStatusCode() < 400,
            ]);
        } catch (Throwable) {
            // Audit logging must never block the business action.
        }
    }

    private function sanitizePayload(array $payload): array
    {
        $sensitiveFragments = ['password', 'token', 'secret', 'hash', 'key'];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = collect($sensitiveFragments)
                ->contains(fn ($fragment) => str_contains($normalizedKey, $fragment));

            if ($isSensitive) {
                $payload[$key] = '[FILTERED]';
                continue;
            }

            if (is_array($value)) {
                $payload[$key] = $this->sanitizePayload($value);
                continue;
            }

            if (is_string($value) && strlen($value) > 1000) {
                $payload[$key] = substr($value, 0, 1000) . '...';
            }
        }

        return $payload;
    }
}
