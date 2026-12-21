<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('barber_id')->constrained('barbers')->restrictOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 190)->nullable();
            $table->string('notes', 500)->nullable();
            $table->enum('locale', ['ar', 'en'])->default('ar');
            $table->date('booking_date');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price_ils', 8, 2);
            $table->string('service_name_ar', 200);
            $table->string('service_name_en', 200)->nullable();
            $table->string('branch_name_ar', 120);
            $table->string('branch_name_en', 120)->nullable();
            $table->string('barber_name_ar', 120);
            $table->string('barber_name_en', 120)->nullable();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])->default('pending');
            $table->enum('source', ['web', 'admin'])->default('web');
            $table->text('admin_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'booking_date', 'status']);
            $table->index(['barber_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->index(['booking_date', 'status']);
        });

        DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_time CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_duration CHECK (duration_minutes > 0 AND MOD(duration_minutes, 5) = 0)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_price CHECK (price_ils >= 0)');

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained('barbers')->restrictOnDelete();
            $table->dateTime('slot_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['barber_id', 'slot_at'], 'booking_slots_barber_id_slot_at_unique');
            $table->index('booking_id');
            $table->index('slot_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('bookings');
    }
};
