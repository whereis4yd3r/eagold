<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$pdo = new PDO("mysql:host=db5020062320.hosting-data.io;dbname=dbs15466145", "dbu5743475", "Sakpasse2026@");

$input = json_decode(file_get_contents('php://input'), true);

$email = $input['email'] ?? '';
$product_type = $input['product_type'] ?? '';
$payment_method = $input['payment_method'] ?? '';

if (!$email || !$product_type || !$payment_method) {
    echo json_encode(['error' => 'Missing fields']);
    exit;
}

$amount = $product_type === 'configured' ? 700 : 500;
$order_id = bin2hex(random_bytes(16));
$token = bin2hex(random_bytes(32));

$stmt = $pdo->prepare("INSERT INTO orders (id, email, product_type, amount, payment_method, status, verification_token, created_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())");
$stmt->execute([$order_id, $email, $product_type, $amount, $payment_method, $token]);

echo json_encode([
    'success' => true,
    'order_id' => substr($order_id, 0, 8)
]);
