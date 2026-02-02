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
        // Create terrains table for numbered courts
        Schema::create('terrains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('number'); // "1", "2", "A1", etc.
            $table->string('name')->nullable(); // "Terrain principal", etc.
            $table->string('location')->nullable(); // "Zone nord", etc.
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'number']);
        });

        // Add terrain_id to competition_matches
        Schema::table('competition_matches', function (Blueprint $table) {
            $table->foreignId('terrain_id')->nullable()->after('terrain')->constrained()->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('competition_matches', function (Blueprint $table) {
            $table->dropForeign(['terrain_id']);
            $table->dropColumn('terrain_id');
        });

        Schema::dropIfExists('terrains');
    }
};
