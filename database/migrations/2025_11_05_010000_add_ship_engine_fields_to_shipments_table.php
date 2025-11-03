<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->unsignedBigInteger('ship_from_address_id')->nullable()->after('insurance_value');
            $table->json('ship_from_snapshot')->nullable()->after('ship_from_address_id');
            $table->string('ship_engine_shipment_id')->nullable()->after('ship_from_snapshot');
            $table->string('ship_engine_rate_request_id')->nullable()->after('ship_engine_shipment_id');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'ship_from_address_id',
                'ship_from_snapshot',
                'ship_engine_shipment_id',
                'ship_engine_rate_request_id',
            ]);
        });
    }
};

