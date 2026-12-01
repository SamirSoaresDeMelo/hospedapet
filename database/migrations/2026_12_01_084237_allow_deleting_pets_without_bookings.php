<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;

/**
 * RF-06: the owner deletes a pet that never took part in a booking. The trigger forbade every
 * delete; the foreign key of booking_pets already keeps the pets of bookings (RN-23), which are
 * archived instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        SchemaRules::allowDelete('pets');
    }

    public function down(): void
    {
        SchemaRules::forbidDelete('pets');
    }
};
