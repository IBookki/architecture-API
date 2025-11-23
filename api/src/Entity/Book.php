<?php

namespace App\Entity;

class Book
{
    public ?int $id = null;
    public string $title = '';
    public string $author = '';
    public ?string $description = null;
    public ?\DateTimeImmutable $publishedAt = null;

    public function __construct(array $data = [])
    {
        if (isset($data['id'])) $this->id = (int)$data['id'];
        if (isset($data['title'])) $this->title = (string)$data['title'];
        if (isset($data['author'])) $this->author = (string)$data['author'];
        if (isset($data['description'])) $this->description = $data['description'] ?? null;
        if (!empty($data['publishedAt'])) {
            $this->publishedAt = new \DateTimeImmutable($data['publishedAt']);
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'description' => $this->description,
            'publishedAt' => $this->publishedAt?->format(DATE_ATOM),
        ];
    }
}
