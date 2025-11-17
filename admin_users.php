<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];

// === CHECK ADMIN ===
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_role = $stmt->fetchColumn();

if ($user_role !== 'admin') {
    header('Location: all_reports.php'); exit;
}

// === HANDLE PROFILE UPDATE ===
if (($_POST['action'] ?? '') === 'update_user' && isset($_POST['edit_user_id'])) {
    $edit_id = (int)$_POST['edit_user_id'];
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = in_array($_POST['role'], ['user', 'admin']) ? $_POST['role'] : 'user';

    $sql = "UPDATE users SET username = ?";
    $params = [$name];

    try {
        $has_contact = $pdo->query("SHOW COLUMNS FROM users LIKE 'contact'")->rowCount();
        if ($has_contact) {
            $sql .= ", contact = ?";
            $params[] = $contact;
        }
    } catch (Exception $e) {}

    try {
        $has_address = $pdo->query("SHOW COLUMNS FROM users LIKE 'address'")->rowCount();
        if ($has_address) {
            $sql .= ", address = ?";
            $params[] = $address;
        }
    } catch (Exception $e) {}

    $sql .= ", role = ? WHERE id = ?";
    $params[] = $role;
    $params[] = $edit_id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $success = "User profile updated successfully!";
}

// === BUILD SAFE SELECT QUERY ===
$base_sql = "SELECT id, username, email, role";
$params = [];
$joins = "";

try {
    $has_contact = $pdo->query("SHOW COLUMNS FROM users LIKE 'contact'")->rowCount();
    if ($has_contact) $base_sql .= ", contact";
} catch (Exception $e) {}

try {
    $has_address = $pdo->query("SHOW COLUMNS FROM users LIKE 'address'")->rowCount();
    if ($has_address) $base_sql .= ", address";
} catch (Exception $e) {}

try {
    $has_created = $pdo->query("SHOW COLUMNS FROM users LIKE 'created_at'")->rowCount();
    if ($has_created) $base_sql .= ", created_at";
    else $base_sql .= ", NOW() AS created_at";
} catch (Exception $e) {
    $base_sql .= ", NOW() AS created_at";
}

$base_sql .= " FROM users ORDER BY id DESC";

$stmt = $pdo->prepare($base_sql);
$stmt->execute();
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Users</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087; --success: #27ae60; --danger: #e74c3c; --warning: #f39c12;
            --bg: #f0f4f8; --card-bg: #fff; --text: #2c3e50; --border: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; background: var(--card-bg); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: var(--primary); color: white; padding: 20px; text-align: center; }
        .header h1 { font-size: 22px; font-weight: 700; }
        .alert { padding: 12px 16px; margin: 16px 20px; border-radius: 8px; font-weight: 500; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f3f5; padding: 14px; text-align: left; font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--border); }
        td { padding: 14px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: top; }
        .btn-small { padding: 6px 12px; font-size: 12px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-edit { background: var(--warning); color: white; }
        .role-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .role-admin { background: #d4edda; color: #155724; }
        .role-user { background: #fff3cd; color: #d68910; }
        .back { display: inline-block; margin: 20px; color: var(--primary); text-decoration: none; font-weight: 500; }
        .no-results { text-align: center; padding: 60px 20px; color: #888; }

        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: var(--card-bg); padding: 24px; border-radius: 16px; width: 90%; max-width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 12px; }
        .modal-header h3 { margin: 0; font-size: 18px; color: var(--text); }
        .close { background: none; border: none; font-size: 20px; cursor: pointer; color: #888; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; background: var(--light); color: var(--text);
        }
        .form-group textarea { height: 80px; resize: vertical; }
        .modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px; }
        .btn { padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-success { background: var(--success); color: white; }
        .btn-cancel { background: #ddd; color: #333; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Manage Users</h1>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if ($users): ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <?php 
                $has_contact = array_key_exists('contact', $users[0] ?? []);
                $has_address = array_key_exists('address', $users[0] ?? []);
                $has_created = array_key_exists('created_at', $users[0] ?? []);
                if ($has_contact) echo "<th>Contact</th>";
                if ($has_address) echo "<th>Address</th>";
                ?>
                <th>Role</th>
                <?php if ($has_created) echo "<th>Joined</th>"; ?>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>#<?php echo $u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <?php if ($has_contact): ?>
                    <td><?php echo htmlspecialchars($u['contact'] ?: '—'); ?></td>
                <?php endif; ?>
                <?php if ($has_address): ?>
                    <td><?php echo htmlspecialchars(substr($u['address'] ?? '', 0, 40)) . (strlen($u['address'] ?? '') > 40 ? '...' : ''); ?></td>
                <?php endif; ?>
                <td>
                    <span class="role-badge role-<?php echo $u['role']; ?>">
                        <?php echo ucfirst($u['role']); ?>
                    </span>
                </td>
                <?php if ($has_created): ?>
                    <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                <?php endif; ?>
                <td>
                    <button class="btn-small btn-edit" onclick="openEditModal(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>', '<?php echo addslashes($u['contact'] ?? ''); ?>', '<?php echo addslashes($u['address'] ?? ''); ?>', '<?php echo $u['role']; ?>')">
                        Edit
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="no-results">
            <p>No users found.</p>
        </div>
    <?php endif; ?>

    <a href="all_reports.php" class="back">Back to Reports</a>
</div>

<!-- EDIT USER MODAL -->
<div class="modal" id="editUserModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit User Profile</h3>
            <button class="close" onclick="closeEditModal()">x</button>
        </div>
        <form method="POST">
            <input type="hidden" name="edit_user_id" id="editUserId">
            <input type="hidden" name="action" value="update_user">

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" id="editName" required>
            </div>

            <?php if ($has_contact): ?>
            <div class="form-group">
                <label>Contact</label>
                <input type="text" name="contact" id="editContact" placeholder="e.g. 09123456789">
            </div>
            <?php endif; ?>

            <?php if ($has_address): ?>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" id="editAddress" placeholder="Home or pickup address..."></textarea>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Role</label>
                <select name="role" id="editRole">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn btn-success">Save Changes</button>
                <button type="button" class="btn btn-cancel" onclick="closeEditModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, contact, address, role) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editName').value = name;
    <?php if ($has_contact): ?>
    document.getElementById('editContact').value = contact;
    <?php endif; ?>
    <?php if ($has_address): ?>
    document.getElementById('editAddress').value = address;
    <?php endif; ?>
    document.getElementById('editRole').value = role;
    document.getElementById('editUserModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editUserModal').style.display = 'none';
}
window.onclick = function(e) {
    const modal = document.getElementById('editUserModal');
    if (e.target === modal) closeEditModal();
}
</script>
</body>
</html>