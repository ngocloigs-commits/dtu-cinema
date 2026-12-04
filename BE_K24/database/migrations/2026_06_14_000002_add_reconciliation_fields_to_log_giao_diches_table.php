<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_giao_diches', function (Blueprint $table) {
            if (!Schema::hasColumn('log_giao_diches', 'id_don_hang')) {
                $table->unsignedBigInteger('id_don_hang')->nullable()->after('code');
            }

            if (!Schema::hasColumn('log_giao_diches', 'match_status')) {
                $table->string('match_status', 40)->default('unmatched')->after('id_don_hang');
            }

            if (!Schema::hasColumn('log_giao_diches', 'expected_amount')) {
                $table->integer('expected_amount')->nullable()->after('match_status');
            }

            if (!Schema::hasColumn('log_giao_diches', 'amount_difference')) {
                $table->integer('amount_difference')->nullable()->after('expected_amount');
            }

            if (!Schema::hasColumn('log_giao_diches', 'match_note')) {
                $table->string('match_note')->nullable()->after('amount_difference');
            }

            if (!Schema::hasColumn('log_giao_diches', 'processed_by')) {
                $table->unsignedBigInteger('processed_by')->nullable()->after('match_note');
            }

            if (!Schema::hasColumn('log_giao_diches', 'processed_at')) {
                $table->dateTime('processed_at')->nullable()->after('processed_by');
            }

            if (!Schema::hasColumn('log_giao_diches', 'raw_payload')) {
                $table->json('raw_payload')->nullable()->after('processed_at');
            }
        });

        Schema::table('log_giao_diches', function (Blueprint $table) {
            if (!Schema::hasIndex('log_giao_diches', 'log_giao_diches_match_status_index')) {
                $table->index('match_status', 'log_giao_diches_match_status_index');
            }

            if (!Schema::hasIndex('log_giao_diches', 'log_giao_diches_code_index')) {
                $table->index('code', 'log_giao_diches_code_index');
            }

            if (!Schema::hasIndex('log_giao_diches', 'log_giao_diches_order_index')) {
                $table->index('id_don_hang', 'log_giao_diches_order_index');
            }
        });

        DB::table('log_giao_diches')
            ->whereNull('match_status')
            ->update(['match_status' => 'unmatched']);
    }

    public function down(): void
    {
        Schema::table('log_giao_diches', function (Blueprint $table) {
            if (Schema::hasIndex('log_giao_diches', 'log_giao_diches_match_status_index')) {
                $table->dropIndex('log_giao_diches_match_status_index');
            }

            if (Schema::hasIndex('log_giao_diches', 'log_giao_diches_code_index')) {
                $table->dropIndex('log_giao_diches_code_index');
            }

            if (Schema::hasIndex('log_giao_diches', 'log_giao_diches_order_index')) {
                $table->dropIndex('log_giao_diches_order_index');
            }
        });

        Schema::table('log_giao_diches', function (Blueprint $table) {
            foreach ([
                'raw_payload',
                'processed_at',
                'processed_by',
                'match_note',
                'amount_difference',
                'expected_amount',
                'match_status',
                'id_don_hang',
            ] as $column) {
                if (Schema::hasColumn('log_giao_diches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
