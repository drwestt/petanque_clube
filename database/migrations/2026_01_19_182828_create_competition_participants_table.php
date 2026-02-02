<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Table pour les inscriptions individuelles en mode mêlée.
     * Les participants s'inscrivent seuls, puis les équipes sont formées automatiquement.
     */
    public function up(): void
    {
        Schema::create('competition_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->onDelete('cascade');

            // Membre du club (optionnel - null si participant externe)
            $table->foreignId('member_id')->nullable()->constrained()->onDelete('set null');

            // Infos pour participants externes (concours ouverts)
            $table->string('external_first_name')->nullable();
            $table->string('external_last_name')->nullable();
            $table->string('external_position')->nullable();
            $table->integer('external_rating')->default(0);
            $table->enum('external_gender', ['male', 'female'])->nullable();

            // Paiement
            $table->boolean('has_paid')->default(false);
            $table->decimal('amount_paid', 8, 2)->default(0);
            $table->string('payment_method')->nullable();

            // Équipe assignée après tirage (null pendant l'inscription)
            $table->foreignId('assigned_team_id')->nullable()->constrained('competition_teams')->onDelete('set null');

            $table->timestamps();

            // Un membre ne peut s'inscrire qu'une fois par compétition
            $table->unique(['competition_id', 'member_id'], 'unique_member_per_competition');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_participants');
    }
};
