<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_gds', function (Blueprint $table) {
            if (!Schema::hasColumn('absensi_gds', 'waktu_masuk')) {
                $table->string('waktu_masuk', 10)->nullable()->after('status_kehadiran');
            }
            if (!Schema::hasColumn('absensi_gds', 'menit_terlambat')) {
                $table->integer('menit_terlambat')->default(0)->after('waktu_masuk');
            }
        });
    }

    public function down(): void
    {
        Schema::table('absensi_gds', function (Blueprint $table) {
            if (Schema::hasColumn('absensi_gds', 'menit_terlambat')) {
                $table->dropColumn('menit_terlambat');
            }
            if (Schema::hasColumn('absensi_gds', 'waktu_masuk')) {
                $table->dropColumn('waktu_masuk');
            }
        });
    }
};
