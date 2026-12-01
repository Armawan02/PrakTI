<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kpi', function (Blueprint $table) {
            $table->string('status_admin', 20)->default('menunggu');
            $table->text('komentar_admin')->nullable();
            $table->dateTime('admin_diperiksa_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kpi', function (Blueprint $table) {
            $table->dropColumn(['status_admin', 'komentar_admin', 'admin_diperiksa_at']);
        });
    }
};
