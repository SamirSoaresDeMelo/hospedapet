<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RF-09 and RN-08: pets of different kinds do not eat the same food, so each accepted species
 * and size gets its own optional food instead of one food shared by the listing. Bookings keep
 * a copy of the food description, like the other values of the listing (RN-24).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->string('food_description', 150)->nullable()->comment('Food offered to this kind of pet (RF-09)');
            $table->unsignedInteger('food_daily_price_cents')->nullable()->comment('Per pet per day, without the service fee (RN-08)');
        });

        SchemaRules::check('listing_rates', 'food_complete', '(food_description IS NULL) = (food_daily_price_cents IS NULL)');

        Schema::table('booking_pets', function (Blueprint $table) {
            $table->string('food_description', 150)->nullable()->after('uses_host_food')->comment('Copy of the food description (RN-24)');
        });

        $foods = DB::table('listing_foods')
            ->join('listing_food_compatibilities', 'listing_food_compatibilities.listing_food_id', '=', 'listing_foods.id')
            ->get(['listing_foods.listing_id', 'listing_foods.description', 'listing_foods.daily_price_cents', 'listing_food_compatibilities.species', 'listing_food_compatibilities.size']);

        foreach ($foods as $food) {
            DB::table('listing_rates')
                ->where(['listing_id' => $food->listing_id, 'species' => $food->species, 'size' => $food->size])
                ->update(['food_description' => $food->description, 'food_daily_price_cents' => $food->daily_price_cents]);
        }

        $descriptions = DB::table('booking_pets')
            ->join('bookings', 'bookings.id', '=', 'booking_pets.booking_id')
            ->join('listing_foods', 'listing_foods.listing_id', '=', 'bookings.listing_id')
            ->where('booking_pets.uses_host_food', true)
            ->pluck('listing_foods.description', 'booking_pets.id');

        foreach ($descriptions as $id => $description) {
            DB::table('booking_pets')->where('id', $id)->update(['food_description' => $description]);
        }

        Schema::drop('listing_food_compatibilities');
        Schema::drop('listing_foods');
    }

    public function down(): void
    {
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

        // One food per listing again: the first one offered stands for the others.
        $rates = DB::table('listing_rates')->whereNotNull('food_description')->orderBy('id')->get();

        foreach ($rates->groupBy('listing_id') as $listingId => $offered) {
            $foodId = DB::table('listing_foods')->insertGetId([
                'listing_id' => $listingId,
                'description' => $offered->first()->food_description,
                'daily_price_cents' => $offered->first()->food_daily_price_cents,
            ]);

            DB::table('listing_food_compatibilities')->insert($offered->map(fn ($rate): array => [
                'listing_food_id' => $foodId,
                'species' => $rate->species,
                'size' => $rate->size,
            ])->all());
        }

        Schema::table('booking_pets', function (Blueprint $table) {
            $table->dropColumn('food_description');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE listing_rates DROP CONSTRAINT listing_rates_food_complete');
        }

        Schema::table('listing_rates', function (Blueprint $table) {
            $table->dropColumn(['food_description', 'food_daily_price_cents']);
        });
    }
};
