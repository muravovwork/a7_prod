<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('floor_plan_path')->nullable()->after('description');
            $table->string('presentation_path')->nullable()->after('floor_plan_path');
            $table->unsignedBigInteger('ready_business_price')->nullable()->after('rent_monthly');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['floor_plan_path', 'presentation_path', 'ready_business_price']);
        });
    }
};
