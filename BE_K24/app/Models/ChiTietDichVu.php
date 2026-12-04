<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietDichVu extends Model
{
    protected $table = 'chi_tiet_dich_vus';
    protected $fillable = [
        'id_don_hang',
        'id_dich_vu',
        'so_luong',
        'don_gia',
        'thanh_tien',
        'trang_thai_chuan_bi',
        'nhan_luc',
        'ghi_chu',
    ];

    protected $casts = [
        'nhan_luc' => 'datetime',
    ];

    const CHO_CHUAN_BI = 0;
    const DANG_CHUAN_BI = 1;
    const DA_CHUAN_BI = 2;
    const DA_NHAN = 3;
}
