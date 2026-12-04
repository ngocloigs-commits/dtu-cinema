<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ClientMiddleware
{

    public function handle(Request $request, Closure $next): Response
    {
        $user   = Auth::guard('khach_hangs')->user() ?: Auth::guard('sanctum')->user();
        if($user && $user instanceof \App\Models\KhachHang && $user->is_active == 1 && $user->is_block == 0) {
            return $next($request);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để thực hiện chức năng này'
            ]);
        }
    }
}
