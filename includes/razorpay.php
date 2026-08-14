<?php
/**
 * Minimal Razorpay REST API wrapper (TEST MODE) using cURL.
 * Docs: https://razorpay.com/docs/api/orders/
 */

/**
 * Create a Razorpay Order. Amount must be in the smallest currency unit (paise for INR).
 * Returns decoded JSON response array, or null on failure.
 */
function razorpay_create_order($amountInPaise, $receipt) {
    $url = 'https://api.razorpay.com/v1/orders';
    $payload = json_encode([
        'amount'   => (int)$amountInPaise,
        'currency' => 'INR',
        'receipt'  => $receipt,
        'payment_capture' => 1,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode >= 300) {
        return null;
    }
    return json_decode($response, true);
}

/**
 * Verify the payment signature returned by Razorpay checkout after a successful payment.
 * signature = HMAC_SHA256(order_id + "|" + payment_id, key_secret)
 */
function razorpay_verify_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature) {
    $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($generatedSignature, $razorpaySignature);
}
