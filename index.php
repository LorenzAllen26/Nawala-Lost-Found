<?php 
session_start(); 
include 'db_connect.php';

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $login_error = "Please fill in both fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, username, password, role, profile_pic FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Login success
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_pic'] = $user['profile_pic'] ?? 'uploads/profiles/default.jpg';

                header('Location: dashboard.php');
                exit;
            } else {
                $login_error = "Invalid username or password.";
            }
        } catch (Exception $e) {
            $login_error = "Login failed. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Batrasco Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087;
            --primary-light: #005EB8;
            --gold: #FFD700;
            --danger: #e74c3c;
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
        .login-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
            animation: fadeIn 0.7s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            color: var(--primary);
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 5px;
        }
        .logo p {
            color: #777;
            font-size: 15px;
        }
        h2 {
            text-align: center;
            color: var(--dark);
            margin-bottom: 25px;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        .form-group i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 18px;
        }
        input {
            width: 100%;
            padding: 14px 16px 14px 44px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }
        input:focus {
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
        .links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .divider {
            text-align: center;
            margin: 25px 0;
            color: #aaa;
            font-size: 14px;
        }
        .logged-in {
            text-align: center;
        }
        .user-info {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
            font-size: 15px;
        }
        .user-info img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 3px solid var(--primary);
            object-fit: cover;
        }
        .user-info div {
            text-align: left;
        }
        .user-info strong {
            color: var(--primary);
            display: block;
        }
        .user-info small {
            color: #666;
        }
        .btn-secondary {
            background: #ddd;
            color: var(--dark);
            margin-top: 10px;
        }
        .btn-secondary:hover {
            background: #ccc;
        }
    </style>
</head>
<body>

<div class="login-card">

    <!-- LOGO -->
    <div class="logo">
        <h1>Batrasco Nawala</h1>
        <p>Lost & Found System</p>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <!-- LOGGED IN VIEW -->
        <div class="logged-in">
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($_SESSION['profile_pic']); ?>" alt="Profile">
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                    <small><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></small>
                </div>
            </div>

            <a href="dashboard.php"><button class="btn">Go to Dashboard</button></a>
            <a href="logout.php"><button class="btn btn-secondary">Logout</button></a>
        </div>

    <?php else: ?>
        <!-- LOGIN FORM -->
        <h2>Sign In</h2>

        <?php if ($login_error): ?>
            <div class="msg error"><?php echo htmlspecialchars($login_error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <div class="divider">or</div>

        <div class="links">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>