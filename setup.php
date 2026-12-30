<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$message = '';
$error = '';

try {
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS blogs (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        title_te VARCHAR(255) DEFAULT NULL,
        summary TEXT,
        summary_te TEXT,
        content MEDIUMTEXT,
        content_te MEDIUMTEXT,
        image VARCHAR(255) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'draft',
        published_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $hasAdmin = (bool) $pdo->query("SELECT 1 FROM admins LIMIT 1")->fetchColumn();
    if ($hasAdmin) {
        header('Location: admin/login.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrfVerify();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (strlen($username) < 3 || strlen($password) < 8) {
            $error = 'Username 3+ characters మరియు password 8+ characters ఉండాలి.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['admin_id'] = (int) $pdo->lastInsertId();
            $_SESSION['admin_username'] = $username;
            header('Location: admin/index.php');
            exit;
        }
    }
} catch (Throwable $e) {
    $error = 'Database connection/setup failed. Check config/database.php and MySQL server.';
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Website Setup</title><link rel="stylesheet" href="admin.css"></head><body>
<div class="admin-shell login"><div class="card">
<h1>Create Admin Account</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif ?>
<?php if (!$error || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
<form method="post" class="grid">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<label class="full">Username<input name="username" required minlength="3"></label>
<label class="full">Password<input name="password" type="password" required minlength="8"></label>
<button class="btn full" type="submit">Create Admin</button>
</form>
<?php endif ?>
</div></div></body></html>
