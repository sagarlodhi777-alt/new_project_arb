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
        if (Schema::hasTable('recovery_incomes')) {
            return;
        }

        Schema::create('recovery_incomes', function (Blueprint $table) {
            $table->id();
            $table->string('memberid', 50)->index();
            $table->decimal('package_amount', 18, 4)->default(0);
            $table->decimal('rate', 5, 2)->default(5.00);
            $table->unsignedInteger('installment')->default(1);
            $table->decimal('amount', 18, 4)->default(0);
            $table->decimal('total_recovered', 18, 4)->default(0);
            $table->string('status', 50)->default('Paid')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recovery_incomes');
    }
};
