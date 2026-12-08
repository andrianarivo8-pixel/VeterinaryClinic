<?php

declare(strict_types=1);

/** @var string $base_url */
$title = 'Page introuvable (404) — Docteur Pet';
ob_start();
?>
<div class="card">
    <h1>404 — Page introuvable</h1>
    <p class="muted">La ressource demandée n'existe pas ou n'est plus disponible.</p>
    <p>
        <a class="btn" href="<?= escapeHtml($base_url) ?>">Retour à l'accueil</a>
        <a class="btn btn-secondary" href="<?= escapeHtml($base_url) ?>proprietaires">Liste des propriétaires</a>
    </p>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
