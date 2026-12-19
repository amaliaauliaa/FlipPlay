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

        // Semua akun seed memakai password: password
        $budi = User::factory()->create([
            'name' => 'Budi', 'email' => 'budi@email.com',
            'password' => 'password', 'role' => User::ROLE_USER,
        ]);
        User::factory()->create([
            'name' => 'Siti', 'email' => 'siti@email.com',
            'password' => 'password', 'role' => User::ROLE_USER,
        ]);
        User::factory()->create([
            'name' => 'Kreator FlipPlay', 'email' => 'creator@email.com',
            'password' => 'password', 'role' => User::ROLE_CREATOR,
        ]);

        // Koleksi awal Budi, Siti dan Kreator dibiarkan kosong untuk dites
        $frieren = Media::where('type', 'anime')->where('title', 'like', 'Frieren%')->first();
        $monsterManga = Media::where('type', 'manga')->where('title', 'Monster')->first();

        $budi->media()->attach([
            $frieren->id => ['progress' => 12],
            $monsterManga->id => ['progress' => 80],
        ]);
    }
}
