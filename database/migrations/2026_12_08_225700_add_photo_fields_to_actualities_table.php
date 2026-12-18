<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actualities', function (Blueprint $table) {
            $table->json('photo_caption')->nullable()->after('summary');
            $table->json('photo_credit')->nullable()->after('photo_caption');
        });
    }

    public function down(): void
    {
        Schema::table('actualities', function (Blueprint $table) {
            $table->dropColumn(['photo_caption', 'photo_credit']);
        });
    }
};
