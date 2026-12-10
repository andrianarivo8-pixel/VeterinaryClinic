<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array<int, \App\Model\Post> $posts
 */

$title = 'Posts — FlightPHP Skeleton';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title">Posts</h1>
        <p class="page-subtitle">Articles récents de l'application.</p>
    </div>
</div>
<div class="card">
    <p class="muted">Chargés via ActiveRecord depuis SimplePdo (exécutez <code>php runway migrate</code> si nécessaire).</p>
    <?php if (count($posts) === 0): ?>
        <p>Aucun article pour le moment.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= escapeHtml($base_url) ?>posts/<?= (int) $post->id ?>"><strong><?= escapeHtml($post->title) ?></strong></a>
                    <div class="muted">#<?= (int) $post->id ?><?php if (!empty($post->created_at)): ?> · <?= escapeHtml($post->created_at) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
