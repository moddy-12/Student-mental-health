<?php
// mpesa_gateway.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
date_default_timezone_set('Africa/Nairobi');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['initiate_mpesa'])) {
    $phone = filter_var($_POST['phone'], FILTER_SANITIZE_NUMBER_INT);
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_INT) ?: 1;

    if (empty($phone) || strlen($phone) < 12 || !preg_match('/^2547\d{8}$/', $phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid phone number format. Use 2547XXXXXXXX']);
        exit;
    }

    $consumerKey = 'T2Rt3zLgO20r6pTuWDRSThC1YM311NPN';
    $consumerSecret = 'NX6xgyPjQbQ3a1vC';
    $BusinessShortCode = '174379';
    $Passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
    $CallBackURL = 'https://yourdomain.com/includes/mpesa_callback.php'; // replace with your public callback URL

    $Timestamp = date('YmdHis');
    $Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);

    $ch = curl_init('https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
    $token_response = json_decode(curl_exec($ch));
    $token = $token_response->access_token ?? null;
    curl_close($ch);

    if (!$token) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to connect to Safaricom Sandbox.']);
        exit;
    }

    $stk_data = [
        'BusinessShortCode' => $BusinessShortCode,
        'Password' => $Password,
        'Timestamp' => $Timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amount,
        'PartyA' => $phone,
        'PartyB' => $BusinessShortCode,
        'PhoneNumber' => $phone,
        'CallBackURL' => $CallBackURL,
        'AccountReference' => 'StudentMentalHealth',
        'TransactionDesc' => 'Donation via M-Pesa'
    ];

    $ch = curl_init('https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer ' . $token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stk_data));
    $response = json_decode(curl_exec($ch));
    curl_close($ch);

    if (isset($response->ResponseCode) && $response->ResponseCode == '0') {
        echo json_encode(['status' => 'success', 'message' => 'STK Push sent! Check your phone and enter your MPESA PIN.']);
    } else {
        $err_msg = $response->errorMessage ?? $response->errorCode ?? ($response->ResponseDescription ?? 'Failed to initiate STK push.');
        echo json_encode(['status' => 'error', 'message' => 'Safaricom Error: ' . $err_msg]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
}
