<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('google_analytics_id')->nullable()->after('social_telegram');
            $table->string('google_site_verification')->nullable()->after('google_analytics_id');
            $table->longText('custom_head_scripts')->nullable()->after('google_site_verification');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'google_analytics_id',
                'google_site_verification',
                'custom_head_scripts',
            ]);
        });
    }
};
