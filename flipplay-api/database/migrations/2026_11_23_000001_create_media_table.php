<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('type', ['anime', 'drama', 'manga', 'novel']);
            $table->json('genres')->nullable();
            $table->decimal('score', 3, 1)->nullable();
            $table->unsignedInteger('total_units')->default(0); // episode / chapter / volume
            $table->string('creator')->nullable();              // studio / negara / penulis
            $table->timestamps();

            // judul boleh sama jika tipenya beda (mis. "Monster" anime dan manga)
            $table->unique(['title', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
