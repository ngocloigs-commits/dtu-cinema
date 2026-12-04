<?php

namespace App\Http\Controllers;

use App\Models\DanhGia;
use App\Models\DonHang;
use App\Models\Ve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DanhGiaController extends BaseController
{
    public function getDataClient($id_phim)
    {
        $id = (int) $id_phim;

        $baseQuery = DB::table('danh_gias')
            ->leftJoin('khach_hangs', 'khach_hangs.id', '=', 'danh_gias.id_khach_hang')
            ->leftJoin('ves', 'ves.id', '=', 'danh_gias.id_ve')
            ->leftJoin('suat_chieus', 'suat_chieus.id', '=', 'ves.id_suat_chieu')
            ->where('danh_gias.tinh_trang', 1)
            ->where(function ($query) use ($id) {
                $query->where('danh_gias.id_phim', $id)
                    ->orWhere('suat_chieus.id_phim', $id);
            });

        $reviews = (clone $baseQuery)
            ->select(
                'danh_gias.*',
                DB::raw("COALESCE(khach_hangs.ho_va_ten, 'Khách hàng') as ho_va_ten"),
                'khach_hangs.avatar'
            )
            ->orderBy('danh_gias.created_at', 'desc')
            ->get();

        $count = $reviews->count();
        $average = $count > 0 ? round($reviews->avg('so_sao'), 1) : 0;
        $distribution = [];

        for ($star = 5; $star >= 1; $star--) {
            $starCount = $reviews->where('so_sao', $star)->count();
            $distribution[] = [
                'so_sao' => $star,
                'count' => $starCount,
                'percent' => $count > 0 ? round(($starCount * 100) / $count) : 0,
            ];
        }

        return response()->json([
            'status' => true,
            'data' => $reviews,
            'summary' => [
                'average' => $average,
                'count' => $count,
                'percent' => round($average * 20),
                'distribution' => $distribution,
            ],
        ]);
    }

    public function storeClient(Request $request)
    {
        if (!$request->has('id_phim') && $request->getContent()) {
            $jsonPayload = json_decode($request->getContent(), true);
            if (is_array($jsonPayload)) {
                $request->merge($jsonPayload);
            }
        }

        $request->validate([
            'id_phim' => 'required|integer|exists:phims,id',
            'so_sao' => 'required|integer|min:1|max:5',
            'noi_dung' => 'required|string|max:1000',
        ], [
            'so_sao.required' => 'Vui lòng chọn số sao đánh giá.',
            'so_sao.integer' => 'Số sao đánh giá phải là số nguyên.',
            'so_sao.min' => 'Vui lòng chọn từ 1 đến 5 sao.',
            'so_sao.max' => 'Vui lòng chọn từ 1 đến 5 sao.',
            'noi_dung.required' => 'Vui lòng nhập nội dung đánh giá.',
            'noi_dung.max' => 'Nội dung đánh giá không được vượt quá 1000 ký tự.',
        ]);

        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để đánh giá phim.',
            ], 401);
        }

        $hasPaidTicket = Ve::join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->where('don_hangs.id_khach_hang', $user->id)
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->where('suat_chieus.id_phim', $request->id_phim)
            ->exists();

        if (!$hasPaidTicket) {
            return response()->json([
                'status' => false,
                'message' => 'Ban can co ve da thanh toan cua phim nay moi duoc danh gia.'
            ], 403);
        }

        $review = DanhGia::where('id_khach_hang', $user->id)
            ->where('id_phim', $request->id_phim)
            ->first();

        $payload = [
            'id_khach_hang' => $user->id,
            'id_phim' => $request->id_phim,
            'id_ve' => $request->id_ve ?? 0,
            'so_sao' => $request->so_sao,
            'noi_dung' => trim($request->noi_dung),
            'tinh_trang' => 1,
        ];

        if ($review) {
            $review->update($payload);
            $message = 'Cập nhật đánh giá thành công.';
        } else {
            DanhGia::create($payload);
            $message = 'Gửi đánh giá thành công.';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
        ]);
    }
}
