<?php

declare(strict_types=1);

namespace FlipPlay\Models;

use InvalidArgumentException;
abstract class Media
{
    protected int $id;
    protected string $title;
    protected array $genres;
    private float $score; 

    public function __construct(int $id, string $title, array $genres, float $score)
    {
        $this->id = $id;
        $this->title = $title;
        $this->genres = $genres;
        $this->setScore($score);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getGenres(): array
    {
        return $this->genres;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function setScore(float $score): void
    {
        if ($score < 0 || $score > 10) {
            throw new InvalidArgumentException("Score harus di antara 0 dan 10.");
        }
        $this->score = $score;
    }

    abstract public function getType(): string;

    abstract public function getTotalUnits(): int;

    abstract public function getUnitName(): string;

    abstract public function getActionVerb(): string; 


    public function getSummary(): string
    {
        return sprintf(
            "[%02d] %-30s %-12s Score: %.1f | %d %s",
            $this->id,
            $this->title,
            $this->getType(),
            $this->score,
            $this->getTotalUnits(),
            $this->getUnitName()
        );
    }

    public function getDetails(): string
    {
        $lines = [
            "Title  : {$this->title}",
            "Type   : {$this->getType()}",
            "Genres : " . implode(", ", $this->genres),
            "Score  : " . number_format($this->score, 1) . " / 10",
            "Length : {$this->getTotalUnits()} {$this->getUnitName()}",
        ];

        return implode(PHP_EOL, $lines);
    }

    public function hasGenre(string $genre): bool
    {
        foreach ($this->genres as $g) {
            if (strcasecmp($g, $genre) === 0) {
                return true;
            }
        }
        return false;
    }
}