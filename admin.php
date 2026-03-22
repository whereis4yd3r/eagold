<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$pdo = new PDO("mysql:host=db5020062320.hosting-data.io;dbname=dbs15466145", "dbu5743475", "Sakpasse2026@");

$action = $_GET['action'] ?? '';
$password = $_GET['password'] ?? '';

// Login
if ($action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (($input['password'] ?? '') === 'EAGold2026!') {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid password']);
    }
    exit;
}

// Get orders
if ($action === 'orders' || strpos($_SERVER['REQUEST_URI'], 'admin/orders') !== false) {
    if ($password !== 'EAGold2026!' && $_GET['password'] !== 'EAGold2026!') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($orders);
    exit;
}

// Verify order
if ($action === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $order_id = $input['order_id'] ?? '';
    $status = $input['status'] ?? '';
    
    if (!$order_id || !$status) {
        echo json_encode(['error' => 'Missing data']);
        exit;
    }
    
    if ($status === 'verified') {
        $download_token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("UPDATE orders SET status = 'verified', download_token = ?, verified_at = NOW() WHERE id = ?");
        $stmt->execute([$download_token, $order_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
    }
    
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['message' => 'Admin API']);
