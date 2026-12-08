<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogGiaoDich extends Model
{
    protected $table = 'log_giao_diches';

    public const STATUS_MATCHED = 'matched';
    public const STATUS_MANUAL_MATCHED = 'manual_matched';
    public const STATUS_UNMATCHED = 'unmatched';
    public const STATUS_WRONG_AMOUNT = 'wrong_amount';
    public const STATUS_DUPLICATE_PAYMENT = 'duplicate_payment';
    public const STATUS_CANCELLED_ORDER = 'cancelled_order';
    public const STATUS_EXPIRED_ORDER = 'expired_order';
    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'refNo',
        'payment_mode',
        'sepay_transaction_id',
        'creditAmount',
        'description',
        'transactionDate',
        'code',
        'id_don_hang',
        'match_status',
        'expected_amount',
        'amount_difference',
        'match_note',
        'processed_by',
        'processed_at',
        'raw_payload',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function daKhop(): bool
    {
        return in_array($this->match_status, [
            self::STATUS_MATCHED,
            self::STATUS_MANUAL_MATCHED,
        ], true);
    }
}
