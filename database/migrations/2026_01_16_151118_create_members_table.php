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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Club manager

            // Personal info
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable(); // male, female, other
            $table->string('photo')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->string('emergency_phone')->nullable();

            // Sport
            $table->string('sport'); // basketball, petanque, etc.
            $table->string('position')->nullable(); // Meneur, Ailier, Pivot / Pointeur, Tireur, Milieu
            $table->string('level')->nullable(); // beginner, intermediate, advanced, pro

            // License
            $table->boolean('is_licensed')->default(false);
            $table->string('license_number')->nullable();
            $table->date('license_expiry')->nullable();

            // Club equipment
            $table->boolean('has_locker')->default(false);
            $table->string('locker_number')->nullable();
            $table->boolean('has_member_card')->default(false);
            $table->string('card_number')->nullable();

            // Performance (for rankings)
            $table->integer('rating')->default(0); // Score/points
            $table->integer('games_played')->default(0);
            $table->integer('games_won')->default(0);

            // Status
            $table->boolean('is_active')->default(true);
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
