<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Besides dogs and cats, the platform hosts birds, rabbits, guinea pigs, hamsters and turtles.
 * The species column grows to fit names such as "guinea_pig", and the rules list the new ones.
 */
return new class extends Migration
{
    private const SPECIES = ['dog', 'cat', 'bird', 'rabbit', 'guinea_pig', 'hamster', 'turtle'];

    public function up(): void
    {
        $this->resize(20, self::SPECIES);
    }

    public function down(): void
    {
        $this->resize(3, ['dog', 'cat']);
    }

    /**
     * @param  list<string>  $species
     */
    private function resize(int $length, array $species): void
    {
        $list = "species IN ('".implode("', '", $species)."')";

        foreach (['pets', 'listing_rates'] as $table) {
            SchemaRules::dropCheck($table, 'species_list');
        }

        Schema::table('pets', fn (Blueprint $table) => $table->string('species', $length)->change());
        Schema::table('listing_rates', fn (Blueprint $table) => $table->string('species', $length)->change());
        Schema::table('booking_pets', fn (Blueprint $table) => $table->string('species', $length)->nullable()->comment('Copy of the pet at the request')->change());

        foreach (['pets', 'listing_rates'] as $table) {
            SchemaRules::check($table, 'species_list', $list);
        }
    }
};
