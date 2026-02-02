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
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->enum('type', ['income', 'expense']);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });

        // Insert default categories
        $categories = [
            // Income
            ['key' => 'drinks', 'label' => 'Vente boissons', 'type' => 'income', 'sort_order' => 1],
            ['key' => 'snacks', 'label' => 'Vente snacks/nourriture', 'type' => 'income', 'sort_order' => 2],
            ['key' => 'membership', 'label' => 'Cotisations membres', 'type' => 'income', 'sort_order' => 3],
            ['key' => 'event', 'label' => 'Organisation événement/match', 'type' => 'income', 'sort_order' => 4],
            ['key' => 'sponsorship', 'label' => 'Sponsoring', 'type' => 'income', 'sort_order' => 5],
            ['key' => 'donation', 'label' => 'Don', 'type' => 'income', 'sort_order' => 6],
            ['key' => 'other_income', 'label' => 'Autre entrée', 'type' => 'income', 'sort_order' => 99],
            // Expense
            ['key' => 'drinks_purchase', 'label' => 'Achat boissons', 'type' => 'expense', 'sort_order' => 1],
            ['key' => 'snacks_purchase', 'label' => 'Achat snacks/nourriture', 'type' => 'expense', 'sort_order' => 2],
            ['key' => 'equipment', 'label' => 'Équipement sportif', 'type' => 'expense', 'sort_order' => 3],
            ['key' => 'maintenance', 'label' => 'Entretien/réparations', 'type' => 'expense', 'sort_order' => 4],
            ['key' => 'rent', 'label' => 'Location/loyer', 'type' => 'expense', 'sort_order' => 5],
            ['key' => 'utilities', 'label' => 'Charges (eau, électricité)', 'type' => 'expense', 'sort_order' => 6],
            ['key' => 'insurance', 'label' => 'Assurance', 'type' => 'expense', 'sort_order' => 7],
            ['key' => 'transport', 'label' => 'Transport/déplacement', 'type' => 'expense', 'sort_order' => 8],
            ['key' => 'event_organization', 'label' => 'Organisation match/événement', 'type' => 'expense', 'sort_order' => 9],
            ['key' => 'licenses', 'label' => 'Licences fédération', 'type' => 'expense', 'sort_order' => 10],
            ['key' => 'other_expense', 'label' => 'Autre dépense', 'type' => 'expense', 'sort_order' => 99],
        ];

        foreach ($categories as $category) {
            $category['is_active'] = true;
            $category['created_at'] = now();
            $category['updated_at'] = now();
            \Illuminate\Support\Facades\DB::table('transaction_categories')->insert($category);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_categories');
    }
};
