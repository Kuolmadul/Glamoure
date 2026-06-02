<?php
require_once '../include/helpers.php';
require_once '../config.php';

require_role('admin');

$conn = get_db_connection();
$sid = intval($_GET['id'] ?? 0);

if ($sid <= 0) {
    header('Location: ' . BASE_URL . '/admin/manage-suppliers.php');
    exit;
}

// Fetch current supplier
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->bind_param("i", $sid);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) {
    flash('error', 'Supplier not found.');
    header('Location: ' . BASE_URL . '/admin/manage-suppliers.php');
    exit;
}

$counties = kenya_counties(); // Helper function for Kenyan counties

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $company_name = trim($_POST['company_name'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $county = trim($_POST['county'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $rating = floatval($_POST['rating'] ?? 0);
    $min_order_value = floatval($_POST['min_order_value'] ?? 0);
    $is_verified = isset($_POST['is_verified']) ? 1 : 0;
    $tier = trim($_POST['tier'] ?? 'bronze');
    $fulfilment_rate = floatval($_POST['fulfilment_rate'] ?? 0);
    $whatsapp = trim($_POST['whatsapp'] ?? '');

    if (empty($company_name) || empty($email) || empty($phone)) {
        flash('error', 'Company Name, Email, and Phone are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Invalid email format.');
    } else {
        $update = $conn->prepare("
            UPDATE suppliers 
            SET company_name=?, contact_person=?, email=?, phone=?, address=?, county=?, description=?, 
                rating=?, min_order_value=?, is_verified=?, tier=?, fulfilment_rate=?, whatsapp=?
            WHERE id=?
        ");
        $update->bind_param(
            "sssssssdsisdsi", 
            $company_name, $contact_person, $email, $phone, $address, $county, $description,
            $rating, $min_order_value, $is_verified, $tier, $fulfilment_rate, $whatsapp, $sid
        );
        
        if ($update->execute()) {
            flash('success', 'Supplier updated successfully.');
            header('Location: ' . BASE_URL . '/admin/manage-suppliers.php');
            exit;
        } else {
            flash('error', 'Update failed: ' . $conn->error);
        }
        $update->close();
    }
    // Reload supplier data in case of error to show current values
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $sid);
    $stmt->execute();
    $supplier = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

include '../include/header.php';
?>

<div class="container">
    <div class="page-hero" style="background: #1e3a5f; border-radius: 15px;">
        <h1><i class="fa-solid fa-pen"></i> Edit Supplier</h1>
        <p>Modifying: <?= htmlspecialchars($supplier['company_name']) ?></p>
    </div>

    <?= get_flash() ?>

    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <form method="POST">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label>Company Name</label>
                <input type="text" name="company_name" value="<?= htmlspecialchars($supplier['company_name']) ?>" required>
            </div>
            
            <div class="grid-2">
                <div class="form-group">
                    <label>Contact Person</label>
                    <input type="text" name="contact_person" value="<?= htmlspecialchars($supplier['contact_person'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($supplier['email']) ?>" required>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($supplier['phone']) ?>" required>
                </div>
                <div class="form-group">
                    <label>WhatsApp (Optional)</label>
                    <input type="text" name="whatsapp" value="<?= htmlspecialchars($supplier['whatsapp'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" value="<?= htmlspecialchars($supplier['address'] ?? '') ?>">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>County</label>
                    <select name="county">
                        <option value="">Select County</option>
                        <?php foreach ($counties as $c): ?>
                            <option value="<?= $c ?>" <?= ($supplier['county'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Rating (1.0 - 5.0)</label>
                    <input type="number" name="rating" step="0.1" min="1" max="5" value="<?= htmlspecialchars($supplier['rating']) ?>">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Min Order Value (KES)</label>
                    <input type="number" name="min_order_value" step="0.01" value="<?= htmlspecialchars($supplier['min_order_value']) ?>">
                </div>
                <div class="form-group">
                    <label>Fulfilment Rate (%)</label>
                    <input type="number" name="fulfilment_rate" step="0.01" min="0" max="100" value="<?= htmlspecialchars($supplier['fulfilment_rate'] ?? '100.00') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="5"><?= htmlspecialchars($supplier['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Tier</label>
                <select name="tier">
                    <?php $tiers = ['bronze', 'silver', 'gold', 'platinum']; ?>
                    <?php foreach ($tiers as $t): ?>
                        <option value="<?= $t ?>" <?= ($supplier['tier'] ?? 'bronze') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                <input type="checkbox" name="is_verified" id="is_verified" <?= $supplier['is_verified'] ? 'checked' : '' ?> style="width:auto;">
                <label for="is_verified" style="margin-bottom:0;">Is Verified?</label>
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary" style="flex: 2;">Save Changes</button>
                <a href="<?= BASE_URL ?>/admin/manage-suppliers.php" class="btn btn-outline" style="flex: 1; text-align: center;">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php $conn->close(); ?>
</body>
</html>