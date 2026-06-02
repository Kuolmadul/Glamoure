<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/authcheck.php';

if (current_role() !== 'retailer') redirect(BASE_URL . '/index.php');

$page_title = 'Bulk Ordering';
require_once __DIR__ . '/include/header.php';
?>
<section class="page">
  <div style="padding-top:18px">
    <h1 style="font-size:clamp(1.6rem,3vw,2rem);font-weight:900;margin-bottom:12px">Bulk Ordering Process</h1>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px" class="grid">
      <div class="card"><h2 style="font-size:1.1rem;font-weight:900;margin-bottom:10px">1) Build Bulk Cart</h2><p style="color:var(--muted);line-height:1.7">Browse the catalogue and add quantities to your bulk cart (retailer login required).</p></div>
      <div class="card"><h2 style="font-size:1.1rem;font-weight:900;margin-bottom:10px">2) Checkout via M-Pesa</h2><p style="color:var(--muted);line-height:1.7">Enter your M-Pesa phone number and pay using STK push. Payment updates are handled by the callback.</p></div>
      <div class="card"><h2 style="font-size:1.1rem;font-weight:900;margin-bottom:10px">3) Order Confirmation</h2><p style="color:var(--muted);line-height:1.7">On successful callback, orders become confirmed and your bulk cart is cleared.</p></div>
    </div>

    <div style="margin-top:18px" class="card">
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/products.php" style="flex:1">Add Products</a>
        <a class="btn" href="<?= html(BASE_URL) ?>/cart/bulk.php" style="flex:1">Go to Bulk Cart</a>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>

