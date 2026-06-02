<?php
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only admins can access this page
require_role('admin');

$conn = get_db_connection();
$page_title = 'Manage Users';

$error = '';
$success = '';

// Handle POST requests for user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);

    if ($user_id > 0) {
        switch ($action) {
            case 'toggle_active':
                $current_status = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
                $current_status->bind_param("i", $user_id);
                $current_status->execute();
                $result = $current_status->get_result()->fetch_assoc();
                $current_status->close();

                if ($result) {
                    $new_status = !$result['is_active'];
                    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                    $stmt->bind_param("ii", $new_status, $user_id);
                    if ($stmt->execute()) {
                        flash('success', 'User status updated successfully.');
                    } else {
                        flash('error', 'Failed to update user status.');
                    }
                    $stmt->close();
                }
                break;

            case 'change_role':
                $new_role = $_POST['new_role'] ?? '';
                if (in_array($new_role, ['admin', 'supplier', 'retailer'])) {
                    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->bind_param("si", $new_role, $user_id);
                    if ($stmt->execute()) {
                        flash('success', 'User role updated successfully.');
                    } else {
                        flash('error', 'Failed to update user role.');
                    }
                    $stmt->close();
                } else {
                    flash('error', 'Invalid role selected.');
                }
                break;

            default:
                flash('error', 'Invalid action.');
                break;
        }
    } else {
        flash('error', 'Invalid user ID.');
    }
    header('Location: ' . BASE_URL . '/admin/manage-users.php');
    exit;
}

// Fetch all users
$users = []; // Initialize users array
$search_query = trim($_GET['search'] ?? '');

$sql = "SELECT id, name, email, role, is_active, created_at FROM users";
$params = [];
$types = "";

if (!empty($search_query)) {
    $sql .= " WHERE name LIKE ? OR email LIKE ?";
    $params[] = '%' . $search_query . '%';
    $params[] = '%' . $search_query . '%';
    $types .= "ss";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

include '../include/header.php';
?>

<div class="container">
    <div class="page-hero" style="background: #1e3a5f; border-radius: 15px;">
        <h1><i class="fa-solid fa-users"></i> User Management</h1>
        <p>View, activate/deactivate, and change roles for all platform users.</p>
    </div>

    <?= get_flash() ?>

    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
            <input type="text" name="search" placeholder="Search users by name or email..." value="<?= htmlspecialchars($search_query) ?>" style="flex: 1; padding: 8px 12px; border: 1px solid #ccc; border-radius: 8px;">
            <button type="submit" class="btn btn-primary" style="padding: 8px 15px;">Search</button>
            <?php if (!empty($search_query)): ?>
                <a href="<?= BASE_URL ?>/admin/manage-users.php" class="btn btn-outline" style="padding: 8px 15px;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h3>All Users (<?= count($users) ?>)</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" style="text-align:center;">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['id']) ?></td>
                            <td><?= htmlspecialchars($user['name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <form method="POST" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="change_role">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <select name="new_role" onchange="this.form.submit()" class="role-select">
                                        <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                                        <option value="supplier" <?= ($user['role'] === 'supplier') ? 'selected' : '' ?>>Supplier</option>
                                        <option value="retailer" <?= ($user['role'] === 'retailer') ? 'selected' : '' ?>>Retailer</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn-status <?= $user['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                    </button>
                                </form>
                            </td>
                            <td><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <!-- Add more actions here, e.g., "View Profile", "Reset Password" -->
                                <a href="#" class="btn btn-sm btn-outline">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .role-select {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #ccc;
        font-size: 0.9em;
        background-color: #f9f9f9;
    }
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
require_once '../include/helpers.php';
require_once '../config.php';
$base_path = BASE_URL; // Use BASE_URL for consistency
require_login(BASE_URL . '/auth/login.php');
$user = current_user(); $uid = $user['id'];
$base_path = '..'; $page_title = 'Messages';
$role = $user['role'];
$dash = $role==='supplier' ? '../supplier/dashboard.php' : ($role==='admin' ? '../admin/overview.php' : '../retailer/dashboard.php');

// Demo conversations — in a real system these come from a messages table
$demo_convos = [
    ['id'=>1,'name'=>'Nairobi Textile Mills','role'=>'supplier','avatar'=>'<i class="fa-solid fa-industry"></i>','last'=>'Your order #1 has been packed and is ready for dispatch.','time'=>'2 hours ago','unread'=>1,'msgs'=>[
        ['from'=>'supplier','text'=>'Hello! Thank you for your order. We have started processing it.','time'=>'Yesterday 9:00 AM'],
        ['from'=>'me','text'=>'Great! When can I expect dispatch?','time'=>'Yesterday 10:30 AM'],
        ['from'=>'supplier','text'=>'Your order #1 has been packed and is ready for dispatch.','time'=>'2 hours ago'],
    ]],
    ['id'=>2,'name'=>'Kisumu Wholesale Hub','role'=>'supplier','avatar'=>'<i class="fa-solid fa-store"></i>','last'=>'We can do MOQ of 8 for that item.','time'=>'Yesterday','unread'=>0,'msgs'=>[
        ['from'=>'me','text'=>'Do you have the denim jacket in size XL? What is the MOQ?','time'=>'2 days ago'],
        ['from'=>'supplier','text'=>'Yes we have size XL in stock. We can do MOQ of 8 for that item.','time'=>'Yesterday'],
    ]],
    ['id'=>3,'name'=>'Mary Njeri — Njeri Fashion Shop','role'=>'retailer','avatar'=>'<i class="fa-solid fa-bag-shopping"></i>','last'=>'Can you hold 50 units of the premium hoodie?','time'=>'3 days ago','unread'=>0,'msgs'=>[
        ['from'=>'retailer','text'=>'Can you hold 50 units of the premium hoodie?','time'=>'3 days ago'],
        ['from'=>'me','text'=>'Yes, I can hold them for 48 hours. Please confirm your order.','time'=>'3 days ago'],
    ]],
];

$active_id = intval($_GET['c'] ?? 1);
$active = null;
foreach($demo_convos as $c){ if($c['id']===$active_id){ $active=$c; break; } }
if(!$active) $active = $demo_convos[0];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages — B2B Store</title>
<link rel="stylesheet" href="../assets/style.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,sans-serif;background:#f0f2f5;height:100vh;display:flex;flex-direction:column;padding-bottom:70px}
.hdr{background:linear-gradient(135deg,#131921,#1e3a5f);color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;flex-shrink:0}
.hdr h1{font-size:1.2em;margin:0}.hdr h1 span{color:#FF9900}
.hdr a{color:rgba(255,255,255,.8);font-size:13px;text-decoration:none;padding:5px 10px;border-radius:5px;background:rgba(255,255,255,.1)}
.main{display:flex;flex:1;overflow:hidden;max-width:100%}
.sidebar{width:300px;background:#fff;border-right:1px solid #e5e5e5;overflow-y:auto;flex-shrink:0}
.convo{display:flex;gap:12px;padding:14px 16px;cursor:pointer;border-bottom:1px solid #f0f0f0;align-items:center}
.convo:hover{background:#f8f9fa}
.convo.active{background:#eef2ff;border-left:3px solid #1e3a5f}
.cavatar{width:42px;height:42px;border-radius:50%;background:#1e3a5f;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.cname{font-weight:600;font-size:13px;color:#222}
.clast{font-size:12px;color:#888;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px}
.ctime{font-size:10px;color:#aaa;white-space:nowrap}
.unread-dot{width:8px;height:8px;border-radius:50%;background:#1e3a5f;flex-shrink:0}
.chat{flex:1;display:flex;flex-direction:column;overflow:hidden}
.chat-hdr{padding:14px 18px;background:#fff;border-bottom:1px solid #eee;font-weight:700;font-size:14px;display:flex;align-items:center;gap:10px}
.chat-body{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:12px}
.msg{max-width:70%;padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.5}
.msg.me{align-self:flex-end;background:#1e3a5f;color:#fff;border-bottom-right-radius:4px}
.msg.them{align-self:flex-start;background:#fff;color:#333;box-shadow:0 1px 4px rgba(0,0,0,.1);border-bottom-left-radius:4px}
.msg-time{font-size:10px;opacity:.65;margin-top:4px}
.chat-input{padding:12px 16px;background:#fff;border-top:1px solid #eee;display:flex;gap:10px}
.chat-input input{flex:1;padding:10px 14px;border:1.5px solid #ddd;border-radius:20px;font-size:14px;outline:none}
.chat-input input:focus{border-color:#1e3a5f}
.chat-input button{padding:10px 18px;background:#1e3a5f;color:#fff;border:none;border-radius:20px;font-size:14px;cursor:pointer;font-weight:600}
.demo-notice{background:#fff3cd;color:#856404;padding:8px 16px;font-size:12px;text-align:center;border-bottom:1px solid #ffeaa7}
.bnav{position:fixed;bottom:0;left:0;right:0;background:#131921;display:flex;justify-content:space-around;padding:8px;z-index:100}
.nb{display:flex;flex-direction:column;align-items:center;gap:2px;color:#fff;background:rgba(255,255,255,.1);border:none;padding:6px 10px;border-radius:8px;font-size:10px;cursor:pointer;min-width:52px}
.nb .ic{font-size:16px}.nb:hover,.nb.active{background:rgba(255,153,0,.3)}
@media(max-width:600px){.sidebar{width:80px}.cname,.clast,.ctime{display:none}.cavatar{width:38px;height:38px;font-size:16px}}
</style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head><body>
<div class="hdr">
  <h1><i class="fa-solid fa-comment"></i> <span>Messages</span></h1>
  <a href="<?=$dash?>">← Dashboard</a>
</div>
<div class="main">
  <!-- Sidebar -->
  <div class="sidebar">
    <?php foreach($demo_convos as $c):?>
    <div class="convo <?=$c['id']===$active_id?'active':''?>" onclick="location.href='inbox.php?c=<?=$c['id']?>'">
      <div class="cavatar"><?=$c['avatar']?></div>
      <div style="flex:1;min-width:0">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div class="cname"><?=htmlspecialchars($c['name'])?></div>
          <div class="ctime"><?=$c['time']?></div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div class="clast"><?=htmlspecialchars($c['last'])?></div>
          <?php if($c['unread']>0):?><div class="unread-dot"></div><?php endif;?>
        </div>
      </div>
    </div>
    <?php endforeach;?>
  </div>

  <!-- Chat -->
  <div class="chat">
    <div class="demo-notice"><i class="fa-solid fa-clipboard"></i> Demo mode — messages are sample data for presentation purposes</div>
    <div class="chat-hdr">
      <span style="font-size:20px"><?=$active['avatar']?></span>
      <?=htmlspecialchars($active['name'])?>
      <span style="font-size:11px;background:#d4edda;color:#155724;padding:2px 8px;border-radius:10px;font-weight:600;margin-left:6px"><?=ucfirst($active['role'])?></span>
    </div>
    <div class="chat-body" id="chatBody">
      <?php foreach($active['msgs'] as $m):
        $is_me = $m['from']==='me';?>
      <div>
        <div class="msg <?=$is_me?'me':'them'?>"><?=htmlspecialchars($m['text'])?><div class="msg-time"><?=$m['time']?></div></div>
      </div>
      <?php endforeach;?>
    </div>
    <div class="chat-input">
      <input type="text" id="msgInput" placeholder="Type a message..." onkeypress="if(event.key==='Enter')sendMsg()">
      <button onclick="sendMsg()">Send</button>
    </div>
  </div>
</div>

<nav class="bnav">
  <button class="nb" onclick="location.href='<?= BASE_URL ?>/<?= htmlspecialchars($user['role']) ?>/dashboard.php'"><span class="ic"><i class="fa-solid fa-chart-bar"></i></span>Dashboard</button>
  <button class="nb" onclick="location.href='<?= BASE_URL ?>/index.php'"><span class="ic"><i class="fa-solid fa-house"></i></span>Home</button>
  <button class="nb" onclick="location.href='<?= BASE_URL ?>/notifications/index.php'"><span class="ic"><i class="fa-solid fa-bell"></i></span>Alerts</button>
  <button class="nb active"><span class="ic"><i class="fa-solid fa-comment"></i></span>Messages</button>
  <button class="nb" onclick="location.href='<?= BASE_URL ?>/auth/logout.php'"><span class="ic"><i class="fa-solid fa-right-from-bracket"></i></span>Logout</button>
</nav>

<script>
document.getElementById('chatBody').scrollTop = 9999;
function sendMsg(){
  const inp = document.getElementById('msgInput');
  const txt = inp.value.trim();
  if(!txt) return;
  const body = document.getElementById('chatBody');
  const div = document.createElement('div');
  div.innerHTML = `<div class="msg me">${txt}<div class="msg-time">Just now</div></div>`;
  body.appendChild(div);
  body.scrollTop = 9999;
  inp.value = '';
  // Simulated auto-reply after 1.5s
  setTimeout(()=>{
    const r = document.createElement('div');
    r.innerHTML = `<div class="msg them">Thanks for your message! We will get back to you shortly.<div class="msg-time">Just now</div></div>`;
    body.appendChild(r);
    body.scrollTop = 9999;
  }, 1500);
}
</script>
</body></html>
