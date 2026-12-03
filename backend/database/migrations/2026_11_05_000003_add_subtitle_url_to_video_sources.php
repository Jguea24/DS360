<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_sources', function (Blueprint $table) {
            $table->text('subtitle_url')->nullable()->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('video_sources', function (Blueprint $table) {
            $table->dropColumn('subtitle_url');
        });
    }
};
