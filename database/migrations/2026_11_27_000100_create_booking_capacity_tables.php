<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Only what the capacity control reads (RN-03). Amounts, deadlines and history belong to the
 * booking packages and come in their own migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->comment('Booking requests and stays (ERS section 3). Never deleted.');
            $table->id();
            $table->foreignId('listing_id')->constrained();
            $table->foreignId('pet_owner_id')->constrained('users');
            $table->foreignId('host_id')->constrained('users');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 11)->default('requested');
            $table->timestamps();
            $table->index(['listing_id', 'status', 'starts_at', 'ends_at'], 'bookings_capacity_index');
        });

        SchemaRules::check('bookings', 'status_list', "status IN ('requested', 'accepted', 'confirmed', 'in_progress', 'completed', 'interrupted', 'declined', 'expired', 'cancelled')");
        SchemaRules::check('bookings', 'ends_after_start', 'ends_at > starts_at');
        SchemaRules::check('bookings', 'own_listing', 'pet_owner_id <> host_id');
        SchemaRules::forbidDelete('bookings');

        Schema::create('booking_pets', function (Blueprint $table) {
            $table->comment('Pets of a booking. Each one takes a slot for the whole stay (D-05).');
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('pet_id')->constrained();
            $table->unique(['booking_id', 'pet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_pets');
        Schema::dropIfExists('bookings');
    }
};
