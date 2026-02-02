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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('license_in_budget')->default(false)->after('default_card_price');
            $table->boolean('locker_in_budget')->default(true)->after('license_in_budget');
            $table->boolean('card_in_budget')->default(true)->after('locker_in_budget');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['license_in_budget', 'locker_in_budget', 'card_in_budget']);
        });
    }
};
