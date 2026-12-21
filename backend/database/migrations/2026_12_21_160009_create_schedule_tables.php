<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_periods', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('priority')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_on', 'ends_on']);
        });

        DB::statement('ALTER TABLE schedule_periods ADD COLUMN default_guard TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_default = 1 THEN 1 ELSE NULL END) STORED');
        DB::statement('ALTER TABLE schedule_periods ADD UNIQUE KEY schedule_periods_default_guard_unique (default_guard)');
        DB::statement("ALTER TABLE schedule_periods ADD CONSTRAINT chk_schedule_periods_range CHECK ((is_default = 1 AND starts_on IS NULL AND ends_on IS NULL AND is_active = 1) OR (is_default = 0 AND starts_on IS NOT NULL AND ends_on IS NOT NULL AND ends_on >= starts_on))");

        Schema::create('branch_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('schedule_period_id')->constrained('schedule_periods')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_closed')->default(false);
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('spans_next_day')->default(false);
            $table->timestamps();

            $table->unique(['branch_id', 'schedule_period_id', 'day_of_week'], 'branch_hours_branch_period_day_unique');
            $table->index('schedule_period_id');
        });

        DB::statement("ALTER TABLE branch_hours ADD CONSTRAINT chk_branch_hours_day CHECK (day_of_week BETWEEN 0 AND 6)");
        DB::statement("ALTER TABLE branch_hours ADD CONSTRAINT chk_branch_hours_times CHECK ((is_closed = 1 AND opens_at IS NULL AND closes_at IS NULL AND spans_next_day = 0) OR (is_closed = 0 AND opens_at IS NOT NULL AND closes_at IS NOT NULL AND ((spans_next_day = 0 AND closes_at > opens_at) OR (spans_next_day = 1 AND closes_at <= opens_at))))");

        Schema::create('barber_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained('barbers')->cascadeOnDelete();
            $table->foreignId('schedule_period_id')->constrained('schedule_periods')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_day_off')->default(false);
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->boolean('spans_next_day')->default(false);
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->timestamps();

            $table->unique(['barber_id', 'schedule_period_id', 'day_of_week'], 'barber_schedules_barber_period_day_unique');
            $table->index('schedule_period_id');
        });

        DB::statement("ALTER TABLE barber_schedules ADD CONSTRAINT chk_barber_schedules_day CHECK (day_of_week BETWEEN 0 AND 6)");
        DB::statement("ALTER TABLE barber_schedules ADD CONSTRAINT chk_barber_schedules_times CHECK ((is_day_off = 1 AND starts_at IS NULL AND ends_at IS NULL AND break_start IS NULL AND break_end IS NULL AND spans_next_day = 0) OR (is_day_off = 0 AND starts_at IS NOT NULL AND ends_at IS NOT NULL AND ((spans_next_day = 0 AND ends_at > starts_at) OR (spans_next_day = 1 AND ends_at <= starts_at)) AND ((break_start IS NULL AND break_end IS NULL) OR (break_start IS NOT NULL AND break_end IS NOT NULL AND break_end > break_start))))");
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_schedules');
        Schema::dropIfExists('branch_hours');
        Schema::dropIfExists('schedule_periods');
    }
};
