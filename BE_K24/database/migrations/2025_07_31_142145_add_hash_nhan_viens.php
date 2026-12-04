<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('nhan_viens', function (Blueprint $table) {
            if (! Schema::hasColumn('nhan_viens', 'hash_reset')) {
                $table->string('hash_reset')->nullable();
            }

            if (! Schema::hasColumn('nhan_viens', 'hash_active')) {
                $table->string('hash_active')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nhan_viens', function (Blueprint $table) {
            if (Schema::hasColumn('nhan_viens', 'hash_reset')) {
                $table->dropColumn('hash_reset');
            }

            if (Schema::hasColumn('nhan_viens', 'hash_active')) {
                $table->dropColumn('hash_active');
            }
        });
    }
};
