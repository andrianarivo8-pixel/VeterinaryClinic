<?php

declare(strict_types=1);

/** @var string|null $base_url */
$base_url = isset($base_url) ? (string) $base_url : '/';
$title = 'Accès interdit — Docteur Pet';
ob_start();
?>
<section class="card">
    <span class="eyebrow">ESPACE UTILISATEUR</span>
    <h1 class="page-title">403 — Accès interdit</h1>
    <p class="page-subtitle">Vous n'avez pas les autorisations nécessaires pour accéder à cette page.</p>
    <p><a class="btn" href="<?= escapeHtml($base_url) ?>proprietaires">Retour aux propriétaires</a></p>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
