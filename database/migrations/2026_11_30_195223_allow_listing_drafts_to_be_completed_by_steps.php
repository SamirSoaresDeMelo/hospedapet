<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The listing editor fills a draft by steps: the data first, the address, the pets and the prices
 * later. A draft may lack them; publishing requires all of them (ListingChecklist).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->char('zip_code', 8)->nullable()->comment('Digits only')->change();
            $table->string('street', 120)->nullable()->change();
            $table->string('street_number', 10)->nullable()->change();
            $table->string('neighborhood', 60)->nullable()->change();
            $table->string('city', 60)->nullable()->change();
            $table->char('state', 2)->nullable()->change();
            $table->unsignedTinyInteger('capacity')->default(1)->comment('Pets hosted at the same time (RN-03)')->change();
        });

        // An accepted kind of pet may wait for its daily rate.
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->unsignedInteger('daily_rate_cents')->nullable()->comment('Null until the host sets it (RF-08)')->change();
        });
    }

    public function down(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->unsignedInteger('daily_rate_cents')->nullable(false)->change();
        });

        Schema::table('listings', function (Blueprint $table) {
            foreach (['zip_code', 'street', 'street_number', 'neighborhood', 'city', 'state'] as $column) {
                $table->string($column)->nullable(false)->change();
            }
        });
    }
};
