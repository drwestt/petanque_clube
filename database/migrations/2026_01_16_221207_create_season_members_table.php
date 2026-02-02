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
        Schema::create('season_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->onDelete('cascade');
            $table->foreignId('member_id')->constrained()->onDelete('cascade');

            // Options pour cette saison
            $table->boolean('has_license')->default(false);
            $table->boolean('has_locker')->default(false);
            $table->boolean('has_card')->default(false);

            // Montants
            $table->decimal('license_amount', 10, 2)->default(0);
            $table->decimal('locker_amount', 10, 2)->default(0);
            $table->decimal('card_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('amount_paid', 10, 2)->default(0);

            // Statut paiement
            $table->enum('payment_status', ['pending', 'partial', 'paid'])->default('pending');
            $table->string('payment_method')->nullable();
            $table->date('paid_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['season_id', 'member_id']);
            $table->index(['season_id', 'payment_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('season_members');
    }
};
