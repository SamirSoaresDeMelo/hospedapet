<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RN-18: the return of the pet, confirmed by the pet owner or presumed by the system, releases
 * the held payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('released_at')->nullable()->comment('Payment released (RN-18)');
            $table->boolean('return_presumed')->default(false)->comment('Released after 72 hours without the confirmation');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['released_at', 'return_presumed']);
        });
    }
};
