<?php

declare(strict_types=1);

/** @var string $base_url */
$title = 'Page introuvable (404) — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title">404 — Page introuvable</h1>
        <p class="page-subtitle">La ressource demandée n'existe pas ou n'est plus disponible.</p>
    </div>
</div>
<div class="card">
    <p>
        <a class="btn" href="<?= escapeHtml($base_url) ?>">Retour à l'accueil</a>
        <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>proprietaires">Liste des propriétaires</a>
    </p>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
