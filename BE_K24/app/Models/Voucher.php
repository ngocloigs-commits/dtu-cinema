<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'vouchers';
    protected $fillable = [
        'ma_code',
        'loai_voucher',
        'id_khach_hang',
        'thoi_gian_bat_dau',
        'thoi_gian_ket_thuc',
        'so_giam_gia',
        'so_tien_toi_da',
        'so_tien_giam_gia',
        'so_lan_su_dung',
        'so_lan_da_dung',
        'tinh_trang'
    ];

    const LOAI_SINH_NHAT = 'birthday';
    const LOAI_CHUNG = 'general';
}
