<?php

declare(strict_types=1);

/**
 * @var string $titre
 * @var string $action
 * @var array<string, string> $proprietaire
 * @var array<string, string> $erreurs
 * @var string $base_url
 */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title"><?= escapeHtml($titre) ?></h1>
        <p class="page-subtitle">Renseignez les coordonnées du propriétaire.</p>
    </div>
</div>
<section class="card form-card">
    <form action="<?= escapeHtml($action) ?>" method="POST">
        <div class="form-grid">
            <?php foreach ([
                ['nom', 'Nom', 'text'],
                ['prenom', 'Prénom', 'text'],
                ['telephone', 'Téléphone', 'tel'],
                ['mail', 'E-mail', 'email'],
                ['adresse', 'Adresse', 'text'],
            ] as [$champ, $libelle, $type]): ?>
                <div class="field">
                    <label for="<?= escapeHtml($champ) ?>"><?= escapeHtml($libelle) ?></label>
                    <input
                        type="<?= escapeHtml($type) ?>"
                        id="<?= escapeHtml($champ) ?>"
                        name="<?= escapeHtml($champ) ?>"
                        value="<?= escapeHtml($proprietaire[$champ] ?? '') ?>"
                        <?php if (isset($erreurs[$champ])): ?>aria-invalid="true" aria-describedby="<?= escapeHtml($champ) ?>-error"<?php endif; ?>
                    >
                    <?php if (isset($erreurs[$champ])): ?>
                        <p class="form-error" id="<?= escapeHtml($champ) ?>-error"><?= escapeHtml($erreurs[$champ]) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-footer">
            <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>proprietaires">Annuler</a>
            <button class="btn" type="submit">Enregistrer</button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
?>
