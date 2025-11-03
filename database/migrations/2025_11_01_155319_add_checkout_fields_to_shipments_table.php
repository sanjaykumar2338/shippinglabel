<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('status')->default('draft')->after('raw_rates');
            $table->string('selected_rate_id')->nullable()->after('status');
            $table->string('selected_rate_carrier')->nullable()->after('selected_rate_id');
            $table->string('selected_rate_service')->nullable()->after('selected_rate_carrier');
            $table->decimal('selected_rate_amount', 10, 2)->nullable()->after('selected_rate_service');
            $table->string('selected_rate_currency', 3)->nullable()->after('selected_rate_amount');
            $table->string('stripe_payment_intent_id')->nullable()->after('selected_rate_currency');
            $table->string('stripe_payment_status')->nullable()->after('stripe_payment_intent_id');
            $table->string('label_id')->nullable()->after('stripe_payment_status');
            $table->text('label_download_url')->nullable()->after('label_id');
            $table->string('tracking_number')->nullable()->after('label_download_url');
            $table->timestamp('purchased_at')->nullable()->after('tracking_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'selected_rate_id',
                'selected_rate_carrier',
                'selected_rate_service',
                'selected_rate_amount',
                'selected_rate_currency',
                'stripe_payment_intent_id',
                'stripe_payment_status',
                'label_id',
                'label_download_url',
                'tracking_number',
                'purchased_at',
            ]);
        });
    }
};
