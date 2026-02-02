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
        Schema::table('competitions', function (Blueprint $table) {
            $table->unsignedTinyInteger('poules_count')->nullable()->after('max_teams');
        });

        Schema::table('competition_teams', function (Blueprint $table) {
            $table->unsignedTinyInteger('poule_number')->nullable()->after('team_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn('poules_count');
        });

        Schema::table('competition_teams', function (Blueprint $table) {
            $table->dropColumn('poule_number');
        });
    }
};
