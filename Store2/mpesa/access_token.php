<?php
/**
 * Safaricom Daraja Access Token Generator
 */

$consumer_key = '8xZ19zhMFRkuWvVz3KD9QLGtDg1GMaRXzBnF3nnfx2SA4KMb';
$consumer_secret = 'v4y4OpfSsWZzJzwOLATdZDspzaIE38iwR9RjzcAiAfDh6YLOQIcF6g5Et7aie1Aa';

function generateAccessToken() {
    global $consumer_key, $consumer_secret;
    $credentials = base64_encode($consumer_key . ':' . $consumer_secret);
    $token_url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $ch = curl_init($token_url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Basic ' . $credentials]
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    // curl_close($ch); deprecated PHP 8.5

    if ($error || $http_code !== 200) {
        throw new Exception('Token error: ' . ($error ?: $response) . " (HTTP $http_code)");
    }

    $data = json_decode($response, true);
    if (!isset($data['access_token'])) {
        throw new Exception('No access_token: ' . $response);
    }

    return $data['access_token'];
}

// CLI test
if (php_sapi_name() === 'cli') {
    try {
        echo generateAccessToken() . "\n";
    } catch (Exception $e) {
        echo 'Error: ' . $e->getMessage() . "\n";
    }
}
?>

