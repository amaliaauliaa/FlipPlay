<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'FlipPlay\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use FlipPlay\Models\Anime;
use FlipPlay\Models\Drama;
use FlipPlay\Models\LightNovel;
use FlipPlay\Models\Manga;
use FlipPlay\Models\Media;
use FlipPlay\Models\User;
use FlipPlay\Services\Library;

function ask(string $prompt): string
{
    echo $prompt;
    $line = fgets(STDIN);

    if ($line === false) { 
        echo PHP_EOL . "Input berakhir. Sampai jumpa!" . PHP_EOL;
        exit(0);
    }

    return trim($line);
}

function askInt(string $prompt, int $min, int $max): int
{
    while (true) {
        $input = ask($prompt);

        if (ctype_digit($input) && (int) $input >= $min && (int) $input <= $max) {
            return (int) $input;
        }

        echo "  Input tidak valid. Masukkan angka {$min} sampai {$max}." . PHP_EOL;
    }
}

function title(string $text): void
{
    echo PHP_EOL . str_repeat("=", 70) . PHP_EOL;
    echo "  " . strtoupper($text) . PHP_EOL;
    echo str_repeat("=", 70) . PHP_EOL;
}

/** @param Media[] $list */
function printList(array $list): void
{
    if ($list === []) {
        echo "  (tidak ada hasil)" . PHP_EOL;
        return;
    }

    foreach ($list as $media) {
        echo "  " . $media->getSummary() . PHP_EOL;
    }
}

function printMenu(User $user): void
{
    title("FlipPlay - Menu utama (user: {$user->getName()})");
    echo "  1. Tambah media ke library" . PHP_EOL;
    echo "  2. Tampilkan daftar media" . PHP_EOL;
    echo "  3. Cari media berdasarkan judul" . PHP_EOL;
    echo "  4. Lihat detail media" . PHP_EOL;
    echo "  5. Tampilkan koleksi saya" . PHP_EOL;
    echo "  6. Tambah media ke koleksi saya" . PHP_EOL;
    echo "  7. Update progress koleksi" . PHP_EOL;
    echo "  0. Keluar" . PHP_EOL;
}

function addMediaMenu(Library $library): void
{
    title("Tambah media ke library");
    echo "  1. Anime" . PHP_EOL;
    echo "  2. Drama" . PHP_EOL;
    echo "  3. Manga" . PHP_EOL;
    echo "  4. Light Novel" . PHP_EOL;
    $type = askInt("Pilih tipe (1-4): ", 1, 4);

    $mediaTitle = ask("Judul: ");
    if ($mediaTitle === "") {
        echo "  Judul tidak boleh kosong. Dibatalkan." . PHP_EOL;
        return;
    }

    $genreInput = ask("Genre (pisahkan dengan koma, mis. Action, Drama): ");
    $genres = array_values(array_filter(
        array_map('trim', explode(",", $genreInput)),
        fn (string $g): bool => $g !== ""
    ));

    $scoreInput = ask("Score (0-10): ");
    if (!is_numeric($scoreInput)) {
        echo "  Score harus berupa angka. Dibatalkan." . PHP_EOL;
        return;
    }
    $score = (float) $scoreInput;

    $unitLabel = match ($type) {
        1, 2 => "Jumlah episode",
        3 => "Jumlah chapter",
        default => "Jumlah volume",
    };
    $units = askInt("{$unitLabel}: ", 1, 100000);

    $extraLabel = match ($type) {
        1 => "Studio",
        2 => "Negara",
        default => "Penulis",
    };
    $extra = ask("{$extraLabel}: ");

    $id = $library->getNextId();

    try {
        $media = match ($type) {
            1 => new Anime($id, $mediaTitle, $genres, $score, $units, $extra),
            2 => new Drama($id, $mediaTitle, $genres, $score, $units, $extra),
            3 => new Manga($id, $mediaTitle, $genres, $score, $units, $extra),
            default => new LightNovel($id, $mediaTitle, $genres, $score, $units, $extra),
        };
    } catch (InvalidArgumentException $e) {
        echo "  Gagal: " . $e->getMessage() . PHP_EOL;
        return;
    }

    if ($library->addMedia($media)) {
        echo "  [OK] '{$media->getTitle()}' ditambahkan dengan ID {$media->getId()}." . PHP_EOL;
    } else {
        echo "  [GAGAL] ID sudah dipakai." . PHP_EOL;
    }
}

function listMenu(Library $library): void
{
    title("Daftar media tersedia (" . $library->count() . " judul)");
    printList($library->getAll());
}

function searchMenu(Library $library): void
{
    title("Cari media berdasarkan judul");
    $keyword = ask("Kata kunci judul: ");

    if ($keyword === "") {
        echo "  Kata kunci kosong. Dibatalkan." . PHP_EOL;
        return;
    }

    echo "Hasil untuk '{$keyword}':" . PHP_EOL;
    printList($library->searchByTitle($keyword));
}

function detailMenu(Library $library): void
{
    title("Detail media");
    printList($library->getAll());
    $id = askInt("Masukkan ID media: ", 1, PHP_INT_MAX);

    $media = $library->findById($id);
    if ($media === null) {
        echo "  Media dengan ID {$id} tidak ditemukan." . PHP_EOL;
        return;
    }

    echo PHP_EOL . $media->getDetails() . PHP_EOL;
}

function collectionMenu(User $user): void
{
    title("Koleksi {$user->getName()} ({$user->getCollectionCount()} judul)");
    echo $user->getCollectionSummary() . PHP_EOL;
}

function addToCollectionMenu(Library $library, User $user): void
{
    title("Tambah media ke koleksi saya");
    printList($library->getAll());
    $id = askInt("Masukkan ID media: ", 1, PHP_INT_MAX);

    $media = $library->findById($id);
    if ($media === null) {
        echo "  Media dengan ID {$id} tidak ditemukan." . PHP_EOL;
        return;
    }

    if ($user->addToCollection($media)) {
        echo "  [OK] '{$media->getTitle()}' masuk ke koleksi. {$media->getActionVerb()} sekarang!" . PHP_EOL;
    } else {
        echo "  '{$media->getTitle()}' sudah ada di koleksi kamu." . PHP_EOL;
    }
}

function updateProgressMenu(Library $library, User $user): void
{
    title("Update progress");

    if ($user->getCollectionCount() === 0) {
        echo "  Koleksi masih kosong. Tambah media ke koleksi dulu (menu 6)." . PHP_EOL;
        return;
    }

    echo $user->getCollectionSummary() . PHP_EOL;
    $id = askInt("Masukkan ID media: ", 1, PHP_INT_MAX);

    $media = $library->findById($id);
    if ($media === null || !$user->isInCollection($id)) {
        echo "  Media itu tidak ada di koleksi kamu." . PHP_EOL;
        return;
    }

    $progress = askInt(
        "Progress terakhir ({$media->getUnitName()}, total {$media->getTotalUnits()}): ",
        0,
        $media->getTotalUnits()
    );

    $user->updateProgress($id, $progress);
    echo "  [OK] Progress '{$media->getTitle()}' diperbarui." . PHP_EOL;
}


$library = new Library("FlipPlay Catalog");

$seed = [
    new Anime(1, "Attack on Titan", ["Action", "Drama", "Fantasy"], 9.0, 87, "WIT Studio / MAPPA"),
    new Anime(2, "Monster", ["Mystery", "Psychological", "Thriller"], 8.9, 74, "Madhouse"),
    new Anime(3, "Frieren: Beyond Journey's End", ["Adventure", "Fantasy", "Drama"], 9.3, 28, "Madhouse"),
    new Drama(4, "Squid Game", ["Thriller", "Drama"], 8.0, 9, "South Korea"),
    new Drama(5, "Crash Landing on You", ["Romance", "Drama"], 8.7, 16, "South Korea"),
    new Manga(6, "Uzumaki", ["Horror", "Psychological"], 8.8, 20, "Junji Ito"),
    new Manga(7, "Monster", ["Mystery", "Thriller"], 9.1, 162, "Naoki Urasawa"),
    new LightNovel(8, "Sword Art Online", ["Action", "Adventure", "Fantasy"], 7.6, 27, "Reki Kawahara"),
    new LightNovel(9, "Overlord", ["Fantasy", "Adventure"], 8.0, 17, "Kugane Maruyama"),
];

foreach ($seed as $media) {
    $library->addMedia($media);
}


title("Selamat datang di FlipPlay");
$name = ask("Nama kamu (Enter = Guest): ");
$name = $name === "" ? "Guest" : $name;
$user = new User($name, strtolower(str_replace(" ", "", $name)) . "@email.com");

$running = true;
while ($running) {
    printMenu($user);
    $choice = askInt("Pilih menu (0-7): ", 0, 7);

    match ($choice) {
        1 => addMediaMenu($library),
        2 => listMenu($library),
        3 => searchMenu($library),
        4 => detailMenu($library),
        5 => collectionMenu($user),
        6 => addToCollectionMenu($library, $user),
        7 => updateProgressMenu($library, $user),
        0 => $running = false,
        default => null,
    };
}

echo PHP_EOL . "Sampai jumpa, {$user->getName()}!" . PHP_EOL;