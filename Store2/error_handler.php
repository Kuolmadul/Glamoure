i<?php
/**
 * includes/error_handler.php
 * Core logic for handling and logging errors/exceptions
 */

/**
 * Logs messages to the custom application log file.
 */
function log_app_message($message) {
    $timestamp = date('Y-m-d H:i:s');
    $entry = "[$timestamp] " . trim($message) . PHP_EOL;
    
    $log_dir = dirname(APP_LOG_PATH);
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    if (!file_put_contents(APP_LOG_PATH, $entry, FILE_APPEND)) {
        error_log("Failed to write to app log: $message");
    }
}

/**
 * Emails the admin when a critical issue occurs.
 */
function email_admin_error($message) {
    // Only send emails in production to avoid spamming during development
    if (ENVIRONMENT !== 'production') return;

    $subject = "[Store2 Alert] Critical Application Error";
    $headers = "From: system@glamourstore.co.ke\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    $body = "A critical error has occurred on the Store2 platform.\n\n";
    $body .= "Error Details:\n$message\n\n";
    $body .= "URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
    $body .= "IP Address: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "\n";
    $body .= "Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A') . "\n";

    @mail(ADMIN_EMAIL, $subject, $body, $headers);
}

/**
 * Handler for standard PHP errors.
 */
function handle_app_error($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) return false;

    $message = "PHP Error ($errno): $errstr in $errfile on line $errline";
    log_app_message($message);

    // Notify admin for severe errors
    if (in_array($errno, [E_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
        email_admin_error($message);
        if (ENVIRONMENT === 'production') {
            die("A serious error occurred. Our team has been notified.");
        }
    }
    
    return false; // Let default handler continue
}

/**
 * Handler for uncaught exceptions.
 */
function handle_app_exception($e) {
    $message = "Uncaught Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine();
    log_app_message($message . "\nTrace:\n" . $e->getTraceAsString());
    email_admin_error($message);

    if (ENVIRONMENT === 'production') {
        http_response_code(500);
        die("An unexpected system error occurred. We are looking into it.");
    } else {
        echo "<h1>Uncaught Exception</h1><p>" . htmlspecialchars($e->getMessage()) . "</p><pre>" . $e->getTraceAsString() . "</pre>";
    }
}

/**
 * Handler for fatal errors during shutdown.
 */
function handle_app_fatal_error() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $message = "FATAL ERROR: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line'];
        log_app_message($message);
        email_admin_error($message);
    }
}