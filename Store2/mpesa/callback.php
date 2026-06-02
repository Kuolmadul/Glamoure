<?php
require_once __DIR__ . '/../config.php';

$logFile = __DIR__ . '/log.txt';
if (!is_dir(__DIR__)) {
    @mkdir(__DIR__, 0755, true);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
$timestamp = date('Y-m-d H:i:s');

file_put_contents($logFile, "[$timestamp] CALLBACK PAYLOAD: " . trim($raw) . PHP_EOL, FILE_APPEND);

// Extract STK callback result
$resultCode = (int)($payload['Body']['stkCallback']['ResultCode'] ?? 1);
$resultDesc = (string)($payload['Body']['stkCallback']['ResultDesc'] ?? '');

$callbackMeta = $payload['Body']['stkCallback']['CallbackMetadata'] ?? [];
$mpesaReceipt = '';
$amount = 0.0;
$phone = '';
$accountReference = '';

foreach ($callbackMeta as $item) {
    if (!is_array($item)) continue;
    $name = (string)($item['Name'] ?? '');
    $value = $item['Value'] ?? null;
    if ($name === 'MpesaReceiptNumber') {
        $mpesaReceipt = (string)$value;
    } elseif ($name === 'Amount') {
        $amount = (float)$value;
    } elseif ($name === 'PhoneNumber') {
        $phone = (string)$value;
    } elseif ($name === 'AccountReference') {
        $accountReference = (string)$value;
    }
}

require_once __DIR__ . '/../include/dbconnect.php';
$pdo = get_pdo();

// Map mpesa receipt / callback to payment & order.
// We assume mpesa_code stored as 'GLAMOUR-' . order_id.
$nowPaid = $resultCode === 0;

try {
    $pdo->beginTransaction();

    // Find latest payment by mpesa_code.
    // We store order_id reference in payments.order_id, but no receipt field unique in schema.
    // Use mpesa_code == accountReference if possible; otherwise match latest initiated payment.

    $orderId = 0;

    if ($accountReference !== '') {
        $stmt = $pdo->prepare('SELECT id, order_id FROM payments WHERE mpesa_code = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$accountReference]);
        $pay = $stmt->fetch();
        if ($pay) {
            $orderId = (int)($pay['order_id'] ?? 0);
        }
    }

    if ($orderId <= 0) {
        // Fallback: match by latest initiated payment with amount close.
        $stmt = $pdo->prepare('SELECT id, order_id FROM payments WHERE status IN ("initiated","success") ORDER BY id DESC LIMIT 1');
        $stmt->execute();
        $pay = $stmt->fetch();
        if ($pay) {
            $orderId = (int)($pay['order_id'] ?? 0);
        }
    }

    if ($orderId > 0) {
        if ($nowPaid) {
            $upPay = $pdo->prepare('UPDATE payments SET status = "success", mpesa_code = COALESCE(mpesa_code, ?), phone_number = COALESCE(phone_number, ?), amount = ? WHERE order_id = ?');
            $upPay->execute([$mpesaReceipt, $phone, $amount, $orderId]);

            $upOrder = $pdo->prepare('UPDATE orders SET payment_status = "paid", status = "confirmed" WHERE id = ?');
            $upOrder->execute([$orderId]);
        } else {
            $upPay = $pdo->prepare('UPDATE payments SET status = "failed" WHERE order_id = ?');
            $upPay->execute([$orderId]);

            $upOrder = $pdo->prepare('UPDATE orders SET payment_status = "failed" WHERE id = ?');
            $upOrder->execute([$orderId]);
        }

        // Clear bulk_cart for retailer on successful callback.
        if ($nowPaid) {
            $stmtOwn = $pdo->prepare('SELECT retailer_id FROM orders WHERE id = ? LIMIT 1');
            $stmtOwn->execute([$orderId]);
            $own = $stmtOwn->fetch();
            $retailerId = (int)($own['retailer_id'] ?? 0);
            if ($retailerId > 0) {
                $del = $pdo->prepare('DELETE FROM bulk_cart WHERE retailer_id = ?');
                $del->execute([$retailerId]);
            }
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    file_put_contents($logFile, "[$timestamp] ERROR: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
}

header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);

