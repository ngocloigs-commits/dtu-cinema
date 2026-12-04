<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

abstract class BaseController
{
    /**
     * Kiểm tra quyền của user
     * @param int $id_chuc_nang ID của chức năng cần kiểm tra
     * @return bool|Response true nếu có quyền, Response nếu không có quyền
     */
    protected function checkPermission($id_chuc_nang)
    {
        $user = \Illuminate\Support\Facades\Auth::guard('sanctum')->user();

        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user && $user->is_master == 1) {
            return true;
        }

        // Kiểm tra quyền thông qua PhanQuyen
        $id_chuc_vu = $user->id_chuc_vu;
        $check = \App\Models\PhanQuyen::where('id_chuc_vu', $id_chuc_vu)
            ->where('id_chuc_nang', $id_chuc_nang)
            ->first();

        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }

        return true;
    }

    protected function requireMasterAdmin()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Ban can dang nhap de thuc hien chuc nang nay!'
            ], 401);
        }

        if ((int) $user->is_master !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Chi master admin moi duoc thuc hien thao tac nguy hiem nay!'
            ], 403);
        }

        return true;
    }

    protected function requireBulkDeleteConfirmation(Request $request)
    {
        if ($request->input('confirm_text') !== 'XOA_TOAN_BO') {
            return response()->json([
                'status' => false,
                'message' => 'Vui long gui confirm_text = XOA_TOAN_BO de xac nhan thao tac xoa toan bo.'
            ], 422);
        }

        return true;
    }

    protected function passwordMatches($user, ?string $plainPassword): bool
    {
        if (!$user || !$plainPassword) {
            return false;
        }

        $currentPassword = (string) $user->password;
        $passwordInfo = password_get_info($currentPassword);

        if (($passwordInfo['algoName'] ?? 'unknown') === 'unknown') {
            if ($currentPassword !== '' && hash_equals($currentPassword, $plainPassword)) {
                $user->password = $plainPassword;
                $user->save();

                return true;
            }

            return false;
        }

        if (Hash::check($plainPassword, $currentPassword)) {
            if (Hash::needsRehash($currentPassword)) {
                $user->password = $plainPassword;
                $user->save();
            }

            return true;
        }

        return false;
    }
}
