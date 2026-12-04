<?php

namespace App\Http\Controllers;

use App\Models\ChucVu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class ChucVuController extends BaseController
{
    public function getData()
    {
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $user = Auth::guard('sanctum')->user();
        $query = ChucVu::query();

        if ((int) $user->is_master !== 1) {
            $query->where('id', '!=', 1)
                ->where('slug_chuc_vu', '!=', 'admin');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu chức vụ thành công',
            'data'    => $query->get(),
        ]);
    }

    public function addData(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        ChucVu::create($this->validatedRole($request));

        return response()->json([
            'status' => true,
            'message' => 'Thêm chức vụ thành công',
        ]);
    }

    public function update(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        $request->validate(['id' => ['required', 'integer', 'exists:chuc_vus,id']]);
        ChucVu::where('id', $request->id)->update($this->validatedRole($request, (int) $request->id));

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật chức vụ thành công',
        ]);
    }

    private function validatedRole(Request $request, ?int $id = null): array
    {
        foreach (['ten_chuc_vu', 'slug_chuc_vu'] as $field) {
            if (is_string($request->input($field))) $request->merge([$field => trim($request->input($field))]);
        }
        return $request->validate([
            'ten_chuc_vu' => ['required', 'string', 'max:255', Rule::unique('chuc_vus', 'ten_chuc_vu')->ignore($id)],
            'slug_chuc_vu' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('chuc_vus', 'slug_chuc_vu')->ignore($id)],
            'tinh_trang' => ['required', 'integer', Rule::in([0, 1])],
        ], [
            'ten_chuc_vu.required' => 'Vui lòng nhập tên chức vụ.',
            'ten_chuc_vu.unique' => 'Tên chức vụ đã tồn tại.',
            'slug_chuc_vu.required' => 'Vui lòng nhập slug chức vụ.',
            'slug_chuc_vu.unique' => 'Slug chức vụ đã tồn tại.',
            'slug_chuc_vu.regex' => 'Slug chỉ gồm chữ thường, số và dấu gạch nối.',
        ]);
    }

    public function destroy(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        $chucVu = ChucVu::find($request->id);
        if (!$chucVu) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy chức vụ!',
            ], 404);
        }

        if ((int) $chucVu->id === 1 || $chucVu->slug_chuc_vu === 'admin') {
            return response()->json([
                'status' => false,
                'message' => 'Không thể xóa chức vụ Admin!',
            ], 422);
        }

        $chucVu->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa chức vụ thành công',
        ]);
    }

    public function changeStatus(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        $chucVu = ChucVu::find($request->id);
        if (!$chucVu) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy chức vụ!',
            ], 404);
        }

        $chucVu->tinh_trang = !$chucVu->tinh_trang;
        $chucVu->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái chức vụ thành công',
        ]);
    }

    public function search(Request $request)
    {
        $permission = $this->requireMasterAdmin();
        if ($permission !== true) {
            return $permission;
        }

        $noiDung = '%' . $request->noi_dung . '%';

        $data = ChucVu::where('ten_chuc_vu', 'like', $noiDung)
            ->orWhere('slug_chuc_vu', 'like', $noiDung)
            ->get();

        return response()->json([
            'data' => $data,
        ]);
    }
}
