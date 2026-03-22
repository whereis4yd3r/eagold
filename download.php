<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$pdo = new PDO("mysql:host=db5020062320.hosting-data.io;dbname=dbs15466145", "dbu5743475", "Sakpasse2026@");
$token = $_GET['token'] ?? '';

if (!$token) {
    echo json_encode(['error' => 'No token']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE download_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['error' => 'Invalid or expired download link']);
        exit;
    }
    
    if ($order['download_used']) {
        echo json_encode(['error' => 'This download link has already been used']);
        exit;
    }
    
    echo json_encode([
        'order_id' => substr($order['id'], 0, 8),
        'product_type' => $order['product_type'],
        'email' => $order['email']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE download_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order || $order['download_used']) {
        echo json_encode(['error' => 'Invalid or expired link']);
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE orders SET download_used = 1, status = 'downloaded', download_token = NULL WHERE id = ?");
    $stmt->execute([$order['id']]);
    
    $filename = $order['product_type'] === 'configured' ? 'EA_Gold_Trading_Configured.zip' : 'EA_Gold_Trading.zip';
    
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'download_url' => '/files/' . $filename
    ]);
    exit;
}
