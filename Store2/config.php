<?php
if (!defined('BASE_URL')) {
    // Change this to your local XAMPP URL when testing locally
    // For ngrok: define('BASE_URL', 'https://camera-carried-drinking.ngrok-free.dev/Store2');
    define('BASE_URL', '/Store2');
}

// NOTE: Session lifetime settings are now configured in include/helpers.php
// BEFORE session_start() is called, which is the correct order.
// Do NOT call session_start() here — helpers.php handles it.

if (!defined('ADMIN_EMAIL')) {
    define('ADMIN_EMAIL', 'admin@glamourstore.com');
}
if (!defined('PLATFORM_NAME')) {
    define('PLATFORM_NAME', 'GlamourStore');
}

// M-Pesa credentials
define('MPESA_CONSUMER_KEY', '8xZ19zhMFRkuWvVz3KD9QLGtDg1GMaRXzBnF3nnfx2SA4KMb');
define('MPESA_CONSUMER_SECRET', 'v4y4OpfSsWZzJzwOLATdZDspzaIE38iwR9RjzcAiAfDh6YLOQIcF6g5Et7aie1Aa');
define('MPESA_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_ENV', 'sandbox');
define('MPESA_CALLBACK_URL', 'https://camera-carried-drinking.ngrok-free.dev/Store2/mpesa/callback.php');
