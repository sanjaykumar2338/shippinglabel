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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('to_name')->nullable();
            $table->string('to_address1');
            $table->string('to_address2')->nullable();
            $table->string('to_city');
            $table->string('to_state', 10);
            $table->string('to_postal_code', 20);
            $table->string('to_country_code', 2);
            $table->decimal('weight_oz', 8, 2);
            $table->decimal('length_in', 8, 2)->nullable();
            $table->decimal('width_in', 8, 2)->nullable();
            $table->decimal('height_in', 8, 2)->nullable();
            $table->string('package_code')->nullable();
            $table->date('ship_date')->nullable();
            $table->decimal('insurance_value', 10, 2)->nullable();
            $table->json('raw_rates')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
