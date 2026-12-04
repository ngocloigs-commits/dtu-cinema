<?php

namespace App\Http\Controllers;

use App\Models\Slide;
use Illuminate\Http\Request;

class SlideController extends Controller
{
    private const PERMISSION_ID = 15;

    public function getData()
    {
        $permission = $this->authorizeSlide();
        if ($permission !== true) {
            return $permission;
        }

        $data = Slide::orderByDesc('id')->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu slide thành công',
            'data' => $data,
        ]);
    }

    public function addData(Request $request)
    {
        $permission = $this->authorizeSlide();
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'tieu_de' => 'required|string|max:255',
            'hinh_anh' => 'required|string|max:1000',
            'tinh_trang' => 'required|integer|in:0,1',
        ]);

        $slide = Slide::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Thêm slide thành công',
            'data' => $slide,
        ]);
    }

    public function update(Request $request)
    {
        $permission = $this->authorizeSlide();
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:slides,id',
            'tieu_de' => 'required|string|max:255',
            'hinh_anh' => 'required|string|max:1000',
            'tinh_trang' => 'required|integer|in:0,1',
        ]);

        $slide = Slide::findOrFail($data['id']);
        $slide->update([
            'tieu_de' => $data['tieu_de'],
            'hinh_anh' => $data['hinh_anh'],
            'tinh_trang' => $data['tinh_trang'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật slide thành công',
            'data' => $slide->fresh(),
        ]);
    }

    public function destroy(Request $request)
    {
        $permission = $this->authorizeSlide();
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:slides,id',
        ]);

        Slide::where('id', $data['id'])->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa slide thành công',
        ]);
    }

    public function changeStatus(Request $request)
    {
        $permission = $this->authorizeSlide();
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:slides,id',
        ]);

        $slide = Slide::findOrFail($data['id']);
        $slide->tinh_trang = (int) !$slide->tinh_trang;
        $slide->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái slide thành công',
            'data' => $slide,
        ]);
    }

    private function authorizeSlide()
    {
        $permission = $this->checkPermission(self::PERMISSION_ID);
        if ($permission !== true) {
            return $permission;
        }

        return true;
    }
}
