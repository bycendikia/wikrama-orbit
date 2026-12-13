<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pelanggaran_gds', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('id')->constrained('gds_students')->nullOnDelete();
            $table->string('nis', 30)->nullable()->after('student_id');
            $table->string('rombel', 50)->nullable()->after('kelas');
            $table->string('rayon', 100)->nullable()->after('rombel');
            $table->string('kategori', 150)->nullable()->after('jurusan');
            $table->unsignedInteger('menit_keterlambatan')->default(0)->after('jenis_pelanggaran');
            $table->string('foto_bukti')->nullable()->after('menit_keterlambatan');
            $table->string('petugas_osis', 100)->nullable()->after('dicatat_oleh');
            $table->string('status', 30)->default('Menunggu')->after('jabatan_pencatat');
            $table->text('catatan_kesiswaan')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggaran_gds', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn([
                'student_id',
                'nis',
                'rombel',
                'rayon',
                'kategori',
                'menit_keterlambatan',
                'foto_bukti',
                'petugas_osis',
                'status',
                'catatan_kesiswaan',
            ]);
        });
    }
};
