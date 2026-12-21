<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('feature', ['service_description', 'article_draft', 'summary', 'seo_metadata', 'improve_text']);
            $table->string('provider', 20);
            $table->string('model', 100);
            $table->string('tone', 30)->nullable();
            $table->string('locale', 10)->default('ar');
            $table->string('content_type', 30)->nullable();
            $table->char('input_hash', 64);
            $table->json('input_snapshot')->nullable();
            $table->json('output')->nullable();
            $table->enum('status', ['success', 'failed', 'rejected'])->default('success');
            $table->string('error_code', 60)->nullable();
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['feature', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generations');
    }
};
