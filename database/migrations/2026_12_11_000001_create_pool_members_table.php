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
        if (!Schema::hasTable('pool_members')) {
            Schema::create('pool_members', function (Blueprint $table) {
                $table->id();
                $table->string('pool_code', 10)->default('V1')->index();
                $table->unsignedBigInteger('queue_no');
                $table->string('memberid')->index();
                $table->unsignedBigInteger('parent_pool_id')->nullable()->index();
                $table->string('parent_memberid')->nullable()->index();
                $table->unsignedTinyInteger('slot_no')->nullable();
                $table->unsignedTinyInteger('required_slots')->default(5);
                $table->unsignedTinyInteger('filled_slots')->default(0);
                $table->decimal('reward_amount', 10, 2)->default(10.00);
                $table->string('status', 30)->default('Waiting');
                $table->timestamp('qualified_at')->nullable();
                $table->timestamps();

                $table->unique(['pool_code', 'memberid']);
                $table->unique(['pool_code', 'queue_no']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pool_members');
    }
};
