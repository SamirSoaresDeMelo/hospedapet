<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a booking request records (RF-14): the copy of the listing values for each pet (RN-24),
 * the food choice (RN-08), the medication (RN-09), the pet shop (RN-10) and the host deadline (RN-11).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nullable because bookings created before this migration have no request details.
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedTinyInteger('nights')->nullable()->comment('RN-05');
            $table->dateTime('response_due_at')->nullable()->comment('Host deadline (RN-11)');
        });

        Schema::table('booking_pets', function (Blueprint $table) {
            $table->string('species', 3)->nullable()->comment('Copy of the pet at the request');
            $table->string('size', 6)->nullable();
            $table->unsignedInteger('daily_rate_cents')->nullable()->comment('Copy of the listing rate (RN-24)');
            $table->boolean('uses_host_food')->default(false)->comment('RN-08');
            $table->unsignedInteger('food_daily_price_cents')->nullable()->comment('Copy of the food price (RN-24)');
            $table->string('medication_instructions', 1000)->nullable()->comment('Given by the pet owner (RN-09)');
        });

        Schema::create('booking_pet_shops', function (Blueprint $table) {
            $table->comment('Pet shop wished by the pet owner. Informative: no amount goes through the system (RN-10).');
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained();
            $table->string('name', 100);
            $table->string('address', 200);
            $table->dateTime('scheduled_at');
            $table->string('service', 150);
            $table->string('payment_method', 7);
        });

        SchemaRules::check('booking_pet_shops', 'payment_method_list', "payment_method IN ('prepaid', 'in_hand')");
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_pet_shops');

        Schema::table('booking_pets', function (Blueprint $table) {
            $table->dropColumn(['species', 'size', 'daily_rate_cents', 'uses_host_food', 'food_daily_price_cents', 'medication_instructions']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['nights', 'response_due_at']);
        });
    }
};
