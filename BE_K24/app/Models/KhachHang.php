<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class KhachHang extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $table = 'khach_hangs';
    protected $fillable = [
        'ho_va_ten',
        'email',
        'google_id',
        'so_dien_thoai',
        'password',
        'cccd',
        'ngay_sinh',
        'avatar',
        'hash_reset',
        'hash_reset_expires_at',
        'hash_active',
        'is_active',
        'is_block',
        'diem_tich_luy',
        'tong_chi_tieu',
        'hang_thanh_vien',
        'ngay_nhan_voucher_sinh_nhat',
    ];

    protected $hidden = [
        'password',
        'hash_reset',
        'hash_reset_expires_at',
        'hash_active',
    ];

    protected $casts = [
        'hash_reset_expires_at' => 'datetime',
        'ngay_nhan_voucher_sinh_nhat' => 'date',
    ];

    public function setPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $this->attributes['password'] = password_get_info((string) $value)['algoName'] === 'unknown'
            ? Hash::make($value)
            : $value;
    }
}
