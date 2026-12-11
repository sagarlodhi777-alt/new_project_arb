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
                $table->unsignedTinyInteger('pool_no')->default(1)->index();
                $table->string('memberid')->index();
                $table->string('sponsorid')->nullable();
                $table->string('parent_memberid')->nullable()->index();
                $table->string('left_id', 50)->nullable();
                $table->string('right_id', 50)->nullable();
                $table->string('position', 20)->nullable();
                $table->unsignedInteger('level')->default(0);
                $table->string('status', 30)->default('Active');
                $table->timestamps();

                $table->unique(['pool_no', 'memberid']);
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
