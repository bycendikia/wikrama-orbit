<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nis')) {
                $table->string('nis', 30)->nullable()->after('username');
            }
            if (!Schema::hasColumn('users', 'rombel')) {
                $table->string('rombel', 60)->nullable()->after('nis');
            }
            if (!Schema::hasColumn('users', 'rayon')) {
                $table->string('rayon', 60)->nullable()->after('rombel');
            }
        });

        Schema::table('kegiatan_osis', function (Blueprint $table) {
            if (!Schema::hasColumn('kegiatan_osis', 'jenis_pengajuan')) {
                $table->string('jenis_pengajuan', 30)->default('proker')->after('kategori');
            }
            if (!Schema::hasColumn('kegiatan_osis', 'masukan_pembina')) {
                $table->text('masukan_pembina')->nullable()->after('catatan_evaluasi');
            }
            if (!Schema::hasColumn('kegiatan_osis', 'masukan_penasihat')) {
                $table->text('masukan_penasihat')->nullable()->after('masukan_pembina');
            }
            if (!Schema::hasColumn('kegiatan_osis', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('nama_ketua_pelaksana');
            }
        });

        if (!Schema::hasTable('seksi_bidangs')) {
            Schema::create('seksi_bidangs', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('nomor')->unique();
                $table->string('nama');
                $table->text('deskripsi');
                $table->text('tugas_pokok')->nullable();
                $table->text('program_unggulan')->nullable();
                $table->string('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seksi_bidangs');
    }
};
