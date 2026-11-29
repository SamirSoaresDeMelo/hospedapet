<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RF-25: messages between the two parties of a booking. The history is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->comment('Messages of a booking (RF-25). Never deleted.');
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('author_id')->constrained('users');
            $table->string('body', 2000);
            $table->dateTime('read_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['booking_id', 'created_at']);
        });

        SchemaRules::forbidDelete('messages');
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
