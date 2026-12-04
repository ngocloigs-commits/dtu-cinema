<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('khach_hangs', function (Blueprint $table) {
            if (!Schema::hasColumn('khach_hangs', 'hash_reset_expires_at')) {
                $table->timestamp('hash_reset_expires_at')->nullable()->after('hash_reset');
            }
        });
    }

    public function down(): void
    {
        Schema::table('khach_hangs', function (Blueprint $table) {
            if (Schema::hasColumn('khach_hangs', 'hash_reset_expires_at')) {
                $table->dropColumn('hash_reset_expires_at');
            }
        });
    }
};
