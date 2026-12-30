<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$html = file_get_contents(__DIR__ . '/index.html');
$blogHtml = '';

try {
    $blogs = db()->query("SELECT * FROM blogs WHERE status='published' ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 3")->fetchAll();
    if ($blogs) {
        $cards = '';
        foreach ($blogs as $blog) {
            $image = $blog['image'] ?: 'images/diabetes.jpg';
            $title = $blog['title'];
            $cards .= '<article class="art"><img src="' . e($image) . '" alt="' . e($title) . '"><div><h4>' . nl2br(e($title)) . '</h4><a href="blog.php?id=' . (int) $blog['id'] . '" class="read"><span>Read Article</span><svg class="ic"><use href="#i-arrow"/></svg></a></div></article>';
        }
        $blogHtml = '<section class="edu" id="blog"><div class="wrap"><div class="box">' .
            '<svg class="ic big"><use href="#i-book"/></svg>' .
            '<div class="edu-t"><h3>Health Awareness &amp; Patient Education</h3><p>Simple, useful and reliable information on common health conditions, lifestyle care and preventive health.</p></div>' .
            $cards . '</div></div></section>';
    }
} catch (Throwable $e) {
    $blogHtml = '';
}

if ($blogHtml) {
    $html = preg_replace('/<section class="edu" id="blog">.*?<\\/section>/s', $blogHtml, $html, 1) ?? $html;
}

header('Content-Type: text/html; charset=UTF-8');
echo $html;
