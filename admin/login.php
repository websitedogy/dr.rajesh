<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$error = '';
if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    try {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            session_regenerate_id(true);
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid username or password.';
    } catch (Throwable $e) {
        $error = 'Database unavailable. Run setup.php first.';
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login</title><link rel="stylesheet" href="../admin.css"></head><body>
<div class="admin-shell login"><div class="card">
<h1>Admin Login</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif ?>
<form method="post" class="grid">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<label class="full">Username<input name="username" required autocomplete="username"></label>
<label class="full">Password<input name="password" type="password" required autocomplete="current-password"></label>
<button class="btn full" type="submit">Login</button>
</form>
</div></div></body></html>
