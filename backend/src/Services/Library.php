<?php

declare(strict_types=1);

namespace FlipPlay\Services;

use FlipPlay\Models\Media;

class Library
{
    private string $name;
    private array $items = []; 

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addMedia(Media $media): bool
    {
        if (isset($this->items[$media->getId()])) {
            return false; // ID sudah dipakai
        }

        $this->items[$media->getId()] = $media;
        return true;
    }

    /** @return Media[] */
    public function getAll(): array
    {
        return array_values($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getNextId(): int
    {
        return $this->items === [] ? 1 : max(array_keys($this->items)) + 1;
    }

    public function findById(int $id): ?Media
    {
        return $this->items[$id] ?? null;
    }

    /** @return Media[] */
    public function searchByTitle(string $keyword): array
    {
        return array_values(array_filter(
            $this->items,
            fn (Media $m): bool => stripos($m->getTitle(), $keyword) !== false
        ));
    }

    /** @return Media[] */
    public function filterByType(string $type): array
    {
        return array_values(array_filter(
            $this->items,
            fn (Media $m): bool => strcasecmp($m->getType(), $type) === 0
        ));
    }

    /** @return Media[] */
    public function filterByGenre(string $genre): array
    {
        return array_values(array_filter(
            $this->items,
            fn (Media $m): bool => $m->hasGenre($genre)
        ));
    }
}