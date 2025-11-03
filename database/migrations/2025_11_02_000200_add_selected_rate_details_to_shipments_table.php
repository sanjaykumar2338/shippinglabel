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
            $table->string('selected_rate_service_code')->nullable()->after('selected_rate_carrier');
            $table->decimal('selected_rate_base_amount', 10, 2)->nullable()->after('selected_rate_amount');
            $table->decimal('selected_rate_margin_percent', 5, 2)->nullable()->after('selected_rate_base_amount');
            $table->timestamp('selected_rate_eta')->nullable()->after('selected_rate_margin_percent');
            $table->unsignedSmallInteger('selected_rate_delivery_days')->nullable()->after('selected_rate_eta');
            $table->json('selected_rate_raw')->nullable()->after('selected_rate_delivery_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'selected_rate_service_code',
                'selected_rate_base_amount',
                'selected_rate_margin_percent',
                'selected_rate_eta',
                'selected_rate_delivery_days',
                'selected_rate_raw',
            ]);
        });
    }
};
