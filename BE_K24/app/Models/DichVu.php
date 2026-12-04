<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DichVu extends Model
{
    protected $table = 'dich_vus';
    protected $fillable = [
        'ten_dich_vu',
        'loai_dich_vu',
        'hinh_anh',
        'gia',
        'so_luong_ton',
        'nguong_canh_bao_ton',
        'can_quan_ly_ton_kho',
        'mo_ta',
        'tinh_trang',
    ];

    protected $casts = [
        'can_quan_ly_ton_kho' => 'boolean',
    ];
}
