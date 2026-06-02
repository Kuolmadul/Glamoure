<?php
require_once __DIR__ . '/helpers.php';

$page_title = $page_title ?? 'GlamourStore';
$unread_messages = 0;
$unread_notifications = 0;
$_user = null;

if (is_logged_in()) {
    $_user = ['id' => current_user_id(), 'role' => current_role()];
    $pdo_h = get_pdo();
    $unread_messages      = get_unread_message_count($pdo_h, (int)$_user['id']);
    $unread_notifications = get_unread_notification_count($pdo_h, (int)$_user['id']);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0b0b0d">
  <title><?= htmlspecialchars((string)$page_title, ENT_QUOTES, 'UTF-8') ?> — GlamourStore</title>
  <link rel="stylesheet" href="/Store2/assets/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<header class="navbar">
  <div class="navbar-inner">
    <a class="logo" href="/Store2/index.php"><span>Glamour</span>Store</a>

    <!-- Mobile hamburger -->
    <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <nav class="nav-links" id="navLinks">
      <?php if (!$_user): ?>
        <a href="/Store2/about.php">About</a>
        <a href="/Store2/suppliers.php">Suppliers</a>
        <a href="/Store2/auth/login.php" class="nav-cta">Login</a>
        <a href="/Store2/auth/register.php" class="nav-cta gold">Register</a>
      <?php else: ?>
        <?php $role = $_user['role']; ?>
        <?php if ($role === 'admin'): ?>
          <a href="/Store2/admin/dashboard.php" class="nav-cta gold">Dashboard</a>
        <?php elseif ($role === 'supplier'): ?>
          <a href="/Store2/supplier/dashboard.php" class="nav-cta gold">Dashboard</a>
        <?php else: ?>
          <a href="/Store2/products.php">Catalogue</a>
          <a href="/Store2/cart/bulk.php"><i class="fa-solid fa-cart-shopping"></i> Cart</a>
          <a href="/Store2/retailer/dashboard.php" class="nav-cta gold">Dashboard</a>
        <?php endif; ?>

        <a href="/Store2/notifications/index.php" class="icon-link" title="Notifications">
          <i class="fa-solid fa-bell"></i><?php if ($unread_notifications > 0): ?><span class="notif-badge"><?= (int)$unread_notifications ?></span><?php endif; ?>
        </a>
        <a href="/Store2/messaging/inbox.php" class="icon-link" title="Messages">
          <i class="fa-solid fa-comment"></i><?php if ($unread_messages > 0): ?><span class="notif-badge"><?= (int)$unread_messages ?></span><?php endif; ?>
        </a>
        <a href="/Store2/logout.php" class="nav-cta">Logout</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<script>
// Mobile nav toggle
(function(){
  var btn = document.getElementById('navToggle');
  var nav = document.getElementById('navLinks');
  if (!btn || !nav) return;
  btn.addEventListener('click', function(){
    var open = nav.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
  });
  // Close on link click
  nav.querySelectorAll('a').forEach(function(a){
    a.addEventListener('click', function(){ nav.classList.remove('open'); });
  });
  // Close on outside click
  document.addEventListener('click', function(e){
    if (!btn.contains(e.target) && !nav.contains(e.target)) {
      nav.classList.remove('open');
    }
  });
})();
</script>
