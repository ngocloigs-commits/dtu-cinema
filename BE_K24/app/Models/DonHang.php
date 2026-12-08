<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class DonHang extends Model
{
    protected $table = 'don_hangs';

    const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';
    const PAYMENT_HOLD_MINUTES = 30;

    protected $fillable = [
        'id_khach_hang',
        'ma_don_hang',
        'payment_mode',
        'ngay_dat',
        'tien_thuc_nhan',
        'tong_tien',
        'giam_gia',
        'is_thanh_toan',
        'id_voucher',
        'trang_thai',
        'ly_do_huy',
        'huy_luc',
        'du_lieu_ve_huy',
        'diem_tich_luy_da_cong',
        'cong_diem_luc',
    ];

    protected $casts = [
        'du_lieu_ve_huy' => 'array',
        'huy_luc' => 'datetime',
        'cong_diem_luc' => 'datetime',
    ];

    const CHUA_THANH_TOAN = 0;
    const DA_THANH_TOAN = 1;

    const TRANG_THAI_CHO_THANH_TOAN = 0;
    const TRANG_THAI_DA_THANH_TOAN = 1;
    const TRANG_THAI_DA_HUY = 2;

    public static function hasColumn(string $column): bool
    {
        static $columns = [];

        if (!array_key_exists($column, $columns)) {
            $columns[$column] = Schema::hasColumn((new self())->getTable(), $column);
        }

        return $columns[$column];
    }

    public function daHuy(): bool
    {
        return (int) ($this->trang_thai ?? self::TRANG_THAI_CHO_THANH_TOAN) === self::TRANG_THAI_DA_HUY;
    }

    public function daThanhToan(): bool
    {
        return (int) $this->is_thanh_toan === self::DA_THANH_TOAN
            || (int) ($this->trang_thai ?? self::TRANG_THAI_CHO_THANH_TOAN) === self::TRANG_THAI_DA_THANH_TOAN;
    }

    public function thoiDiemBatDauGiuVe(): Carbon
    {
        $ngayDat = $this->ngay_dat ? Carbon::parse($this->ngay_dat, self::APP_TIMEZONE) : null;
        if ($ngayDat && $ngayDat->format('H:i:s') !== '00:00:00') {
            return $ngayDat;
        }

        $holdStartedAt = $this->created_at instanceof Carbon
            ? $this->created_at->copy()->timezone(self::APP_TIMEZONE)
            : Carbon::parse($this->created_at)->timezone(self::APP_TIMEZONE);

        $latestTicketUpdatedAt = Ve::where('id_don_hang', $this->id)->max('updated_at');
        if ($latestTicketUpdatedAt) {
            $ticketUpdatedAt = Carbon::parse($latestTicketUpdatedAt)->timezone(self::APP_TIMEZONE);
            if ($ticketUpdatedAt->timestamp > $holdStartedAt->timestamp) {
                $holdStartedAt = $ticketUpdatedAt;
            }
        }

        return $holdStartedAt;
    }

    public function hanThanhToan(): Carbon
    {
        return $this->thoiDiemBatDauGiuVe()->addMinutes(self::PAYMENT_HOLD_MINUTES);
    }

    public function soGiayConLaiThanhToan(): int
    {
        if ($this->daHuy() || $this->daThanhToan()) {
            return 0;
        }

        return max(0, Carbon::now(self::APP_TIMEZONE)->diffInSeconds($this->hanThanhToan(), false));
    }
}
