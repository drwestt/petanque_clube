<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app')->unique(); // book_to_me, my_sport_book
            $table->string('name'); // Display name
            $table->string('tagline')->nullable();

            // Email verification template
            $table->string('verification_email_subject')->default('Vérifiez votre adresse email');
            $table->text('verification_email_body')->nullable();

            // Welcome email template
            $table->string('welcome_email_subject')->default('Bienvenue !');
            $table->text('welcome_email_body')->nullable();

            // Branding
            $table->string('logo')->nullable();
            $table->string('primary_color')->default('#6366f1');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
