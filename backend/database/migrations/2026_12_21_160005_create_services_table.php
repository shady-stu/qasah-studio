<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->enum('type', ['service', 'package', 'product'])->default('service');
            $table->string('name_ar', 200);
            $table->string('name_en', 200)->nullable();
            $table->string('slug', 120)->unique();
            $table->string('short_description_ar', 500)->nullable();
            $table->string('short_description_en', 500)->nullable();
            $table->longText('description_ar')->nullable();
            $table->longText('description_en')->nullable();
            $table->decimal('price_ils', 8, 2);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('seo_title_ar', 255)->nullable();
            $table->string('seo_title_en', 255)->nullable();
            $table->string('seo_description_ar', 320)->nullable();
            $table->string('seo_description_en', 320)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'type', 'category_id']);
            $table->index(['is_featured', 'status']);
            $table->index('sort_order');
        });

        DB::statement('ALTER TABLE services ADD CONSTRAINT chk_services_price CHECK (price_ils >= 0)');
        DB::statement("ALTER TABLE services ADD CONSTRAINT chk_services_duration CHECK ((type = 'product' AND duration_minutes IS NULL) OR (type IN ('service','package') AND duration_minutes IS NOT NULL AND duration_minutes > 0 AND MOD(duration_minutes, 5) = 0))");
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
