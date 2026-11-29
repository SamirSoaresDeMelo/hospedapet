<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RN-21: the pet owner reviews the stay once, after it ends or is interrupted. The reviews make
 * the reputation of the listing and of the host (RF-28).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->comment('Reviews of stays by the pet owner (RN-21). Kept when an account is anonymized (RF-05).');
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained();
            $table->foreignId('listing_id')->constrained();
            $table->foreignId('host_id')->constrained('users');
            $table->foreignId('pet_owner_id')->constrained('users');
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index(['listing_id', 'created_at']);
            $table->index('host_id');
        });

        SchemaRules::check('reviews', 'rating_range', 'rating BETWEEN 1 AND 5');
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
