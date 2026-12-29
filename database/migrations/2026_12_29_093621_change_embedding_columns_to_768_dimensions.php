<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('attachments')->whereNotNull('embedding')->exists()
            || DB::table('tasks')->whereNotNull('embedding')->exists()) {
            throw new RuntimeException('Kolom embedding masih berisi vektor lama. Cadangkan dan kosongkan embedding secara manual sebelum migrasi; kemudian indeks ulang lampiran.');
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('attachments', function (Blueprint $table): void {
            $table->vector('embedding', 768)->nullable()->change();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->vector('embedding', 768)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('attachments')->whereNotNull('embedding')->exists()
            || DB::table('tasks')->whereNotNull('embedding')->exists()) {
            throw new RuntimeException('Kolom embedding masih berisi vektor lama. Cadangkan dan kosongkan embedding secara manual sebelum migrasi; kemudian indeks ulang lampiran.');
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('attachments', function (Blueprint $table): void {
            $table->vector('embedding', 384)->nullable()->change();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->vector('embedding', 384)->nullable()->change();
        });
    }
};
