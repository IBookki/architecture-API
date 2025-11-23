<?php

namespace App\Controller;

use App\Entity\Product;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/products', name: 'api_products_')]
class ProductController
{
    private string $dataFile;

    public function __construct()
    {
        $this->dataFile = __DIR__ . '/../../var/products.json';
        if (!file_exists(dirname($this->dataFile))) {
            @mkdir(dirname($this->dataFile), 0775, true);
        }
        if (!file_exists($this->dataFile)) {
            file_put_contents($this->dataFile, json_encode([]));
        }
    }

    private function readAll(): array
    {
        $content = @file_get_contents($this->dataFile) ?: '[]';
        $items = json_decode($content, true);
        return is_array($items) ? $items : [];
    }

    private function writeAll(array $items): void
    {
        file_put_contents($this->dataFile, json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $items = $this->readAll();
        return new JsonResponse($items);
    }

    #[Route('/search', name: 'search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $q = (string)$request->query->get('q', '');
        $items = $this->readAll();
        if ($q === '') {
            return new JsonResponse($items);
        }
        $q = mb_strtolower($q);
        $filtered = array_values(array_filter($items, function ($it) use ($q) {
            return mb_stripos($it['name'] ?? '', $q) !== false || mb_stripos($it['category'] ?? '', $q) !== false || mb_stripos($it['description'] ?? '', $q) !== false;
        }));
        return new JsonResponse($filtered);
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $items = $this->readAll();
        foreach ($items as $it) {
            if ((int)($it['id'] ?? 0) === $id) {
                return new JsonResponse($it);
            }
        }
        return new JsonResponse(['message' => 'Not found'], Response::HTTP_NOT_FOUND);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '{}', true);
        if (!is_array($data) || empty($data['name']) || !isset($data['price'])) {
            return new JsonResponse(['message' => 'Invalid payload, require name and price'], Response::HTTP_BAD_REQUEST);
        }
        $items = $this->readAll();
        $ids = array_map(fn($i) => $i['id'] ?? 0, $items);
        $next = $ids ? max($ids) + 1 : 1;
        $product = new Product(array_merge(['id' => $next], $data));
        $items[] = $product->toArray();
        $this->writeAll($items);
        return new JsonResponse($product->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT','PATCH'])]
    public function update(Request $request, int $id): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '{}', true);
        if (!is_array($data)) {
            return new JsonResponse(['message' => 'Invalid payload'], Response::HTTP_BAD_REQUEST);
        }
        $items = $this->readAll();
        $found = false;
        foreach ($items as &$it) {
            if ((int)($it['id'] ?? 0) === $id) {
                $it = array_merge($it, $data);
                $found = true;
                break;
            }
        }
        if (!$found) {
            return new JsonResponse(['message' => 'Not found'], Response::HTTP_NOT_FOUND);
        }
        $this->writeAll($items);
        return new JsonResponse($it);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $items = $this->readAll();
        $new = array_values(array_filter($items, fn($it) => (int)($it['id'] ?? 0) !== $id));
        if (count($new) === count($items)) {
            return new JsonResponse(['message' => 'Not found'], Response::HTTP_NOT_FOUND);
        }
        $this->writeAll($new);
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
