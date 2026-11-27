<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_photos', function (Blueprint $table) {
            $table->comment('Photos of a listing (RF-07). Position 1 is the cover.');
            $table->id();
            $table->foreignId('listing_id')->constrained();
            $table->string('path');
            // The 1 to 10 limit depends on config, so the application enforces it with the listing locked.
            $table->unsignedTinyInteger('position');
            $table->timestamps();
            $table->unique(['listing_id', 'position']);
        });

        SchemaRules::check('listing_photos', 'position_positive', 'position >= 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_photos');
    }
};
