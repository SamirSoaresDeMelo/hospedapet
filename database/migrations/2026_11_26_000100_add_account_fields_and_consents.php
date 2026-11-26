<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable because accounts created before this migration have no contact data.
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 11)->nullable()->after('email')->comment('Digits only, area code included');
            $table->string('city', 60)->nullable()->after('phone');
            $table->string('neighborhood', 60)->nullable()->after('city');
            $table->string('photo_path')->nullable()->after('neighborhood');
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->comment('Accepted terms and privacy policy (RF-04). Rows are never changed.');
            $table->id();
            // Removed only together with the account; MySQL cascades do not fire the delete trigger.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('document', 7);
            $table->string('version', 10);
            $table->dateTime('accepted_at');
            $table->unique(['user_id', 'document', 'version']);
        });

        SchemaRules::check('consents', 'document_list', "document IN ('terms', 'privacy')");
        SchemaRules::appendOnly('consents');
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'city', 'neighborhood', 'photo_path']);
        });
    }
};
