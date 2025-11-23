<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/cart', name: 'api_cart_')]
class CartController
{
    private string $cartFile;
    private string $productsFile;
    private string $ordersFile;

    public function __construct()
    {
        $base = __DIR__ . '/../../var/';
        if (!file_exists($base)) {
            @mkdir($base, 0775, true);
        }
        $this->cartFile = $base . 'cart.json';
        $this->productsFile = $base . 'products.json';
        $this->ordersFile = $base . 'orders.json';
        if (!file_exists($this->cartFile)) file_put_contents($this->cartFile, json_encode([]));
        if (!file_exists($this->productsFile)) file_put_contents($this->productsFile, json_encode([]));
        if (!file_exists($this->ordersFile)) file_put_contents($this->ordersFile, json_encode([]));
    }

    private function readJson(string $path): array
    {
        $content = @file_get_contents($path) ?: '[]';
        $items = json_decode($content, true);
        return is_array($items) ? $items : [];
    }

    private function writeJson(string $path, array $data): void
    {
        file_put_contents($path, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    #[Route('', name: 'view', methods: ['GET'])]
    public function view(): JsonResponse
    {
        $cart = $this->readJson($this->cartFile);
        return new JsonResponse($cart);
    }

    #[Route('', name: 'add', methods: ['POST'])]
    public function add(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '{}', true);
        if (!is_array($data) || empty($data['productId']) || empty($data['quantity'])) {
            return new JsonResponse(['message' => 'Invalid payload, require productId and quantity'], Response::HTTP_BAD_REQUEST);
        }
        $productId = (int)$data['productId'];
        $quantity = max(1, (int)$data['quantity']);
        $products = $this->readJson($this->productsFile);
        $found = null;
        foreach ($products as $p) {
            if ((int)($p['id'] ?? 0) === $productId) { $found = $p; break; }
        }
        if (!$found) return new JsonResponse(['message' => 'Product not found'], Response::HTTP_NOT_FOUND);

        $cart = $this->readJson($this->cartFile);
        $exists = false;
        foreach ($cart as &$item) {
            if ((int)($item['productId'] ?? 0) === $productId) { $item['quantity'] += $quantity; $exists = true; break; }
        }
        if (!$exists) {
            $cart[] = ['productId' => $productId, 'quantity' => $quantity];
        }
        $this->writeJson($this->cartFile, $cart);
        return new JsonResponse($cart);
    }

    #[Route('/{productId}', name: 'remove', methods: ['DELETE'])]
    public function remove(int $productId): JsonResponse
    {
        $cart = $this->readJson($this->cartFile);
        $new = array_values(array_filter($cart, fn($it) => (int)($it['productId'] ?? 0) !== $productId));
        $this->writeJson($this->cartFile, $new);
        return new JsonResponse($new);
    }

    #[Route('/clear', name: 'clear', methods: ['POST'])]
    public function clear(): JsonResponse
    {
        $this->writeJson($this->cartFile, []);
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/checkout', name: 'checkout', methods: ['POST'])]
    public function checkout(Request $request): JsonResponse
    {
        $cart = $this->readJson($this->cartFile);
        if (!$cart) return new JsonResponse(['message' => 'Cart empty'], Response::HTTP_BAD_REQUEST);

        $products = $this->readJson($this->productsFile);
        $map = [];
        foreach ($products as $p) $map[(int)$p['id']] = $p;

        $items = [];
        $total = 0.0;
        foreach ($cart as $it) {
            $pid = (int)($it['productId'] ?? 0);
            $qty = (int)($it['quantity'] ?? 0);
            if (!isset($map[$pid])) return new JsonResponse(['message' => "Product $pid not found"], Response::HTTP_BAD_REQUEST);
            $prod = $map[$pid];
            $line = ['product' => $prod, 'quantity' => $qty, 'unitPrice' => $prod['price'] ?? 0.0, 'lineTotal' => ($prod['price'] ?? 0.0) * $qty];
            $items[] = $line;
            $total += $line['lineTotal'];
        }

        $orders = $this->readJson($this->ordersFile);
        $ids = array_map(fn($o) => $o['id'] ?? 0, $orders);
        $next = $ids ? max($ids) + 1 : 1;
        $order = ['id' => $next, 'items' => $items, 'total' => $total, 'createdAt' => (new \DateTimeImmutable())->format(DATE_ATOM)];
        $orders[] = $order;
        $this->writeJson($this->ordersFile, $orders);
        // clear cart
        $this->writeJson($this->cartFile, []);

        return new JsonResponse($order, Response::HTTP_CREATED);
    }

    #[Route('/orders', name: 'orders_list', methods: ['GET'])]
    public function orders(): JsonResponse
    {
        $orders = $this->readJson($this->ordersFile);
        return new JsonResponse($orders);
    }
}
