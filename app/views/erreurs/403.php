<?php

declare(strict_types=1);

/** @var string $base_url */

$title = 'Accès interdit — Docteur Pet';
ob_start();
?>
<div class="card">
    <h1>403 — Accès interdit</h1>
    <p>Vous n'avez pas les autorisations nécessaires pour accéder à cette page.</p>
    <a class="btn" href="<?= escapeHtml($base_url) ?>connexion">Retour à la connexion</a>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
