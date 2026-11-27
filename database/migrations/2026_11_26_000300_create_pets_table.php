<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->comment('Pets of a user (RF-06). Archived, never deleted (RN-23).');
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('name', 60);
            $table->string('species', 3);
            $table->string('size', 6);
            $table->string('breed', 60)->nullable()->comment('Informative only (RN-04)');
            $table->unsignedTinyInteger('age_years')->nullable();
            $table->string('special_needs', 500)->nullable();
            $table->string('photo_path')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
        });

        SchemaRules::check('pets', 'species_list', "species IN ('dog', 'cat')");
        SchemaRules::check('pets', 'size_list', "size IN ('small', 'medium', 'large')");
        SchemaRules::check('pets', 'age_range', 'age_years IS NULL OR age_years <= 60');
        SchemaRules::forbidDelete('pets');
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
