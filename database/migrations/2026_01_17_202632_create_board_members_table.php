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
        Schema::create('board_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Le club
            $table->foreignId('member_id')->constrained()->onDelete('cascade'); // Le membre du club
            $table->string('role'); // president, treasurer, secretary
            $table->string('password'); // Mot de passe hashé
            $table->boolean('can_access_budget')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            // Un membre ne peut être qu'une fois dans le bureau d'un club
            $table->unique(['user_id', 'member_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('board_members');
    }
};
