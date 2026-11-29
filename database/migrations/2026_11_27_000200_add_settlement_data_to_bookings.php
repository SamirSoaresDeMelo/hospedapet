<?php

use App\Support\Database\SchemaRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What cancellations and interruptions need (RF-16, RF-18 to RF-20): the amounts of a booking,
 * the interruption data, the settlement shares, the status history and the wallet ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nullable because bookings created before this migration have no amounts.
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('base_amount_cents')->nullable()->comment('V: daily rates plus food (RN-06)');
            $table->unsignedInteger('price_cents')->nullable()->comment('P: V plus the service fee (RN-07)');
            $table->unsignedTinyInteger('service_fee_percent')->nullable();
            $table->dateTime('interruption_requested_at')->nullable()->comment('Pending request of the host (RN-15)');
            $table->string('interruption_reason', 255)->nullable();
            $table->dateTime('interrupted_at')->nullable();
            $table->unsignedInteger('refund_cents')->nullable()->comment('Share of the pet owner (RN-19)');
            $table->unsignedInteger('payout_cents')->nullable()->comment('Share of the host');
            $table->unsignedInteger('fee_cents')->nullable()->comment('Share of the platform');
        });

        SchemaRules::check('bookings', 'price_includes_fee', 'price_cents IS NULL OR price_cents >= base_amount_cents');
        // RN-20: the three shares always add up to what was paid.
        SchemaRules::check('bookings', 'shares_add_up', 'refund_cents IS NULL OR refund_cents + payout_cents + fee_cents = price_cents');

        Schema::create('booking_events', function (Blueprint $table) {
            $table->comment('History of a booking (RF-22, RNF-12). Append only.');
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->string('from_status', 11)->nullable();
            $table->string('to_status', 11);
            $table->foreignId('actor_id')->nullable()->constrained('users')->comment('Null means the system');
            $table->string('reason', 255)->nullable();
            $table->dateTime('occurred_at');
        });

        SchemaRules::appendOnly('booking_events');

        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->comment('Simulated wallet ledger (RF-24). Corrections are new entries (RNF-06).');
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->comment('Null means the platform');
            $table->foreignId('booking_id')->constrained();
            $table->string('type', 6);
            $table->integer('amount_cents');
            $table->dateTime('created_at');
        });

        SchemaRules::check('wallet_entries', 'type_list', "type IN ('hold', 'refund', 'payout', 'fee')");
        SchemaRules::appendOnly('wallet_entries');
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_entries');
        Schema::dropIfExists('booking_events');

        // MySQL refuses to drop a column while a constraint uses it.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE bookings DROP CHECK bookings_shares_add_up');
            DB::statement('ALTER TABLE bookings DROP CHECK bookings_price_includes_fee');
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'base_amount_cents', 'price_cents', 'service_fee_percent', 'interruption_requested_at',
                'interruption_reason', 'interrupted_at', 'refund_cents', 'payout_cents', 'fee_cents',
            ]);
        });
    }
};
