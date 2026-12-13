<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gds_rayons', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('pembimbing_siswa', 150);
            $table->string('no_wa_pembimbing', 30);
            $table->timestamps();
        });

        Schema::create('gds_students', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 30)->unique();
            $table->string('nama', 150);
            $table->string('jk', 2)->default('L');
            $table->string('rombel', 50);
            $table->foreignId('rayon_id')->nullable()->constrained('gds_rayons')->nullOnDelete();
            $table->string('rayon_nama', 100);
            $table->timestamps();
        });

        Schema::create('gds_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gds_settings');
        Schema::dropIfExists('gds_students');
        Schema::dropIfExists('gds_rayons');
    }
};
