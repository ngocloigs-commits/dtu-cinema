<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'id_nhan_vien',
        'ten_nhan_vien',
        'method',
        'path',
        'action',
        'ip_address',
        'user_agent',
        'payload',
        'response_status',
        'is_success',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_success' => 'boolean',
    ];
}
