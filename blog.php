<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$blog = null;
$error = '';
try {
    $stmt = db()->prepare("SELECT * FROM blogs WHERE id=? AND status='published'");
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $blog = $stmt->fetch();
} catch (Throwable $e) {
    $error = 'Blog unavailable.';
}
if (!$blog) {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $blog ? e($blog['title']) : 'Blog Not Found' ?></title><link rel="stylesheet" href="style.css"></head><body>
<main style="max-width:900px;margin:40px auto;padding:20px">
<a class="btn outline" href="index.php#blog">← Back to Health Blog</a>
<?php if ($blog): ?>
<article style="margin-top:24px">
<?php if ($blog['image']): ?><img src="<?= e($blog['image']) ?>" alt="<?= e($blog['title']) ?>" style="width:100%;max-height:420px;object-fit:cover;border-radius:12px"><?php endif ?>
<h1 style="color:#0c2147;margin-top:20px"><?= e($blog['title']) ?></h1>
<?php if ($blog['summary']): ?><p style="color:#46536b;font-size:18px"><?= nl2br(e($blog['summary'])) ?></p><?php endif ?>
<div style="line-height:1.8;margin-top:20px"><?= nl2br(e($blog['content'])) ?></div>
</article>
<?php else: ?><h1>Blog not found.</h1><?php endif ?>
</main></body></html>
