<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var string $message
 * @var string $env
 * @var bool $debug
 */

$title = 'Welcome — FlightPHP Skeleton';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title">Bienvenue</h1>
        <p class="page-subtitle">Vue générale de votre espace clinique.</p>
    </div>
</div>
<div class="card">
    <?php if (!empty($message)): ?><p><?= escapeHtml($message) ?></p><?php endif; ?>
    <p class="muted">
        Environment: <code><?= escapeHtml($env ?? '') ?></code>
        · Debug: <code><?= !empty($debug) ? 'on' : 'off' ?></code>
    </p>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
