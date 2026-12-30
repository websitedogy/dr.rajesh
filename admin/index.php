<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$message = '';
$error = '';
$edit = null;

function uploadBlogImage(): ?string
{
    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = getimagesize($_FILES['image']['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) {
        throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    }
    if ($_FILES['image']['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Image must be smaller than 3 MB.');
    }
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = 'blog-' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }
    return 'uploads/' . $name;
}

try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrfVerify();
        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare('SELECT image FROM blogs WHERE id = ?');
            $stmt->execute([$id]);
            $oldImage = $stmt->fetchColumn();
            $pdo->prepare('DELETE FROM blogs WHERE id = ?')->execute([$id]);
            if ($oldImage && str_starts_with($oldImage, 'uploads/') && is_file(__DIR__ . '/../' . $oldImage)) {
                unlink(__DIR__ . '/../' . $oldImage);
            }
            $message = 'Blog deleted.';
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) $_POST['title']);
            $titleTe = trim((string) ($_POST['title_te'] ?? ''));
            $summary = trim((string) ($_POST['summary'] ?? ''));
            $summaryTe = trim((string) ($_POST['summary_te'] ?? ''));
            $content = trim((string) ($_POST['content'] ?? ''));
            $contentTe = trim((string) ($_POST['content_te'] ?? ''));
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

            if ($title === '') {
                throw new RuntimeException('English title is required.');
            }
            $image = null;
            if ($id) {
                $stmt = $pdo->prepare('SELECT image FROM blogs WHERE id = ?');
                $stmt->execute([$id]);
                $image = $stmt->fetchColumn() ?: null;
            }
            $newImage = uploadBlogImage();
            if ($newImage) {
                if ($image && str_starts_with($image, 'uploads/') && is_file(__DIR__ . '/../' . $image)) {
                    unlink(__DIR__ . '/../' . $image);
                }
                $image = $newImage;
            }
            $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;

            if ($id) {
                $stmt = $pdo->prepare('UPDATE blogs SET title=?,title_te=?,summary=?,summary_te=?,content=?,content_te=?,image=?,status=?,published_at=? WHERE id=?');
                $stmt->execute([$title, $titleTe ?: null, $summary, $summaryTe ?: null, $content, $contentTe ?: null, $image, $status, $publishedAt, $id]);
                $message = 'Blog updated.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO blogs(title,title_te,summary,summary_te,content,content_te,image,status,published_at) VALUES(?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$title, $titleTe ?: null, $summary, $summaryTe ?: null, $content, $contentTe ?: null, $image, $status, $publishedAt]);
                $message = 'Blog created.';
            }
        }
    }

    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM blogs WHERE id = ?');
        $stmt->execute([(int) $_GET['edit']]);
        $edit = $stmt->fetch() ?: null;
    }
    $blogs = $pdo->query('SELECT * FROM blogs ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    $error = $e->getMessage();
    $blogs = $blogs ?? [];
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Blog Admin</title><link rel="stylesheet" href="../admin.css"></head><body>
<div class="admin-shell">
<div class="admin-nav"><h1>LifeCare Blog Admin</h1><div class="actions"><a class="btn secondary" href="../index.php" target="_blank">View Website</a><a class="btn" href="logout.php">Logout</a></div></div>
<?php if ($message): ?><div class="success"><?= e($message) ?></div><?php endif ?>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif ?>
<div class="card">
<h2><?= $edit ? 'Edit Blog' : 'Add New Blog' ?></h2>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
<div class="grid">
<label>Title (English)<input name="title" required value="<?= e($edit['title'] ?? '') ?>"></label>
<label>Title (Telugu)<input name="title_te" value="<?= e($edit['title_te'] ?? '') ?>"></label>
<label>Summary (English)<textarea name="summary"><?= e($edit['summary'] ?? '') ?></textarea></label>
<label>Summary (Telugu)<textarea name="summary_te"><?= e($edit['summary_te'] ?? '') ?></textarea></label>
<label class="full">Content (English)<textarea name="content"><?= e($edit['content'] ?? '') ?></textarea></label>
<label class="full">Content (Telugu)<textarea name="content_te"><?= e($edit['content_te'] ?? '') ?></textarea></label>
<label>Featured Image<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
<label>Status<select name="status"><option value="draft" <?= ($edit['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option><option value="published" <?= ($edit['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option></select></label>
<div class="full actions"><button class="btn" type="submit"><?= $edit ? 'Update Blog' : 'Create Blog' ?></button><?php if ($edit): ?><a class="btn secondary" href="index.php">Cancel</a><?php endif ?></div>
</div></form></div>
<div class="card table-wrap"><h2>All Blogs</h2><table><thead><tr><th>Image</th><th>Title</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($blogs as $blog): ?>
<tr><td><?php if ($blog['image']): ?><img class="thumb" src="../<?= e($blog['image']) ?>" alt=""><?php endif ?></td><td><?= e($blog['title']) ?></td><td><?= e($blog['status']) ?></td><td class="actions"><a class="btn secondary" href="?edit=<?= (int) $blog['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this blog?')"><input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $blog['id'] ?>"><button class="btn danger" type="submit">Delete</button></form></td></tr>
<?php endforeach ?>
</tbody></table></div>
</div></body></html>
