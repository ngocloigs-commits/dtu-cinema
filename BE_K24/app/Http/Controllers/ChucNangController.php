<?php

namespace App\Http\Controllers;

use App\Models\ChucNang;
use App\Services\AdminPermissionService;

class ChucNangController extends BaseController
{
    public function getData()
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        $data = ChucNang::whereIn('id', AdminPermissionService::grantablePermissionIds())
            ->orderBy('id')
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu chức năng thành công',
            'data'    => $data,
        ]);
    }
}
