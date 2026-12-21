<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['user_id', 'message_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('message_id')->nullable()->change();
            $table->foreignId('whatsapp_session_id')
                ->nullable()
                ->after('message_id')
                ->constrained('whatsapp_sessions')
                ->nullOnDelete();
            $table->string('course')->nullable()->after('title');
            $table->string('source_label')->nullable()->after('course');
            $table->boolean('from_lecturer')->default(false)->after('source_label');
            $table->unsignedInteger('position')->default(0)->after('status');
            $table->timestamp('completed_at')->nullable()->after('confirmed_at');

            $table->foreign(['user_id', 'message_id'])
                ->references(['user_id', 'id'])
                ->on('messages')
                ->cascadeOnDelete();

            $table->index(['user_id', 'from_lecturer']);
            $table->index(['user_id', 'whatsapp_session_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'from_lecturer']);
            $table->dropIndex(['user_id', 'whatsapp_session_id']);
            $table->dropConstrainedForeignId('whatsapp_session_id');
            $table->dropColumn(['course', 'source_label', 'from_lecturer', 'position', 'completed_at']);
            $table->dropForeign(['user_id', 'message_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('message_id')->nullable(false)->change();
            $table->foreign(['user_id', 'message_id'])
                ->references(['user_id', 'id'])
                ->on('messages')
                ->cascadeOnDelete();
        });
    }
};
