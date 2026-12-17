<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('live_event_admins')) {
            Schema::create('live_event_admins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_event_id')->constrained('live_events')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['live_event_id', 'user_id']);
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            $fkViolations = DB::select('PRAGMA foreign_key_check;');
            if (!empty($fkViolations)) {
                throw new \RuntimeException('SQLite foreign_key_check failed: ' . json_encode($fkViolations));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('live_event_admins');
    }
};
