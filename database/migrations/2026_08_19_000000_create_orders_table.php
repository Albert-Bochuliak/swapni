<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates orders table with duplicate protection and processing fields.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 50);
            $table->string('external_order_id', 100);
            $table->unique(['marketplace', 'external_order_id']);
            
            $table->string('customer_name', 255);
            $table->string('customer_email', 255);
            $table->string('customer_street', 255);
            $table->string('customer_city', 100);
            $table->string('customer_postal_code', 20);
            
            $table->string('status', 50)->default('pending');
            $table->nullable()->string('shipment_id', 100);
            $table->nullable()->string('tracking_number', 100);
            $table->nullable()->text('failure_reason');
            
            $table->timestamps();
            
            $table->index('marketplace');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Rolls back migration by dropping orders table.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
