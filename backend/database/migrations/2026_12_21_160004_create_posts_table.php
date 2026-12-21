<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->string('slug', 120)->unique();
            $table->text('excerpt_ar')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->longText('body_ar');
            $table->longText('body_en')->nullable();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedTinyInteger('reading_minutes')->nullable();
            $table->string('seo_title_ar', 255)->nullable();
            $table->string('seo_title_en', 255)->nullable();
            $table->string('seo_description_ar', 320)->nullable();
            $table->string('seo_description_en', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status', 'published_at']);
            $table->index(['is_featured', 'status', 'published_at']);
            $table->index('featured_media_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
