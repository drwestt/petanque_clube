<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table principale des concours
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('type'); // open, members_only
            $table->string('format'); // tete_a_tete, doublette_choisi, doublette_melee, etc.
            $table->string('status')->default('draft'); // draft, registration, in_progress, completed, archived
            $table->decimal('registration_fee', 8, 2)->default(0);
            $table->date('date')->nullable();
            $table->time('start_time')->nullable();
            $table->string('location')->nullable();
            $table->integer('max_teams')->nullable();
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->timestamps();
        });

        // Équipes du concours
        Schema::create('competition_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->onDelete('cascade');
            $table->string('name')->nullable(); // Nom d'équipe optionnel
            $table->integer('team_number'); // Numéro d'équipe dans le concours
            $table->boolean('has_paid')->default(false);
            $table->decimal('amount_paid', 8, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->integer('wins')->default(0);
            $table->integer('losses')->default(0);
            $table->integer('points_for')->default(0); // Points marqués
            $table->integer('points_against')->default(0); // Points encaissés
            $table->boolean('is_eliminated')->default(false);
            $table->integer('final_rank')->nullable();
            $table->timestamps();
        });

        // Membres des équipes (pivot avec infos supplémentaires pour les externes)
        Schema::create('competition_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_team_id')->constrained()->onDelete('cascade');
            $table->foreignId('member_id')->nullable()->constrained()->onDelete('set null');
            // Pour les participants externes (non-membres)
            $table->string('external_first_name')->nullable();
            $table->string('external_last_name')->nullable();
            $table->string('external_position')->nullable();
            $table->integer('external_rating')->nullable();
            $table->enum('external_gender', ['male', 'female', 'other'])->nullable();
            $table->boolean('is_captain')->default(false);
            $table->timestamps();
        });

        // Matchs du concours
        Schema::create('competition_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->onDelete('cascade');
            $table->foreignId('team1_id')->constrained('competition_teams')->onDelete('cascade');
            $table->foreignId('team2_id')->constrained('competition_teams')->onDelete('cascade');
            $table->integer('round')->default(1); // Tour/Phase du concours
            $table->integer('match_number')->nullable(); // Numéro du match dans le tour
            $table->string('phase')->nullable(); // poules, 8eme, quart, demi, finale, petite_finale
            $table->integer('team1_score')->nullable();
            $table->integer('team2_score')->nullable();
            $table->foreignId('winner_team_id')->nullable()->constrained('competition_teams')->onDelete('set null');
            $table->string('status')->default('pending'); // pending, in_progress, completed
            $table->string('terrain')->nullable(); // Terrain de jeu
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Historique des concours archivés
        Schema::create('competition_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('type');
            $table->string('format');
            $table->date('date');
            $table->integer('total_teams');
            $table->integer('total_participants');
            $table->decimal('total_collected', 10, 2)->default(0);
            $table->json('podium')->nullable(); // [1er, 2eme, 3eme] avec noms
            $table->json('full_results')->nullable(); // Toutes les données du concours
            $table->string('pdf_path')->nullable(); // Chemin vers le PDF généré
            $table->timestamps();
        });

        // Ajouter games_lost aux membres
        Schema::table('members', function (Blueprint $table) {
            $table->integer('games_lost')->default(0)->after('games_won');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('games_lost');
        });

        Schema::dropIfExists('competition_histories');
        Schema::dropIfExists('competition_matches');
        Schema::dropIfExists('competition_team_members');
        Schema::dropIfExists('competition_teams');
        Schema::dropIfExists('competitions');
    }
};
