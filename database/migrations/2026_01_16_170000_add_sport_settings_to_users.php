<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Club name for My Sport Book
            $table->string('club_name')->nullable()->after('email');
            // Default prices for My Sport Book
            $table->decimal('default_license_price', 10, 2)->default(0)->after('club_name');
            $table->decimal('default_locker_price', 10, 2)->default(0)->after('default_license_price');
            $table->decimal('default_card_price', 10, 2)->default(0)->after('default_locker_price');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['club_name', 'default_license_price', 'default_locker_price', 'default_card_price']);
        });
    }
};
