<?php

declare(strict_types=1);

namespace FlipPlay\Models;

class Manga extends Media
{
    private int $chapters;
    private string $author;

    public function __construct(
        int $id,
        string $title,
        array $genres,
        float $score,
        int $chapters,
        string $author
    ) {
        parent::__construct($id, $title, $genres, $score);
        $this->chapters = $chapters;
        $this->author = $author;
    }

    public function getType(): string
    {
        return "Manga";
    }

    public function getTotalUnits(): int
    {
        return $this->chapters;
    }

    public function getUnitName(): string
    {
        return "chapters";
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