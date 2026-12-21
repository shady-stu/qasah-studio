<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->string('city_ar', 100);
            $table->string('city_en', 100)->nullable();
            $table->string('address_ar', 255);
            $table->string('address_en', 255)->nullable();
            $table->string('phone', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('map_url', 500)->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        DB::statement('ALTER TABLE branches ADD CONSTRAINT chk_branches_slot_interval CHECK (slot_interval_minutes IN (15, 30, 60))');
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
