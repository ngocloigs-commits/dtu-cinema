<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Services\GoogleAuthSecurity;
use App\Services\GoogleIdTokenVerifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class GoogleCustomerAuthController extends BaseController
{
    public function challenge(): JsonResponse
    {
        if (!config('google_auth.client_id')) {
            return response()->json(['status' => false, 'message' => 'Đăng nhập Google chưa được cấu hình.'], 503);
        }

        $nonce = Str::random(64);
        $minutes = (int) config('google_auth.flow_minutes', 10);
        Cache::put($this->nonceKey($nonce), true, now()->addMinutes($minutes));

        return response()->json(['status' => true, 'nonce' => $nonce, 'expires_in' => $minutes * 60])
            ->withCookie(GoogleAuthSecurity::cookie(GoogleAuthSecurity::CHALLENGE_COOKIE, $nonce, $minutes));
    }

    public function authenticate(Request $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $request->validate(['credential' => ['required', 'string', 'max:12000']]);
        if (!config('google_auth.client_id')) {
            return response()->json(['status' => false, 'message' => 'Đăng nhập Google chưa được cấu hình.'], 503);
        }
        try {
            $claims = $verifier->verify($request->string('credential')->toString());
        } catch (\Throwable) {
            return $this->invalidCredential();
        }

        $nonce = (string) $request->cookie(GoogleAuthSecurity::CHALLENGE_COOKIE, '');
        if ($nonce === '' || !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])
            || !is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 255
            || !filter_var($claims['email'] ?? null, FILTER_VALIDATE_EMAIL)
            || ($claims['email_verified'] ?? false) !== true) {
            return $this->invalidCredential();
        }
        $accepted = Cache::lock($this->nonceKey($nonce).':lock', 5)->get(function () use ($nonce) {
            return Cache::pull($this->nonceKey($nonce), false);
        });
        if (!$accepted) {
            return $this->invalidCredential();
        }

        $customer = KhachHang::where('google_id', $claims['sub'])->first();
        if ($customer) {
            return $this->canSignIn($customer) ? $this->signedIn($request, $customer) : $this->blocked();
        }

        $email = Str::lower($claims['email']);
        $existing = KhachHang::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing && !$this->canSignIn($existing)) {
            return $this->blocked();
        }
        if ($existing && $existing->google_id) {
            return response()->json(['status' => false, 'message' => 'Tài khoản đã liên kết với một tài khoản Google khác.'], 409);
        }

        $mode = $existing ? 'link' : 'register';
        $flowToken = Str::random(64);
        $name = is_string($claims['name'] ?? null) ? mb_substr(trim($claims['name']), 0, 255) : '';
        Cache::put($this->flowKey($flowToken), [
            'mode' => $mode, 'google_id' => $claims['sub'], 'email' => $email,
            'name' => $name, 'customer_id' => $existing?->id, 'nonce_hash' => hash('sha256', $nonce),
        ], now()->addMinutes((int) config('google_auth.flow_minutes', 10)));

        return response()->json([
            'status' => false, 'next' => $mode, 'code' => $mode === 'link' ? 'link_required' : 'registration_required',
            'flow_token' => $flowToken, 'profile' => ['ho_va_ten' => $existing?->ho_va_ten ?? $name, 'email' => $email],
            'message' => $mode === 'link' ? 'Nhập mật khẩu hiện tại để liên kết tài khoản Google.' : 'Vui lòng bổ sung thông tin để hoàn tất đăng ký.',
        ], $mode === 'link' ? 409 : 202);
    }

    public function register(Request $request): JsonResponse
    {
        $pending = $this->pending($request, 'register');
        if (!$pending) {
            return $this->expiredFlow();
        }

        $input = $request->validate([
            'ho_va_ten' => ['required', 'string', 'max:255', 'regex:/^[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u'],
            'so_dien_thoai' => ['required', 'string', 'digits:10', 'unique:khach_hangs,so_dien_thoai'],
            'cccd' => ['required', 'string', 'digits:12', 'unique:khach_hangs,cccd'],
            'ngay_sinh' => ['required', 'date', 'before_or_equal:'.now('Asia/Ho_Chi_Minh')->subYears(16)->toDateString()],
            'dong_y_dieu_khoan' => ['accepted'],
        ], [
            'ho_va_ten.regex' => 'Họ và tên chỉ được chứa chữ cái và khoảng trắng.',
            'so_dien_thoai.unique' => 'Số điện thoại đã được sử dụng.',
            'so_dien_thoai.digits' => 'Số điện thoại phải có 10 chữ số.',
            'cccd.unique' => 'CCCD đã được sử dụng.', 'cccd.digits' => 'CCCD phải có 12 chữ số.',
            'ngay_sinh.before_or_equal' => 'Bạn phải đủ 16 tuổi.',
            'dong_y_dieu_khoan.accepted' => 'Vui lòng đồng ý Điều khoản và Chính sách.',
        ]);

        return $this->completeFlow($request, 'register', function (array $pending) use ($request, $input) {
            if (KhachHang::whereRaw('LOWER(email) = ?', [$pending['email']])->exists()
                || KhachHang::where('google_id', $pending['google_id'])->exists()) {
                return response()->json(['status' => false, 'message' => 'Tài khoản đã tồn tại. Vui lòng bắt đầu lại đăng nhập Google.'], 409);
            }
            $customer = KhachHang::create([
                'ho_va_ten' => $input['ho_va_ten'], 'email' => $pending['email'], 'google_id' => $pending['google_id'],
                'so_dien_thoai' => $input['so_dien_thoai'], 'cccd' => $input['cccd'], 'ngay_sinh' => $input['ngay_sinh'],
                // A fresh unknown credential satisfies the legacy non-null password schema.
                'password' => Str::random(64), 'is_active' => 1, 'is_block' => 0,
            ]);

            return $this->signedIn($request, $customer);
        });
    }

    public function link(Request $request): JsonResponse
    {
        if (!$this->pending($request, 'link')) {
            return $this->expiredFlow();
        }
        $request->validate(['password' => ['required', 'string', 'max:1024']]);

        return $this->completeFlow($request, 'link', function (array $pending) use ($request) {
            $customer = KhachHang::whereKey($pending['customer_id'])->lockForUpdate()->first();
            if (!$customer || Str::lower($customer->email) !== $pending['email']) {
                return $this->expiredFlow();
            }
            if (!$this->canSignIn($customer)) {
                return $this->blocked();
            }
            if (!$this->passwordMatches($customer, $request->input('password'))) {
                throw ValidationException::withMessages(['password' => 'Mật khẩu hiện tại không đúng.']);
            }
            if (($customer->google_id && $customer->google_id !== $pending['google_id'])
                || KhachHang::where('google_id', $pending['google_id'])->whereKeyNot($customer->id)->exists()) {
                return response()->json(['status' => false, 'message' => 'Tài khoản Google đã được liên kết.'], 409);
            }
            $customer->google_id = $pending['google_id'];
            $customer->save();

            return $this->signedIn($request, $customer);
        });
    }

    private function completeFlow(Request $request, string $mode, callable $callback): JsonResponse
    {
        $key = $this->flowKey((string) $request->input('flow_token'));
        try {
            $response = Cache::lock($key.':lock', 10)->get(function () use ($request, $mode, $callback, $key) {
                $pending = $this->pending($request, $mode);
                if (!$pending) {
                    return $this->expiredFlow();
                }
                $response = DB::transaction(fn () => $callback($pending));
                if ($response->isSuccessful()) {
                    Cache::forget($key);
                }

                return $response;
            });

            return $response instanceof JsonResponse ? $response : $this->expiredFlow();
        } catch (QueryException) {
            return response()->json(['status' => false, 'message' => 'Thông tin đã được sử dụng. Vui lòng bắt đầu lại đăng nhập Google.'], 409);
        }
    }

    private function pending(Request $request, string $mode): ?array
    {
        $token = $request->input('flow_token');
        $nonce = $request->cookie(GoogleAuthSecurity::CHALLENGE_COOKIE);
        if (!is_string($token) || strlen($token) !== 64 || !is_string($nonce) || strlen($nonce) !== 64) {
            return null;
        }
        $pending = Cache::get($this->flowKey($token));
        if (!is_array($pending) || $pending['mode'] !== $mode
            || !hash_equals($pending['nonce_hash'], hash('sha256', $nonce))) {
            return null;
        }

        return $pending;
    }

    private function signedIn(Request $request, KhachHang $customer): JsonResponse
    {
        $old = $request->cookie(GoogleAuthSecurity::SESSION_COOKIE);
        if (is_string($old) && $old !== '') {
            $token = PersonalAccessToken::findToken($old);
            if ($token && $token->name === 'google_client' && $token->tokenable instanceof KhachHang) {
                $token->delete();
            }
        }
        $minutes = (int) config('google_auth.session_minutes', 10080);
        $token = $customer->createToken('google_client', ['*'], now()->addMinutes($minutes))->plainTextToken;

        return response()->json(['status' => true, 'session' => 'cookie', 'message' => 'Đăng nhập Google thành công.',
            'user' => ['id' => $customer->id, 'ho_va_ten' => $customer->ho_va_ten, 'email' => $customer->email]])
            ->withCookie(GoogleAuthSecurity::cookie(GoogleAuthSecurity::SESSION_COOKIE, $token, $minutes))
            ->withCookie(GoogleAuthSecurity::expiredCookie(GoogleAuthSecurity::CHALLENGE_COOKIE));
    }

    private function canSignIn(KhachHang $customer): bool
    {
        return (int) $customer->is_active === 1 && (int) $customer->is_block === 0;
    }

    private function invalidCredential(): JsonResponse
    {
        return response()->json(['status' => false, 'message' => 'Phiên xác thực Google không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.'], 401);
    }

    private function expiredFlow(): JsonResponse
    {
        return response()->json(['status' => false, 'message' => 'Phiên đăng nhập Google đã hết hạn. Vui lòng thử lại.'], 410);
    }

    private function blocked(): JsonResponse
    {
        return response()->json(['status' => false, 'message' => 'Tài khoản chưa được kích hoạt hoặc đã bị khóa.'], 403);
    }

    private function nonceKey(string $nonce): string
    {
        return 'google-auth:nonce:'.hash('sha256', $nonce);
    }

    private function flowKey(string $token): string
    {
        return 'google-auth:flow:'.hash('sha256', $token);
    }
}
