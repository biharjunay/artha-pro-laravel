<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('resource_id')->constrained('resources')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUuid('funeling_id')->constrained('funelings')->cascadeOnDelete()->cascadeOnUpdate();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('customer_name');
            $table->text('notes');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
