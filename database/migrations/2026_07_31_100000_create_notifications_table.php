<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('message', 500);
            $table->unsignedSmallInteger('status_const');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamps();

            // Ключ уникален в пределах пользователя, иначе по чужому ключу можно достать чужое уведомление
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'status_const']);
            $table->index(['user_id', 'channel']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status_const', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
