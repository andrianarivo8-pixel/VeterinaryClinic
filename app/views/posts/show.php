<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var \App\Model\Post $post
 */

$title = (string) $post->title . ' — FlightPHP Skeleton';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title"><?= escapeHtml($post->title) ?></h1>
    </div>
    <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>posts">← Tous les articles</a>
</div>
<div class="card">
    <p><?= escapeHtml($post->content) ?></p>
    <?php if (!empty($post->created_at)): ?><p class="muted">Créé le <?= escapeHtml($post->created_at) ?></p><?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
