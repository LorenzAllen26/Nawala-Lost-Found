<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

// === HANDLE FORM SUBMISSION ===
if ($_POST) {
    $type = $_POST['type'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $route = trim($_POST['route'] ?? '');
    $photo_path = '';

    // Validate
    if (!$type || !$category || !$description) {
        $error = "All fields are required.";
    } else {
        // === PHOTO UPLOAD ===
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $file = $_FILES['photo'];
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error = "Only JPG, PNG, GIF allowed.";
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = "Photo too large (max 5MB).";
            } else {
                $upload_dir = 'uploads/items/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                $filename = $user_id . '_' . time() . '.' . $ext;
                $photo_path = $upload_dir . $filename;

                if (!move_uploaded_file($file['tmp_name'], $photo_path)) {
                    $error = "Failed to upload photo.";
                }
            }
        }

        if (!$error) {
            $stmt = $pdo->prepare("INSERT INTO items (user_id, type, category, description, route, photo, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $type, $category, $description, $route, $photo_path]);
            $success = "Item reported successfully!";
            $_POST = []; // Clear form
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Item - Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
            --gray: #f8f9fa;
            --dark: #2c3e50;
            --light: #ffffff;
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --text: #2c3e50;
            --border: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: var(--primary);
            color: white;
            padding: 24px;
            text-align: center;
        }
        .header h1 { font-size: 24px; font-weight: 700; }
        .form {
            padding: 32px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        select, input[type="text"], textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            background: white;
        }
        textarea { height: 100px; resize: vertical; }

        /* === UPLOAD BOX === */
        .file-input {
            padding: 16px;
            border: 2px dashed var(--border);
            border-radius: 12px;
            text-align: center;
            background: #f9f9f9;
            cursor: pointer;
            transition: all 0.2s;
        }
        .file-input:hover {
            border-color: var(--primary);
            background: #f0f7ff;
        }
        .file-input input {
            display: none;
        }
        .file-input p {
            margin: 8px 0 0;
            color: #666;
            font-size: 14px;
        }
        .file-input i {
            font-size: 28px;
            color: #aaa;
        }
        .preview {
            margin-top: 12px;
            max-height: 180px;
            width: 100%;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid var(--border);
            display: none;
        }

        .btn {
            background: var(--primary);
            color: white;
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            font-size: 16px;
            margin-top: 10px;
        }
        .btn:hover { background: #005eb8; }

        .alert {
            padding: 12px 16px;
            margin: 16px 0;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        .back {
            display: inline-block;
            margin: 20px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Report Lost or Found Item</h1>
    </div>

    <div class="form">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Type</label>
                <select name="type" required>
                    <option value="">Select type</option>
                    <option value="lost" <?php echo ($_POST['type'] ?? '') === 'lost' ? 'selected' : ''; ?>>I Lost Something</option>
                    <option value="found" <?php echo ($_POST['type'] ?? '') === 'found' ? 'selected' : ''; ?>>I Found Something</option>
                </select>
            </div>

            <div class="form-group">
                <label>Category</label>
                <select name="category" required>
                    <option value="">Select category</option>
                    <option value="wallet" <?php echo ($_POST['category'] ?? '') === 'wallet' ? 'selected' : ''; ?>>Wallet</option>
                    <option value="phone" <?php echo ($_POST['category'] ?? '') === 'phone' ? 'selected' : ''; ?>>Phone</option>
                    <option value="bag" <?php echo ($_POST['category'] ?? '') === 'bag' ? 'selected' : ''; ?>>Bag</option>
                    <option value="keys" <?php echo ($_POST['category'] ?? '') === 'keys' ? 'selected' : ''; ?>>Keys</option>
                    <option value="other" <?php echo ($_POST['category'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Description <span style="color:#aaa;font-weight:normal;">(max 500 chars)</span></label>
                <textarea name="description" maxlength="500" placeholder="Describe the item in detail..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label>Route / Location (optional)</label>
                <input type="text" name="route" placeholder="e.g. MRT-3 Ayala to Taft" value="<?php echo htmlspecialchars($_POST['route'] ?? ''); ?>">
            </div>

            <!-- === CLICKABLE UPLOAD BOX === -->
            <div class="form-group">
                <label>Photo (optional, max 5MB)</label>
                <div class="file-input">
                    <label for="photo">
                        <input type="file" name="photo" id="photo" accept="image/*" onchange="previewImage(this)">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload photo</p>
                    </label>
                </div>
                <img id="preview" class="preview" alt="Preview">
            </div>

            <button type="submit" class="btn">Submit Report</button>
        </form>
    </div>

    <a href="dashboard.php" class="back">Back to Dashboard</a>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}
</script>

</body>
</html> 