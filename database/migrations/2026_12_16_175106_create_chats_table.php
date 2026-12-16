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
        Schema::create('chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_session_id');
            $table->string('whatsapp_id');
            $table->string('name');
            $table->string('type');
            $table->boolean('is_tracked')->default(false);
            $table->timestamps();
            $table->foreign(['user_id', 'whatsapp_session_id'])->references(['user_id', 'id'])->on('whatsapp_sessions')->cascadeOnDelete();
            $table->unique(['whatsapp_session_id', 'whatsapp_id']);
            $table->unique(['user_id', 'id']);
            $table->index(['user_id', 'is_tracked']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chats');
    }
};
