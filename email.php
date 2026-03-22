<?php
/**
 * Email Service using SMTP
 */

require_once __DIR__ . '/config.php';

/**
 * Send email via SMTP with SSL
 */
function sendEmail($to, $subject, $htmlBody) {
    // Use PHP's mail function with proper headers
    // For production on IONOS, this should work with their SMTP
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . SENDER_NAME . ' <' . SENDER_EMAIL . '>',
        'Reply-To: ' . SENDER_EMAIL,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Try using IONOS SMTP via fsockopen for SSL
    return sendSMTPEmail($to, $subject, $htmlBody);
}

/**
 * Send email via SMTP with SSL/TLS
 */
function sendSMTPEmail($to, $subject, $body) {
    $host = 'ssl://' . SMTP_HOST;
    $port = SMTP_PORT;
    $username = SMTP_USER;
    $password = SMTP_PASS;
    $from = SENDER_EMAIL;
    $fromName = SENDER_NAME;
    
    // Build email headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $fromName <$from>\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "Subject: $subject\r\n";
    
    // Connect to SMTP server
    $socket = @fsockopen($host, $port, $errno, $errstr, 30);
    
    if (!$socket) {
        error_log("SMTP Connection failed: $errstr ($errno)");
        return false;
    }
    
    // Read greeting
    $response = fgets($socket, 515);
    
    // EHLO
    fputs($socket, "EHLO " . SMTP_HOST . "\r\n");
    $response = fgets($socket, 515);
    while (substr($response, 3, 1) == '-') {
        $response = fgets($socket, 515);
    }
    
    // AUTH LOGIN
    fputs($socket, "AUTH LOGIN\r\n");
    $response = fgets($socket, 515);
    
    // Username
    fputs($socket, base64_encode($username) . "\r\n");
    $response = fgets($socket, 515);
    
    // Password
    fputs($socket, base64_encode($password) . "\r\n");
    $response = fgets($socket, 515);
    
    if (substr($response, 0, 3) != '235') {
        error_log("SMTP Auth failed: $response");
        fclose($socket);
        return false;
    }
    
    // MAIL FROM
    fputs($socket, "MAIL FROM:<$from>\r\n");
    $response = fgets($socket, 515);
    
    // RCPT TO
    fputs($socket, "RCPT TO:<$to>\r\n");
    $response = fgets($socket, 515);
    
    // DATA
    fputs($socket, "DATA\r\n");
    $response = fgets($socket, 515);
    
    // Send email content
    $message = "To: $to\r\n";
    $message .= "From: $fromName <$from>\r\n";
    $message .= "Subject: $subject\r\n";
    $message .= "MIME-Version: 1.0\r\n";
    $message .= "Content-type: text/html; charset=UTF-8\r\n";
    $message .= "\r\n";
    $message .= $body;
    $message .= "\r\n.\r\n";
    
    fputs($socket, $message);
    $response = fgets($socket, 515);
    
    // QUIT
    fputs($socket, "QUIT\r\n");
    fclose($socket);
    
    return substr($response, 0, 3) == '250';
}

/**
 * Send admin verification email
 */
function sendAdminVerificationEmail($order) {
    $verificationUrl = SITE_URL . "/verify.html?token=" . $order['verification_token'];
    
    $productName = $order['product_type'] === 'configured' 
        ? 'EA Gold Trading (With Configuration)' 
        : 'EA Gold Trading (Without Configuration)';
    
    $subject = "New Order #{$order['id']} - Payment Verification Required";
    
    $body = '
    <html>
    <body style="font-family: Montserrat, Arial, sans-serif; background-color: #050505; color: #ffffff; padding: 40px;">
        <div style="max-width: 600px; margin: 0 auto; background-color: #0F0F0F; border: 1px solid rgba(255, 215, 0, 0.2); border-radius: 8px; padding: 40px;">
            <h1 style="color: #FFD700; margin-bottom: 30px;">New Order Received</h1>
            
            <div style="background-color: rgba(255, 215, 0, 0.1); border-left: 4px solid #FFD700; padding: 20px; margin-bottom: 30px;">
                <p style="margin: 0;"><strong>Order ID:</strong> ' . substr($order['id'], 0, 8) . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Customer Email:</strong> ' . htmlspecialchars($order['email']) . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Product:</strong> ' . $productName . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Amount:</strong> $' . $order['amount'] . ' USD</p>
                <p style="margin: 10px 0 0 0;"><strong>Payment Method:</strong> ' . $order['payment_method'] . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Date:</strong> ' . $order['created_at'] . '</p>
            </div>
            
            <p style="color: #A3A3A3; margin-bottom: 20px;">Please verify that you have received the payment, then click the button below:</p>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="' . $verificationUrl . '" style="display: inline-block; background-color: #FFD700; color: #000000; padding: 15px 40px; text-decoration: none; font-weight: bold; border-radius: 4px;">
                    Verify Payment
                </a>
            </div>
            
            <p style="color: #666; font-size: 12px; margin-top: 30px;">This is a one-time verification link. It will expire after use.</p>
        </div>
    </body>
    </html>';
    
    return sendEmail(ADMIN_EMAIL, $subject, $body);
}

/**
 * Send order confirmation email to customer
 */
function sendOrderConfirmationEmail($order) {
    $downloadUrl = SITE_URL . "/download.html?token=" . $order['download_token'];
    
    $productName = $order['product_type'] === 'configured' 
        ? 'EA Gold Trading (With Configuration)' 
        : 'EA Gold Trading (Without Configuration)';
    
    $subject = "Order Confirmed - " . $productName;
    
    $body = '
    <html>
    <body style="font-family: Montserrat, Arial, sans-serif; background-color: #050505; color: #ffffff; padding: 40px;">
        <div style="max-width: 600px; margin: 0 auto; background-color: #0F0F0F; border: 1px solid rgba(255, 215, 0, 0.2); border-radius: 8px; padding: 40px;">
            <h1 style="color: #FFD700; margin-bottom: 30px;">Order Confirmed!</h1>
            
            <p style="color: #ffffff; font-size: 18px;">Thank you for your purchase!</p>
            
            <div style="background-color: rgba(255, 215, 0, 0.1); border-left: 4px solid #FFD700; padding: 20px; margin: 30px 0;">
                <p style="margin: 0;"><strong>Order ID:</strong> ' . substr($order['id'], 0, 8) . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Product:</strong> ' . $productName . '</p>
                <p style="margin: 10px 0 0 0;"><strong>Amount Paid:</strong> $' . $order['amount'] . ' USD</p>
            </div>
            
            <p style="color: #A3A3A3; margin-bottom: 20px;">Your payment has been verified. Click the button below to download your EA:</p>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="' . $downloadUrl . '" style="display: inline-block; background-color: #FFD700; color: #000000; padding: 15px 40px; text-decoration: none; font-weight: bold; border-radius: 4px;">
                    Download EA Gold Trading
                </a>
            </div>
            
            <div style="background-color: rgba(255, 0, 0, 0.1); border: 1px solid rgba(255, 0, 0, 0.3); border-radius: 4px; padding: 15px; margin-top: 30px;">
                <p style="color: #ff6b6b; margin: 0; font-size: 14px;">
                    <strong>Important:</strong> This is a ONE-TIME download link. It will expire after use.
                </p>
            </div>
            
            <p style="color: #666; font-size: 12px; margin-top: 30px;">
                If you have any questions, contact us at info@eagoldtrading.ca
            </p>
        </div>
    </body>
    </html>';
    
    return sendEmail($order['email'], $subject, $body);
}
