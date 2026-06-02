<?php
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only admins can access this page
require_role('admin');

$conn = get_db_connection();
$page_title = 'Manage Suppliers';

// Handle POST requests for supplier actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $supplier_id = intval($_POST['supplier_id'] ?? 0);

    if ($supplier_id > 0) {
        switch ($action) {
            case 'toggle_verified':
                $current_status = $conn->prepare("SELECT is_verified FROM suppliers WHERE id = ?");
                $current_status->bind_param("i", $supplier_id);
                $current_status->execute();
                $result = $current_status->get_result()->fetch_assoc();
                $current_status->close();

                if ($result) {
                    $new_status = !$result['is_verified'];
                    $stmt = $conn->prepare("UPDATE suppliers SET is_verified = ? WHERE id = ?");
                    $stmt->bind_param("ii", $new_status, $supplier_id);
                    if ($stmt->execute()) {
                        flash('success', 'Supplier verification status updated successfully.');
                    } else {
                        flash('error', 'Failed to update supplier verification status.');
                    }
                    $stmt->close();
                }
                break;

            default:
                flash('error', 'Invalid action.');
                break;
        }
    } else {
        flash('error', 'Invalid supplier ID.');
    }
    header('Location: ' . BASE_URL . '/admin/manage-suppliers.php');
    exit;
}

// Fetch all suppliers
$suppliers = [];
$stmt = $conn->prepare("SELECT * FROM suppliers ORDER BY company_name ASC");
$stmt->execute();
$suppliers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

include '../include/header.php';
?>

<div class="container">
    <div class="page-hero" style="background: #1e3a5f; border-radius: 15px;">
        <h1><i class="fa-solid fa-industry"></i> Supplier Management</h1>
        <p>Oversee all registered suppliers and their verification status.</p>
    </div>

    <?= get_flash() ?>

    <div class="card">
        <h3>All Suppliers (<?= count($suppliers) ?>)</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Company Name</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Location</th>
                    <th>Rating</th>
                    <th>Verified</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($suppliers)): ?>
                    <tr><td colspan="9" style="text-align:center;">No suppliers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($suppliers as $supplier): ?>
                        <tr>
                            <td><?= htmlspecialchars($supplier['id']) ?></td>
                            <td><?= htmlspecialchars($supplier['company_name']) ?></td>
                            <td><?= htmlspecialchars($supplier['contact_person']) ?></td>
                            <td><?= htmlspecialchars($supplier['email']) ?></td>
                            <td><?= htmlspecialchars($supplier['phone']) ?></td>
                            <td><?= htmlspecialchars($supplier['county'] ?: $supplier['address']) ?></td>
                            <td><?= stars($supplier['rating']) ?> (<?= number_format($supplier['rating'], 1) ?>)</td>
                            <td>
                                <form method="POST" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_verified">
                                    <input type="hidden" name="supplier_id" value="<?= $supplier['id'] ?>">
                                    <button type="submit" class="btn-status <?= $supplier['is_verified'] ? 'active' : 'inactive' ?>">
                                        <?= $supplier['is_verified'] ? 'Verified' : 'Unverified' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display:flex; gap:10px;">
                                    <a href="<?= BASE_URL ?>/admin/edit-supplier.php?id=<?= $supplier['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <!-- Add delete functionality if needed -->
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .btn-status {
        padding: 6px 12px;
        border-radius: 15px;
        border: none;
        color: white;
        font-size: 0.85em;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }
    .btn-status.active {
        background-color: #28a745; /* Green */
    }
    .btn-status.active:hover {
        background-color: #218838;
    }
    .btn-status.inactive {
        background-color: #dc3545; /* Red */
    }
    .btn-status.inactive:hover {
        background-color: #c82333;
    }
    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8em;
        border-radius: 5px;
    }
    .btn-outline {
        background: transparent;
        border: 1px solid #1e3a5f;
        color: #1e3a5f;
    }
    .btn-outline:hover {
        background: #1e3a5f;
        color: white;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #e0e0e0;
    }
    th {
        background-color: #f8f9fa;
        font-weight: 600;
        color: #495057;
    }
    tr:hover {
        background-color: #f2f2f2;
    }
    .card {
        background: white;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }
    .card h3 {
        margin-top: 0;
        color: #1e3a5f;
        margin-bottom: 20px;
    }
    .page-hero {
        color: white;
        text-align: center;
        padding: 50px 20px;
        margin-bottom: 30px;
    }
    .page-hero h1 {
        font-size: 2.2em;
        margin-bottom: 8px;
    }
    .page-hero p {
        opacity: 0.9;
        font-size: 1.1em;
    }
</style>

<?php include '../include/footer.php'; // Assuming you have a footer ?>