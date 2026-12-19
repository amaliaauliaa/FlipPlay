<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Database hanya menyimpan path file (mis. posters/abc.jpg), filenya ada di storage
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('poster_path')->nullable()->after('creator');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('poster_path');
        });
    }
};
