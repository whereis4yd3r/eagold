<?php
/**
 * EA Gold Trading - Orders API with SMTP Email
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Database config
$DB_HOST = 'db5020062320.hosting-data.io';
$DB_NAME = 'dbs15466145';
$DB_USER = 'dbu5743475';
$DB_PASS = 'Sakpasse2026@';

// SMTP config
$SMTP_HOST = 'smtp.ionos.fr';
$SMTP_PORT = 465;
$SMTP_USER = 'info@eagoldtrading.ca';
$SMTP_PASS = 'Sakpasse2026@';

// Other config
$ADMIN_EMAIL = 'caspeur@hotmail.com';
$SITE_URL = 'https://eagoldtrading.ca';

// Connect to database
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// SMTP Email function
function sendSMTPEmail($to, $subject, $body) {
    global $SMTP_HOST, $SMTP_PORT, $SMTP_USER, $SMTP_PASS;
    
    $from = $SMTP_USER;
    $fromName = 'EA Gold Trading';
    
    // Connect with SSL
    $socket = @fsockopen("ssl://" . $SMTP_HOST, $SMTP_PORT, $errno, $errstr, 30);
    
    if (!$socket) {
        error_log("SMTP Connection failed: $errstr ($errno)");
        return false;
    }
    
    // Read greeting
    fgets($socket, 515);
    
    // EHLO
    fputs($socket, "EHLO " . $SMTP_HOST . "\r\n");
    sleep(1);
    while ($line = fgets($socket, 515)) {
        if (substr($line, 3, 1) == ' ') break;
    }
    
    // AUTH LOGIN
    fputs($socket, "AUTH LOGIN\r\n");
    fgets($socket, 515);
    
    // Username (base64)
    fputs($socket, base64_encode($SMTP_USER) . "\r\n");
    fgets($socket, 515);
    
    // Password (base64)
    fputs($socket, base64_encode($SMTP_PASS) . "\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '235') {
        error_log("SMTP Auth failed: $response");
        fclose($socket);
        return false;
    }
    
    // MAIL FROM
    fputs($socket, "MAIL FROM:<$from>\r\n");
    fgets($socket, 515);
    
    // RCPT TO
    fputs($socket, "RCPT TO:<$to>\r\n");
    fgets($socket, 515);
    
    // DATA
    fputs($socket, "DATA\r\n");
    fgets($socket, 515);
    
    // Email content
    $message = "To: $to\r\n";
    $message .= "From: $fromName <$from>\r\n";
    $message .= "Subject: $subject\r\n";
    $message .= "MIME-Version: 1.0\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "\r\n";
    $message .= $body;
    $message .= "\r\n.\r\n";
    
    fputs($socket, $message);
    $response = fgets($socket, 515);
    
    // QUIT
    fputs($socket, "QUIT\r\n");
    fclose($socket);
    
    return (substr($response, 0, 3) == '250');
}

// Generate UUID
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

$uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// CREATE ORDER
if (strpos($uri, '/api/orders') !== false && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $email = $input['email'] ?? '';
    $product_type = $input['product_type'] ?? '';
    $payment_method = $input['payment_method'] ?? '';
    
    if (!$email || !$product_type || !$payment_method) {
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    
    $amount = $product_type === 'configured' ? 700 : 500;
    $order_id = generateUUID();
    $verification_token = generateToken();
    
    // Insert order
    $stmt = $pdo->prepare("INSERT INTO orders (id, email, product_type, amount, payment_method, status, verification_token, created_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())");
    $stmt->execute([$order_id, $email, $product_type, $amount, $payment_method, $verification_token]);
    
    // Send email to admin
    $product_name = $product_type === 'configured' ? 'EA Gold Trading (With Configuration)' : 'EA Gold Trading (Without Configuration)';
    $verify_url = "$SITE_URL/verify.html?token=$verification_token";
    
    $email_body = "
<html>
<body style='font-family: Arial, sans-serif; background-color: #1a1a1a; color: #ffffff; padding: 40px;'>
    <div style='max-width: 600px; margin: 0 auto; background-color: #2a2a2a; padding: 40px; border-radius: 8px;'>
        <h1 style='color: #FFD700;'>New Order Received!</h1>
        <p><strong>Order ID:</strong> " . substr($order_id, 0, 8) . "</p>
        <p><strong>Customer Email:</strong> $email</p>
        <p><strong>Product:</strong> $product_name</p>
        <p><strong>Amount:</strong> \$$amount USD</p>
        <p><strong>Payment Method:</strong> $payment_method</p>
        <br>
        <p>Click the button below to verify the payment:</p>
        <a href='$verify_url' style='display: inline-block; background-color: #FFD700; color: #000; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Verify Payment</a>
    </div>
</body>
</html>";
    
    $emailSent = sendSMTPEmail($ADMIN_EMAIL, "New Order #" . substr($order_id, 0, 8), $email_body);
    
    echo json_encode([
        'success' => true,
        'order_id' => substr($order_id, 0, 8),
        'message' => 'Order placed successfully',
        'email_sent' => $emailSent
    ]);
    exit;
}

// GET VERIFY INFO
if (preg_match('/\/api\/verify\/([a-zA-Z0-9]+)/', $uri, $matches) && $method === 'GET') {
    $token = $matches[1];
    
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

// POST VERIFY (confirm/reject)
if (preg_match('/\/api\/verify\/([a-zA-Z0-9]+)/', $uri, $matches) && $method === 'POST') {
    $token = $matches[1];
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
        $download_token = generateToken();
        $stmt = $pdo->prepare("UPDATE orders SET status = 'verified', download_token = ?, verified_at = NOW(), verification_token = NULL WHERE id = ?");
        $stmt->execute([$download_token, $order['id']]);
        
        // Send confirmation to customer
        $product_name = $order['product_type'] === 'configured' ? 'EA Gold Trading (With Configuration)' : 'EA Gold Trading (Without Configuration)';
        $download_url = "$SITE_URL/download.html?token=$download_token";
        
        $email_body = "
<html>
<body style='font-family: Arial, sans-serif; background-color: #1a1a1a; color: #ffffff; padding: 40px;'>
    <div style='max-width: 600px; margin: 0 auto; background-color: #2a2a2a; padding: 40px; border-radius: 8px;'>
        <h1 style='color: #FFD700;'>Order Confirmed!</h1>
        <p>Thank you for your purchase!</p>
        <p><strong>Order:</strong> #" . substr($order['id'], 0, 8) . "</p>
        <p><strong>Product:</strong> $product_name</p>
        <p><strong>Amount:</strong> \$" . $order['amount'] . " USD</p>
        <br>
        <p>Click below to download your EA:</p>
        <a href='$download_url' style='display: inline-block; background-color: #FFD700; color: #000; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Download EA</a>
        <br><br>
        <p style='color: #ff6b6b;'><strong>Important:</strong> This is a ONE-TIME download link!</p>
    </div>
</body>
</html>";
        
        sendSMTPEmail($order['email'], "Order Confirmed - $product_name", $email_body);
        
        echo json_encode(['success' => true, 'message' => 'Payment verified. Email sent to customer.']);
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'rejected', verification_token = NULL WHERE id = ?");
        $stmt->execute([$order['id']]);
        echo json_encode(['success' => true, 'message' => 'Order rejected.']);
    }
    exit;
}

// GET DOWNLOAD INFO
if (preg_match('/\/api\/download\/([a-zA-Z0-9]+)/', $uri, $matches) && $method === 'GET') {
    $token = $matches[1];
    
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE download_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['error' => 'Invalid or expired download link']);
        exit;
    }
    
    if ($order['download_used']) {
        echo json_encode(['error' => 'Download link already used']);
        exit;
    }
    
    echo json_encode([
        'order_id' => substr($order['id'], 0, 8),
        'product_type' => $order['product_type'],
        'email' => $order['email']
    ]);
    exit;
}

// POST DOWNLOAD (mark as used)
if (preg_match('/\/api\/download\/([a-zA-Z0-9]+)/', $uri, $matches) && $method === 'POST') {
    $token = $matches[1];
    
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE download_token = ?");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order || $order['download_used']) {
        echo json_encode(['error' => 'Invalid or expired download link']);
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

// ADMIN LOGIN
if (strpos($uri, '/api/admin/login') !== false && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (($input['password'] ?? '') === 'EAGold2026!') {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid password']);
    }
    exit;
}

// ADMIN GET ORDERS
if (strpos($uri, '/api/admin/orders') !== false && $method === 'GET') {
    $password = $_GET['password'] ?? '';
    if ($password !== 'EAGold2026!') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($orders);
    exit;
}

// PRODUCTS
if (strpos($uri, '/api/products') !== false) {
    echo '[{"id":"standard","name":"EA Gold Trading","description":"Without Configuration","price":500,"features":["Full EA Robot Access","MT5 Compatible","XAUUSD Trading","Basic Documentation","Email Support"]},{"id":"configured","name":"EA Gold Trading","description":"With Configuration","price":700,"features":["Full EA Robot Access","MT5 Compatible","XAUUSD Trading","Complete Documentation","Personal Configuration Setup","Priority Email Support","1 Month Free Updates"],"recommended":true}]';
    exit;
}

// WALLET ADDRESSES
if (strpos($uri, '/api/wallet') !== false) {
    echo '{"ETH":"0xCd7ba41d45Ae5Bb4D45422661719Ca0813aF50D0","USDT":"0xCd7ba41d45Ae5Bb4D45422661719Ca0813aF50D0"}';
    exit;
}

// DEFAULT
echo json_encode(['message' => 'EA Gold Trading API']);
