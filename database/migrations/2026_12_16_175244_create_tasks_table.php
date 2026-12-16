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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id');
            $table->string('title');
            $table->timestamp('due_at')->nullable();
            $table->string('status')->default('detected');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->foreign(['user_id', 'message_id'])->references(['user_id', 'id'])->on('messages')->cascadeOnDelete();
            $table->index(['user_id', 'status', 'due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
