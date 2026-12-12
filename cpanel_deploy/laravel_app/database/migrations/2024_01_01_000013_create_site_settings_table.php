<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('site_logo')->nullable();
            $table->string('site_favicon')->nullable();

            // Hero & Slider
            $table->string('hero_title')->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->string('hero_cta_text')->nullable();
            $table->string('hero_cta_link')->nullable();
            $table->json('slider_images')->nullable();

            // Contact
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_whatsapp')->nullable();
            $table->text('contact_address')->nullable();
            $table->text('address')->nullable();

            // About page
            $table->string('about_title')->nullable();
            $table->text('about_subtitle')->nullable();
            $table->longText('about_content')->nullable();
            $table->string('about_image')->nullable();
            $table->json('about_stats')->nullable();

            // Footer
            $table->text('footer_description')->nullable();
            $table->string('footer_copyright')->nullable();

            // Social Media
            $table->string('social_facebook')->nullable();
            $table->string('social_youtube')->nullable();
            $table->string('social_instagram')->nullable();
            $table->string('social_tiktok')->nullable();
            $table->string('social_telegram')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
