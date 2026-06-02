<?php
require_once __DIR__ . '/../config.php';

$consumerKey    = defined('MPESA_CONSUMER_KEY')    ? MPESA_CONSUMER_KEY    : '8xZ19zhMFRkuWvVz3KD9QLGtDg1GMaRXzBnF3nnfx2SA4KMb';
$consumerSecret = defined('MPESA_CONSUMER_SECRET') ? MPESA_CONSUMER_SECRET : 'v4y4OpfSsWZzJzwOLATdZDspzaIE38iwR9RjzcAiAfDh6YLOQIcF6g5Et7aie1Aa';

$endpoint = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

$basic = base64_encode($consumerKey . ':' . $consumerSecret);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $endpoint);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Basic ' . $basic,
    'Content-Type: application/json',
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err      = curl_error($ch);
curl_close($ch);

if ($response === false) {
    http_response_code(500);
    exit('Failed to fetch access token: ' . $err);
}

$data  = json_decode($response, true);
$token = (string)($data['access_token'] ?? '');

if ($httpCode < 200 || $httpCode >= 300 || $token === '') {
    http_response_code(500);
    exit('No access token returned. HTTP ' . $httpCode . ' Response: ' . $response);
}

echo $token;