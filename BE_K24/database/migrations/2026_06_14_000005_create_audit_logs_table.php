<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_nhan_vien')->nullable();
                $table->string('ten_nhan_vien')->nullable();
                $table->string('method', 12);
                $table->string('path');
                $table->string('action')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->json('payload')->nullable();
                $table->unsignedSmallInteger('response_status')->nullable();
                $table->boolean('is_success')->default(true);
                $table->timestamps();

                $table->index(['id_nhan_vien', 'created_at'], 'audit_logs_user_time_index');
                $table->index(['path', 'created_at'], 'audit_logs_path_time_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
