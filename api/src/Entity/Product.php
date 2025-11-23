<?php

namespace App\Entity;

class Product
{
    public ?int $id = null;
    public string $name = '';
    public ?string $description = null;
    public float $price = 0.0;
    public int $stock = 0;
    public ?string $category = null;

    public function __construct(array $data = [])
    {
        if (isset($data['id'])) $this->id = (int)$data['id'];
        if (isset($data['name'])) $this->name = (string)$data['name'];
        if (isset($data['description'])) $this->description = $data['description'] ?? null;
        if (isset($data['price'])) $this->price = (float)$data['price'];
        if (isset($data['stock'])) $this->stock = (int)$data['stock'];
        if (isset($data['category'])) $this->category = (string)$data['category'];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'stock' => $this->stock,
            'category' => $this->category,
        ];
    }
}
