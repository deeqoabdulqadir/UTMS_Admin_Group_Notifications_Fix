<?php
require 'includes/bootstrap.php';
$slug = in_array($_GET['p'] ?? '', ['about', 'guidelines']) ? $_GET['p'] : 'home';
$page = q("SELECT title, content FROM pages WHERE slug=?", [$slug])->fetch_assoc();
$news = $conn->query("SELECT title, message, created_at FROM announcements WHERE status='published' AND target_role='all' ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
page_top('Home', []); ?>
<div class="home"><aside><h3>Quick links</h3><a href="?p=guidelines">Guidelines</a><br><a href="?p=about">About</a><h3>Latest announcement</h3><p><?= e($news[0]['title'] ?? 'None yet') ?></p></aside>
<main><section class="hero"><h1>University Thesis Management System</h1><p>Manage your thesis journey easily and efficiently</p><a class="btn" href="auth/register.php">Get started</a> <a class="btn light" href="?p=about">Learn more</a></section>
<div class="cards"><?php foreach (['Easy registration' => 'Students sign up online', 'Track progress' => 'Follow your thesis status', 'Submit and review' => 'Upload versions, read feedback', 'Stay informed' => 'Latest announcements'] as $h => $p) echo "<article><h3>$h</h3><p>$p</p></article>"; ?></div>
<article><h2><?= e($page['title'] ?? ucfirst($slug)) ?></h2><p><?= nl2br(e($page['content'] ?? '')) ?></p></article>
<h2 id="news">Announcements</h2><?php foreach ($news as $n) echo '<article><h3>' . e($n['title']) . '</h3><p>' . nl2br(e($n['message'])) . '</p><small>' . e($n['created_at']) . '</small></article>'; ?></main></div>
<?php page_bottom();
