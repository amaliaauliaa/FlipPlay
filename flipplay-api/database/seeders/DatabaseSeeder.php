<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MediaSeeder::class);

        $budi = User::factory()->create(['name' => 'Budi', 'email' => 'budi@email.com']);
        User::factory()->create(['name' => 'Siti', 'email' => 'siti@email.com']);

        // Koleksi awal Budi (user 1), Siti (user 2) dibiarkan kosong untuk dites
        $frieren = Media::where('type', 'anime')->where('title', 'like', 'Frieren%')->first();
        $monsterManga = Media::where('type', 'manga')->where('title', 'Monster')->first();

        $budi->media()->attach([
            $frieren->id => ['progress' => 12],
            $monsterManga->id => ['progress' => 80],
        ]);
    }
}
