<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listing data read by the search (RF-12), following ERS section 7. Photos belong to the
 * listing management packages and are not created here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->comment('Hosting offers (RF-07). Archived, never deleted (RN-23).');
            $table->id();
            $table->foreignId('user_id')->constrained()->comment('Host');
            $table->string('title', 100);
            $table->string('description', 2000);
            $table->char('zip_code', 8)->comment('Digits only');
            $table->string('street', 120);
            $table->string('street_number', 10);
            $table->string('neighborhood', 60);
            $table->string('city', 60);
            $table->char('state', 2);
            $table->unsignedTinyInteger('capacity')->comment('Pets hosted at the same time (RN-03)');
            $table->string('status', 9)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'city', 'neighborhood']);
        });

        SchemaRules::check('listings', 'status_list', "status IN ('draft', 'published', 'paused', 'archived')");
        SchemaRules::check('listings', 'capacity_positive', 'capacity >= 1');
        SchemaRules::check('listings', 'archived_consistent', "(status = 'archived') = (archived_at IS NOT NULL)");
        SchemaRules::forbidDelete('listings');

        Schema::create('listing_rates', function (Blueprint $table) {
            $table->comment('Daily rate per species and size, without the service fee (RF-08)');
            $table->id();
            $table->foreignId('listing_id')->constrained();
            $table->string('species', 3);
            $table->string('size', 6);
            $table->unsignedInteger('daily_rate_cents');
            $table->unique(['listing_id', 'species', 'size']);
        });

        SchemaRules::check('listing_rates', 'species_list', "species IN ('dog', 'cat')");
        SchemaRules::check('listing_rates', 'size_list', "size IN ('small', 'medium', 'large')");
        SchemaRules::check('listing_rates', 'rate_positive', 'daily_rate_cents > 0');

        Schema::create('listing_foods', function (Blueprint $table) {
            $table->comment('Food optionally offered by the host (RF-09, RN-08)');
            $table->id();
            $table->foreignId('listing_id')->unique()->constrained();
            $table->string('description', 150);
            $table->unsignedInteger('daily_price_cents');
        });

        Schema::create('listing_food_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_food_id')->constrained();
            $table->string('species', 3);
            $table->string('size', 6);
            $table->unique(['listing_food_id', 'species', 'size'], 'food_compatibility_unique');
        });

        SchemaRules::check('listing_food_compatibilities', 'species_list', "species IN ('dog', 'cat')");
        SchemaRules::check('listing_food_compatibilities', 'size_list', "size IN ('small', 'medium', 'large')");

        Schema::create('unavailable_periods', function (Blueprint $table) {
            $table->comment('Periods the host blocked in the listing calendar (RF-10)');
            $table->id();
            $table->foreignId('listing_id')->constrained();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['listing_id', 'starts_at', 'ends_at']);
        });

        SchemaRules::check('unavailable_periods', 'ends_after_start', 'ends_at > starts_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('unavailable_periods');
        Schema::dropIfExists('listing_food_compatibilities');
        Schema::dropIfExists('listing_foods');
        Schema::dropIfExists('listing_rates');
        Schema::dropIfExists('listings');
    }
};
