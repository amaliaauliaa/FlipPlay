<?php

declare(strict_types=1);

namespace FlipPlay\Models;

class Drama extends Media
{
    private int $episodes;
    private string $country;

    public function __construct(
        int $id,
        string $title,
        array $genres,
        float $score,
        int $episodes,
        string $country
    ) {
        parent::__construct($id, $title, $genres, $score);
        $this->episodes = $episodes;
        $this->country = $country;
    }

    public function getType(): string
    {
        return "Drama";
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
        return parent::getDetails() . PHP_EOL . "Country: {$this->country}";
    }
}