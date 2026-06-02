<?php
require_once 'include/helpers.php';
require_once 'config.php';
require_login();

$user_id  = current_user_id();
$order_id = intval($_GET['order_id'] ?? 0);
$conn     = get_db_connection();
$success  = false;
$error    = '';

// Fetch order — must belong to this user and be Delivered
$stmt = $conn->prepare("
    SELECT bo.*, s.company_name, s.id AS supplier_id, s.rating AS current_rating
    FROM bulk_orders bo JOIN suppliers s ON bo.supplier_id = s.id
    WHERE bo.id = ? AND bo.user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "<p style='padding:40px;font-family:sans-serif'>Order not found. <a href='" . BASE_URL . "/saved_orders.php'>Go back</a></p>"; exit;
}

// Check if already rated
$chk = $conn->prepare("SELECT id FROM supplier_ratings WHERE user_id = ? AND order_id = ?");
$chk->bind_param("ii", $user_id, $order_id);
$chk->execute();
$already_rated = $chk->get_result()->num_rows > 0;
$chk->close();

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_rated) {
    $rating = intval($_POST['rating'] ?? 0);
    $review = trim($_POST['review'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a star rating (1–5).';
    } else {
        $sid = $order['supplier_id'];
        // Insert rating
        $ins = $conn->prepare("INSERT INTO supplier_ratings (supplier_id, user_id, order_id, rating, review) VALUES (?,?,?,?,?)");
        $ins->bind_param("iiiis", $sid, $user_id, $order_id, $rating, $review);
        $ins->execute();
        $ins->close();

        // Update supplier average rating
        $avg = $conn->query("SELECT AVG(rating) AS avg FROM supplier_ratings WHERE supplier_id = $sid")->fetch_assoc()['avg'];
        $upd = $conn->prepare("UPDATE suppliers SET rating = ? WHERE id = ?");
        $upd->bind_param("di", $avg, $sid);
        $upd->execute();
        $upd->close();

        $success = true;
        $already_rated = true;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rate Supplier – B2B Store</title>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:Arial,sans-serif;background:#f0f2f5;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px}
    .card{background:#fff;border-radius:16px;padding:32px;width:100%;max-width:480px;box-shadow:0 4px 20px rgba(0,0,0,.12)}
    .back{display:inline-block;color:#555;text-decoration:none;font-size:13px;margin-bottom:20px}
    .back:hover{color:#131921}
    .supplier-name{font-size:1.3em;font-weight:700;color:#131921;margin-bottom:4px}
    .order-meta{font-size:13px;color:#888;margin-bottom:24px}
    h2{font-size:1em;font-weight:600;color:#333;margin-bottom:14px}

    /* Star picker */
    .stars-input{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:6px;margin-bottom:20px}
    .stars-input input{display:none}
    .stars-input label{font-size:38px;color:#ddd;cursor:pointer;transition:color .15s;line-height:1}
    .stars-input input:checked ~ label,
    .stars-input label:hover,
    .stars-input label:hover ~ label{color:#FF9900}

    textarea{width:100%;padding:12px;border:1.5px solid #ddd;border-radius:8px;font-size:14px;resize:vertical;min-height:90px;font-family:Arial,sans-serif}
    textarea:focus{outline:none;border-color:#FF9900}
    .btn{width:100%;padding:14px;background:#FF9900;border:none;border-radius:8px;font-size:15px;font-weight:700;color:#131921;cursor:pointer;margin-top:14px}
    .btn:hover{background:#e68900}
    .btn:disabled{background:#ccc;cursor:not-allowed}
    .alert{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px}
    .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
    .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
    .already-rated{text-align:center;padding:16px;background:#fff8ee;border-radius:10px;color:#664d03;font-size:14px;border:1px solid #ffe0a0}
    .stars-display{color:#FF9900;font-size:22px}
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="card">
  <a class="back" href="saved_orders.php">← Back to Orders</a>

  <div class="supplier-name"><i class="fa-solid fa-star" style="color:#f59e0b"></i> Rate <?= htmlspecialchars($order['company_name']) ?></div>
  <div class="order-meta">Order #<?= $order_id ?> · <?= date('d M Y', strtotime($order['created_at'])) ?> · KES <?= number_format($order['total_amount']) ?></div>

  <?php if ($success): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> Thank you! Your review has been submitted.</div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($already_rated && !$success): ?>
    <div class="already-rated"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> You have already rated this order. Thank you for your feedback!</div>
  <?php elseif (!$success): ?>

    <?php if ($order['status'] !== 'Delivered'): ?>
      <div class="already-rated"><i class="fa-solid fa-hourglass-half"></i> You can rate this supplier once the order is marked as <strong>Delivered</strong>.<br>Current status: <strong><?= $order['status'] ?></strong></div>
    <?php else: ?>

    <form method="POST">
      <h2>How would you rate this supplier?</h2>

      <div class="stars-input">
        <?php for ($i = 5; $i >= 1; $i--): ?>
          <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= (isset($_POST['rating']) && $_POST['rating']==$i)?'checked':'' ?>>
          <label for="star<?= $i ?>"><i class="fa-solid fa-star" style="color:#f59e0b"></i></label>
        <?php endfor; ?>
      </div>

      <h2 style="margin-bottom:8px">Write a review <span style="color:#aaa;font-weight:normal">(optional)</span></h2>
      <textarea name="review" placeholder="How was the product quality? Was delivery on time? Would you order again?"><?= htmlspecialchars($_POST['review'] ?? '') ?></textarea>

      <button type="submit" class="btn">Submit Review</button>
    </form>

    <?php endif; ?>
  <?php endif; ?>

  <div style="text-align:center;margin-top:20px">
    <a href="<?= BASE_URL ?>/saved_orders.php" style="color:#3C3489;font-size:13px;text-decoration:none">View all my orders →</a>
  </div>
</div>

</body>
</html>
