<?php

declare(strict_types=1);

namespace FlipPlay\Models;
class User
{
    private string $name;
    private string $email;
    private array $collection = []; 

    public function __construct(string $name, string $email)
    {
        $this->name = $name;
        $this->email = $email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function addToCollection(Media $media): bool
    {
        if ($this->isInCollection($media->getId())) {
            return false;
        }

        $this->collection[$media->getId()] = ['media' => $media, 'progress' => 0];
        return true;
    }

    public function isInCollection(int $mediaId): bool
    {
        return isset($this->collection[$mediaId]);
    }

    public function updateProgress(int $mediaId, int $progress): bool
    {
        if (!$this->isInCollection($mediaId)) {
            return false;
        }

        $media = $this->collection[$mediaId]['media'];
        $this->collection[$mediaId]['progress'] = max(0, min($progress, $media->getTotalUnits()));
        return true;
    }

    public function getCollectionCount(): int
    {
        return count($this->collection);
    }

    public function getCollectionSummary(): string
    {
        if ($this->collection === []) {
            return "  (koleksi masih kosong)";
        }

        $lines = [];
        foreach ($this->collection as $entry) {
            /** @var Media $media */
            $media = $entry['media'];
            $progress = $entry['progress'];
            $total = $media->getTotalUnits();
            $percent = $total > 0 ? (int) round($progress / $total * 100) : 0;

            $lines[] = sprintf(
                "  - %-30s %-12s %d/%d %s (%d%%)",
                $media->getTitle(),
                $media->getType(),
                $progress,
                $total,
                $media->getUnitName(),
                $percent
            );
        }

        return implode(PHP_EOL, $lines);
    }
}