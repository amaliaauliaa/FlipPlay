<?php

declare(strict_types=1);

namespace FlipPlay\Models;

class LightNovel extends Media
{
    private int $volumes;
    private string $author;

    public function __construct(
        int $id,
        string $title,
        array $genres,
        float $score,
        int $volumes,
        string $author
    ) {
        parent::__construct($id, $title, $genres, $score);
        $this->volumes = $volumes;
        $this->author = $author;
    }

    public function getType(): string
    {
        return "Light Novel";
    }

    public function getTotalUnits(): int
    {
        return $this->volumes;
    }

    public function getUnitName(): string
    {
        return "volumes";
    }

    public function getActionVerb(): string
    {
        return "Read";
    }

    public function getDetails(): string
    {
        return parent::getDetails() . PHP_EOL . "Author : {$this->author}";
    }
}