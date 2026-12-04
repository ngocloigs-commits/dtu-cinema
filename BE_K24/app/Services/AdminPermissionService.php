<?php

namespace App\Services;

use App\Models\ChucNang;
use App\Models\ChucVu;
use App\Models\NhanVien;
use App\Models\PhanQuyen;

class AdminPermissionService
{
    public const MANAGER_ROLE_ID = 2;
    public const SYSTEM_PERMISSION_ID = 9;

    public const MASTER_ONLY_PERMISSION_IDS = [
        self::SYSTEM_PERMISSION_ID,
    ];

    public const GRANTABLE_PERMISSION_IDS = [
        1,
        2,
        3,
        4,
        5,
        6,
        7,
        8,
        10,
        11,
        12,
        13,
        14,
        15,
    ];

    public const MENU_PERMISSIONS = [
        'dashboard' => 7,
        'don-hang' => 12,
        'sepay-doi-soat' => 12,
        'quet-ve' => 11,
        'phim' => 1,
        'suat-chieu' => 2,
        'phong-chieu' => 8,
        'ghe' => 10,
        've' => 11,
        'dich-vu' => 6,
        'voucher' => 5,
        'nhan-vien' => 3,
        'khach-hang' => 4,
        'phan-quyen' => 9,
        'audit-log' => 9,
        'bai-viet' => 13,
        'binh-luan' => 14,
        'slide' => 15,
        'thong-ke' => 7,
    ];

    public const STAFF_MENU_KEYS = [
        'dashboard',
        'don-hang',
        'sepay-doi-soat',
        'quet-ve',
    ];

    public const MANAGER_RESTRICTED_MENU_KEYS = [
        'phan-quyen',
        'audit-log',
    ];

    public static function grantablePermissionIds(): array
    {
        return self::GRANTABLE_PERMISSION_IDS;
    }

    public static function masterOnlyPermissionIds(): array
    {
        return self::MASTER_ONLY_PERMISSION_IDS;
    }

    public function payloadFor(NhanVien $user): array
    {
        $isMaster = (int) $user->is_master === 1;
        $roleId = (int) $user->id_chuc_vu;
        $isManager = !$isMaster && $roleId === self::MANAGER_ROLE_ID;
        $roleName = ChucVu::whereKey($roleId)->value('ten_chuc_vu') ?? ($isMaster ? 'Admin' : 'Nhân viên');
        $permissionIds = $isMaster
            ? ChucNang::query()->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
            : PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
                ->pluck('id_chuc_nang')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

        if (!$isMaster) {
            $permissionIds = array_values(array_diff($permissionIds, self::MASTER_ONLY_PERMISSION_IDS));
        }

        $permissionNames = ChucNang::whereIn('id', $permissionIds)
            ->pluck('ten_chuc_nang', 'id')
            ->mapWithKeys(fn ($name, $id) => [(int) $id => $name])
            ->toArray();

        $permittedMenu = collect(self::MENU_PERMISSIONS)
            ->filter(fn ($permissionId) => in_array($permissionId, $permissionIds, true));

        if ($isMaster) {
            $allowedMenuKeys = $permittedMenu->keys()->values()->all();
        } elseif ($isManager) {
            $allowedMenuKeys = $permittedMenu
                ->reject(fn ($permissionId, $key) => in_array($key, self::MANAGER_RESTRICTED_MENU_KEYS, true))
                ->keys()
                ->values()
                ->all();
        } else {
            $allowedMenuKeys = self::STAFF_MENU_KEYS;
        }

        return [
            'is_master' => $isMaster,
            'role_id' => $roleId,
            'role_name' => $roleName,
            'is_manager' => $isManager,
            'permission_ids' => $permissionIds,
            'permissions' => collect($permissionIds)->map(fn ($id) => [
                'id' => $id,
                'ten_chuc_nang' => $permissionNames[$id] ?? null,
            ])->values()->all(),
            'menu_keys' => $allowedMenuKeys,
            'menu_permissions' => self::MENU_PERMISSIONS,
        ];
    }
}
