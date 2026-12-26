<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('retention_days')->nullable()->default(90)->after('phone');
            $table->boolean('auto_download_media')->default(true)->after('retention_days');
            $table->boolean('auto_detect_tasks')->default(true)->after('auto_download_media');
            $table->boolean('notify_session_disconnected')->default(true)->after('auto_detect_tasks');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'retention_days',
                'auto_download_media',
                'auto_detect_tasks',
                'notify_session_disconnected',
            ]);
        });
    }
};
