<?php
/*
 * M-Pesa STK Push Callback Handler
 * Safaricom sends payment results to this endpoint
 * Must be publicly accessible (use ngrok for local testing)
 */

include 'includes/db.php';

// Read callback data
$callbackData = file_get_contents('php://input');
$data = json_decode($callbackData, true);

// Log callback for debugging
file_put_contents('mpesa_logs/callback_' . date('Y-m-d_H-i-s') . '.json', $callbackData);

if (!$data || !isset($data['Body']['stkCallback'])) {
    http_response_code(400);
    exit;
}

$callback = $data['Body']['stkCallback'];
$resultCode = $callback['ResultCode'];
$checkoutRequestId = $callback['CheckoutRequestID'];
$merchantRequestId = $callback['MerchantRequestID'];

if ($resultCode == 0) {
    // Payment successful - extract details
    $items = $callback['CallbackMetadata']['Item'];
    $amount = 0;
    $mpesaReceiptNumber = '';
    $phone = '';
    $transactionDate = '';
    
    foreach ($items as $item) {
        switch ($item['Name']) {
            case 'Amount':
                $amount = $item['Value'];
                break;
            case 'MpesaReceiptNumber':
                $mpesaReceiptNumber = $item['Value'];
                break;
            case 'PhoneNumber':
                $phone = $item['Value'];
                break;
            case 'TransactionDate':
                $transactionDate = $item['Value'];
                break;
        }
    }
    
    // Update payment record
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = 'completed', 
            mpesa_receipt = ?, 
            mpesa_phone = ?,
            updated_at = NOW() 
        WHERE checkout_request_id = ?
    ");
    $stmt->execute([$mpesaReceiptNumber, $phone, $checkoutRequestId]);
    
    // Update booking status
    $stmt = $pdo->prepare("
        UPDATE bookings 
        SET payment_status = 'paid', status = 'confirmed' 
        WHERE id = (SELECT booking_id FROM payments WHERE checkout_request_id = ?)
    ");
    $stmt->execute([$checkoutRequestId]);
    
} else {
    // Payment failed or cancelled
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET status = 'failed', 
            updated_at = NOW() 
        WHERE checkout_request_id = ?
    ");
    $stmt->execute([$checkoutRequestId]);
}

// Respond to Safaricom
http_response_code(200);
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
?>