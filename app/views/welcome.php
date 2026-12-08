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
<div class="card">
    <h1>HelloWorld !</h1>
    <?php if (!empty($message)): ?><p><?= escapeHtml($message) ?></p><?php endif; ?>
    <p class="muted">
        Environment: <code><?= escapeHtml($env ?? '') ?></code>
        · Debug: <code><?= !empty($debug) ? 'on' : 'off' ?></code>
    </p>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
