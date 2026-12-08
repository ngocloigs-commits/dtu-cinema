<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            if (!Schema::hasColumn('don_hangs', 'payment_mode')) {
                $table->string('payment_mode', 12)->nullable();
            }
        });

        Schema::table('log_giao_diches', function (Blueprint $table) {
            if (!Schema::hasColumn('log_giao_diches', 'payment_mode')) {
                $table->string('payment_mode', 12)->nullable();
            }
            if (!Schema::hasColumn('log_giao_diches', 'sepay_transaction_id')) {
                $table->string('sepay_transaction_id', 36)->nullable();
            }
        });

        Schema::table('log_giao_diches', function (Blueprint $table) {
            if (!Schema::hasIndex('log_giao_diches', 'log_giao_diches_sepay_tx_unique')) {
                $table->unique(['payment_mode', 'sepay_transaction_id'], 'log_giao_diches_sepay_tx_unique');
            }
            if (!Schema::hasIndex('log_giao_diches', 'log_giao_diches_ref_no_index')) {
                $table->index('refNo', 'log_giao_diches_ref_no_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('log_giao_diches', function (Blueprint $table) {
            $table->dropUnique('log_giao_diches_sepay_tx_unique');
            $table->dropIndex('log_giao_diches_ref_no_index');
            $table->dropColumn(['payment_mode', 'sepay_transaction_id']);
        });

        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn('payment_mode');
        });
    }
};
