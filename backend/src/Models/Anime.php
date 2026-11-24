<?php

declare(strict_types=1);

namespace FlipPlay\Models;

class Anime extends Media
{
    private int $episodes;
    private string $studio;

    public function __construct(
        int $id,
        string $title,
        array $genres,
        float $score,
        int $episodes,
        string $studio
    ) {
        parent::__construct($id, $title, $genres, $score);
        $this->episodes = $episodes;
        $this->studio = $studio;
    }

    public function getType(): string
    {
        return "Anime";
    }

    public function getTotalUnits(): int
    {
        return $this->episodes;
    }

    public function getUnitName(): string
    {
        return "episodes";
    }

    public function getActionVerb(): string
    {
        return "Watch";
    }

    public function getDetails(): string
    {
        return parent::getDetails() . PHP_EOL . "Studio : {$this->studio}";
    }
}