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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chat_id');
            $table->string('whatsapp_id');
            $table->string('sender_id');
            $table->string('sender_name')->nullable();
            $table->text('body')->nullable();
            $table->timestamp('sent_at');
            $table->boolean('is_starred')->default(false);
            $table->timestamps();
            $table->foreign(['user_id', 'chat_id'])->references(['user_id', 'id'])->on('chats')->cascadeOnDelete();
            $table->unique(['chat_id', 'whatsapp_id']);
            $table->unique(['user_id', 'id']);
            $table->index(['user_id', 'sent_at']);
            $table->index(['chat_id', 'sent_at']);
            $table->index(['user_id', 'sender_id', 'sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
