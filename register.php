<?php
include 'db_connect.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // === VALIDATION ===
    if (empty($username)) $errors[] = "Username is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (empty($password)) $errors[] = "Password is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (!in_array($role, ['passenger', 'driver', 'conductor', 'admin'])) $errors[] = "Invalid role.";

    // Check duplicates
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Username or email already taken.";
        }
    }

    // === REGISTER USER ===
    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $default_pic = 'uploads/profiles/default.jpg';

        try {
            // AUTO-FIX: Add column if missing
            try {
                $pdo->query("SELECT profile_pic FROM users LIMIT 1");
            } catch (Exception $e) {
                $pdo->exec("ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) DEFAULT 'uploads/profiles/default.jpg'");
            }

            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, email, role, profile_pic) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$username, $hashed, $email, $role, $default_pic]);

            $success = "Registration successful! Please log in.";
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Batrasco Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087;
            --primary-light: #005EB8;
            --gold: #FFD700;
            --danger: #e74c3c;
            --success: #27ae60;
            --light: #f8f9fc;
            --dark: #2c3e50;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            animation: fadeIn 0.6s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo h1 {
            color: var(--primary);
            font-weight: 700;
            font-size: 26px;
        }
        .logo p {
            color: #777;
            font-size: 14px;
        }
        h2 {
            text-align: center;
            color: var(--dark);
            margin-bottom: 25px;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #444;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 48, 135, 0.1);
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        .btn:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 94, 184, 0.3);
        }
        .msg {
            padding: 12px;
            border-radius: 10px;
            margin: 15px 0;
            font-size: 14px;
            text-align: center;
        }
        .error { background: #fadbd8; color: var(--danger); border: 1px solid var(--danger); }
        .success { background: #d5f5e3; color: var(--success); border: 1px solid var(--success); }
        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="register-card">
    <div class="logo">
        <h1>Batrasco Nawala</h1>
        <p>Lost & Found System</p>
    </div>

    <h2>Create Account</h2>

    <?php if ($success): ?>
        <div class="msg success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="msg error">
            <?php foreach ($errors as $err): ?>
                • <?php echo htmlspecialchars($err); ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="Enter username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" placeholder="you@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="••••••••" required>
        </div>

        <div class="form-group">
            <label for="role">I am a...</label>
            <select name="role" id="role" required>
                <option value="">-- Select Role --</option>
                <option value="passenger" <?php echo (isset($_POST['role']) && $_POST['role']==='passenger') ? 'selected' : ''; ?>>Passenger</option>
                <option value="driver" <?php echo (isset($_POST['role']) && $_POST['role']==='driver') ? 'selected' : ''; ?>>Driver</option>
                <option value="conductor" <?php echo (isset($_POST['role']) && $_POST['role']==='conductor') ? 'selected' : ''; ?>>Conductor</option>
                <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role']==='admin') ? 'selected' : ''; ?>>Admin</option>
            </select>
        </div>

        <button type="submit" class="btn">Register Now</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="index.php">Log in here</a>
    </div>
</div>

</body>
</html>