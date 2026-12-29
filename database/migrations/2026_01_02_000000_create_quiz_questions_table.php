<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // media (content) yang menjadi jawaban benar — simpan di DB, tidak pernah dikirim ke frontend
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            // 4 opsi judul (berisi id content) — diacak saat pembuatan soal & disimpan agar soal konsisten
            $table->json('option_ids');
            $table->timestamp('answered_at')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};
