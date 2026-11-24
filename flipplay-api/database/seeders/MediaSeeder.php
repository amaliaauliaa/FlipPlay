<?php

namespace Database\Seeders;

use App\Models\Media;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['title' => 'Attack on Titan', 'type' => 'anime', 'genres' => ['Action', 'Drama', 'Fantasy'], 'score' => 9.0, 'total_units' => 87, 'creator' => 'WIT Studio / MAPPA'],
            ['title' => 'Monster', 'type' => 'anime', 'genres' => ['Mystery', 'Psychological', 'Thriller'], 'score' => 8.9, 'total_units' => 74, 'creator' => 'Madhouse'],
            ['title' => "Frieren: Beyond Journey's End", 'type' => 'anime', 'genres' => ['Adventure', 'Fantasy', 'Drama'], 'score' => 9.3, 'total_units' => 28, 'creator' => 'Madhouse'],
            ['title' => 'Squid Game', 'type' => 'drama', 'genres' => ['Thriller', 'Drama'], 'score' => 8.0, 'total_units' => 9, 'creator' => 'South Korea'],
            ['title' => 'Crash Landing on You', 'type' => 'drama', 'genres' => ['Romance', 'Drama'], 'score' => 8.7, 'total_units' => 16, 'creator' => 'South Korea'],
            ['title' => 'Uzumaki', 'type' => 'manga', 'genres' => ['Horror', 'Psychological'], 'score' => 8.8, 'total_units' => 20, 'creator' => 'Junji Ito'],
            ['title' => 'Monster', 'type' => 'manga', 'genres' => ['Mystery', 'Thriller'], 'score' => 9.1, 'total_units' => 162, 'creator' => 'Naoki Urasawa'],
            ['title' => 'Sword Art Online', 'type' => 'novel', 'genres' => ['Action', 'Adventure', 'Fantasy'], 'score' => 7.6, 'total_units' => 27, 'creator' => 'Reki Kawahara'],
            ['title' => 'Overlord', 'type' => 'novel', 'genres' => ['Fantasy', 'Adventure'], 'score' => 8.0, 'total_units' => 17, 'creator' => 'Kugane Maruyama'],
        ];

        foreach ($items as $item) {
            Media::firstOrCreate(Arr::only($item, ['title', 'type']), $item);
        }
    }
}
