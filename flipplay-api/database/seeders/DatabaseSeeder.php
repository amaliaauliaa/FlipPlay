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

        // Demo accounts are created directly so production seeding does not require Faker.
        $budi = User::firstOrCreate(
            ['email' => 'budi@email.com'],
            ['name' => 'Budi', 'password' => 'password', 'role' => User::ROLE_USER],
        );
        User::firstOrCreate(
            ['email' => 'siti@email.com'],
            ['name' => 'Siti', 'password' => 'password', 'role' => User::ROLE_USER],
        );
        User::firstOrCreate(
            ['email' => 'creator@email.com'],
            ['name' => 'Kreator FlipPlay', 'password' => 'password', 'role' => User::ROLE_CREATOR],
        );

        // Koleksi awal Budi, Siti dan Kreator dibiarkan kosong untuk dites
        $frieren = Media::where('type', 'anime')->where('title', 'like', 'Frieren%')->first();
        $monsterManga = Media::where('type', 'manga')->where('title', 'Monster')->first();

        $budi->media()->syncWithoutDetaching([
            $frieren->id => ['progress' => 12],
            $monsterManga->id => ['progress' => 80],
        ]);
    }
}
