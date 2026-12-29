<?php

declare(strict_types=1);

// Router for PHP's built-in server: records the request, answers any update.

if ($_SERVER['REQUEST_URI'] !== '/ready') {
    file_put_contents((string) getenv('ASHER_TEST_LOG'), json_encode([
        'method' => $_SERVER['REQUEST_METHOD'],
        'path' => $_SERVER['REQUEST_URI'],
        'idempotency_key' => $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null,
        'body' => json_decode((string) file_get_contents('php://input'), true),
    ]));
}

header('Content-Type: application/json');
echo json_encode([
    'status' => true,
    'message' => 'ok',
    'customer' => [
        'id' => 7, 'email' => 'ada@example.com', 'total_spent' => 0, 'transaction_count' => 0,
        'created_at' => '2026-01-01T00:00:00Z',
    ],
    'payment_link' => [
        'id' => 9, 'title' => 'Hoodie', 'slug' => 's', 'currency' => 'NGN', 'payment_count' => 0,
        'total_collected' => 0, 'is_active' => true, 'is_fixed_amount' => true,
        'is_single_use' => false, 'is_recurring' => false, 'source' => 'dashboard', 'created_at' => '2026-01-01T00:00:00Z',
    ],
]);
