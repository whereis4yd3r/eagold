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

// SMTP function
function sendEmail($to, $subject, $body) {
    $socket = @fsockopen("ssl://smtp.ionos.fr", 465, $errno, $errstr, 30);
    if (!$socket) return false;
    
    fgets($socket, 515);
    fputs($socket, "EHLO smtp.ionos.fr\r\n");
    sleep(1);
    while ($line = fgets($socket, 515)) { if (substr($line, 3, 1) == ' ') break; }
    
    fputs($socket, "AUTH LOGIN\r\n");
    fgets($socket, 515);
    fputs($socket, base64_encode("info@eagoldtrading.ca") . "\r\n");
    fgets($socket, 515);
    fputs($socket, base64_encode("Sakpasse2026@") . "\r\n");
    $auth = fgets($socket, 515);
    if (substr($auth, 0, 3) != '235') { fclose($socket); return false; }
    
    fputs($socket, "MAIL FROM:<info@eagoldtrading.ca>\r\n");
    fgets($socket, 515);
    fputs($socket, "RCPT TO:<$to>\r\n");
    fgets($socket, 515);
    fputs($socket, "DATA\r\n");
    fgets($socket, 515);
    
    $msg = "To: $to\r\nFrom: EA Gold Trading <info@eagoldtrading.ca>\r\nSubject: $subject\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$body\r\n.\r\n";
    fputs($socket, $msg);
    $result = fgets($socket, 515);
    fputs($socket, "QUIT\r\n");
    fclose($socket);
    
    return (substr($result, 0, 3) == '250');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE verification_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['error' => 'Invalid or expired link']);
        exit;
    }
    
    echo json_encode([
        'order_id' => substr($order['id'], 0, 8),
        'email' => $order['email'],
        'product_type' => $order['product_type'],
        'amount' => (float)$order['amount'],
        'payment_method' => $order['payment_method'],
        'created_at' => $order['created_at']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE verification_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['error' => 'Invalid or expired link']);
        exit;
    }
    
    if ($action === 'received') {
        $download_token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("UPDATE orders SET status = 'verified', download_token = ?, verified_at = NOW(), verification_token = NULL WHERE id = ?");
        $stmt->execute([$download_token, $order['id']]);
        
        $product_name = $order['product_type'] === 'configured' ? 'With Configuration' : 'Without Configuration';
        $download_url = "https://eagoldtrading.ca/download.html?token=$download_token";
        
        $body = "<html><body style='font-family:Arial;background:#1a1a1a;color:#fff;padding:40px;'>
        <div style='max-width:600px;margin:0 auto;background:#2a2a2a;padding:40px;border-radius:8px;'>
        <h1 style='color:#FFD700;'>Order Confirmed!</h1>
        <p>Thank you for your purchase!</p>
        <p><b>Order:</b> #".substr($order['id'],0,8)."</p>
        <p><b>Product:</b> EA Gold Trading ($product_name)</p>
        <p><b>Amount:</b> \$".$order['amount']." USD</p>
        <br><p>Click below to download:</p>
        <a href='$download_url' style='display:inline-block;background:#FFD700;color:#000;padding:15px 30px;text-decoration:none;border-radius:5px;font-weight:bold;'>Download EA</a>
        <br><br><p style='color:#f66;'><b>Important:</b> ONE-TIME download link!</p>
        </div></body></html>";
        
        sendEmail($order['email'], "Order Confirmed - EA Gold Trading", $body);
        echo json_encode(['success' => true, 'message' => 'Payment verified']);
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'rejected', verification_token = NULL WHERE id = ?");
        $stmt->execute([$order['id']]);
        echo json_encode(['success' => true, 'message' => 'Order rejected']);
    }
    exit;
}
