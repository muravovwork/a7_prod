<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fab_settings', function (Blueprint $table) {
            $table->string('message')->nullable()->after('subtitle');
            $table->string('phone')->nullable()->after('message');
            $table->string('whatsapp_url')->nullable()->after('phone');
            $table->string('telegram_url')->nullable()->after('whatsapp_url');
        });
    }

    public function down(): void
    {
        Schema::table('fab_settings', function (Blueprint $table) {
            $table->dropColumn(['message', 'phone', 'whatsapp_url', 'telegram_url']);
        });
    }
};
