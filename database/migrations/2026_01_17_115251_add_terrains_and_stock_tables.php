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
        // Add terrains count to users table
        Schema::table('users', function (Blueprint $table) {
            $table->integer('terrains_count')->default(10)->after('card_in_budget');
        });

        // Modify teams table to allow flexible team sizes
        Schema::table('teams', function (Blueprint $table) {
            $table->integer('min_members')->default(1)->after('format');
            $table->integer('max_members')->default(3)->after('min_members');
        });

        // Create products table for stock management
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('category')->nullable(); // drinks, snacks, equipment, etc.
            $table->text('description')->nullable();
            $table->decimal('purchase_price', 8, 2)->default(0); // Prix d'achat
            $table->decimal('selling_price', 8, 2)->default(0); // Prix de vente
            $table->integer('quantity_in_stock')->default(0);
            $table->integer('min_stock_alert')->default(5); // Seuil d'alerte
            $table->string('unit')->default('piece'); // piece, bottle, pack, etc.
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Create stock movements table for history
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('type'); // in (achat), out (vente), adjustment, loss
            $table->integer('quantity');
            $table->decimal('unit_price', 8, 2)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
        });

        // Create competition templates table
        Schema::create('competition_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('type'); // open, members_only
            $table->string('format'); // tete_a_tete, doublette_choisi, etc.
            $table->decimal('registration_fee', 8, 2)->default(0);
            $table->integer('max_teams')->nullable();
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->string('location')->nullable();
            $table->time('default_start_time')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_templates');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['min_members', 'max_members']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('terrains_count');
        });
    }
};
