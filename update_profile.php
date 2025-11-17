<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];

// === GET CURRENT USER ===
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: index.php'); exit;
}

// === HANDLE UPDATE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && (int)$_POST['user_id'] === $user_id) {
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($name)) {
        $error = "Name is required.";
    } else {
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

        $sql .= " WHERE id = ?";
        $params[] = $user_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $success = "Profile updated successfully!";
        $_SESSION['username'] = $name; // Update session
    }
}

// === REDIRECT BACK ===
$redirect = $_SERVER['HTTP_REFERER'] ?? 'all_reports.php';
header("Location: $redirect" . (strpos($redirect, '?') === false ? '?' : '&') . http_build_query(['success' => $success ?? '', 'error' => $error ?? '']));
exit;
?>