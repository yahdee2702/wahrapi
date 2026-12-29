<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom vektor untuk pencarian semantik (MariaDB 11.7+ punya tipe VECTOR
 * dan fungsi VEC_DISTANCE_COSINE). Kolom awal 384 dimensi; migrasi
 * berikutnya menyesuaikan ke 768 dimensi untuk model Ollama aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (dipakai tes) tidak punya tipe VECTOR; fallback ke JSON.
        // Driver MySQL/MariaDB memakai VECTOR(384) + VEC_DISTANCE_COSINE.
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        Schema::table('attachments', function (Blueprint $table) use ($isSqlite) {
            $this->vectorColumn($table, 'embedding', 'is_starred', $isSqlite);
        });

        Schema::table('tasks', function (Blueprint $table) use ($isSqlite) {
            $this->vectorColumn($table, 'embedding', 'completed_at', $isSqlite);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });
    }

    /**
     * Kolom vektor lintas driver: VECTOR(384) di MySQL/MariaDB, JSON di SQLite.
     */
    private function vectorColumn(Blueprint $table, string $column, string $after, bool $isSqlite): void
    {
        if ($isSqlite) {
            $table->json($column)->nullable()->after($after);

            return;
        }

        $table->vector($column, 384)->nullable()->after($after);
    }
};
