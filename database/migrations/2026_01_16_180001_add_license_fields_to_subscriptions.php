<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            // Track what was included in this subscription
            $table->boolean('includes_license')->default(false)->after('status');
            $table->boolean('includes_locker')->default(false)->after('includes_license');
            $table->boolean('includes_card')->default(false)->after('includes_locker');
            $table->string('license_number')->nullable()->after('includes_card');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['includes_license', 'includes_locker', 'includes_card', 'license_number']);
        });
    }
};
