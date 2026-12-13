<?php

declare(strict_types=1);

/**
 * @var string $titre
 * @var string $action
 * @var array<string,mixed> $consultation
 * @var array<int,array{id_animal:int,nom:string}> $animaux
 * @var array<string,string> $erreurs
 * @var string $base_url
 */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">DOSSIER MÉDICAL</span>
        <h1 class="page-title"><?= escapeHtml($titre) ?></h1>
        <p class="page-subtitle">Renseignez les informations de la consultation vétérinaire.</p>
    </div>
</div>
<section class="card form-card">
    <?php if (isset($erreurs['general'])): ?>
        <div class="alert alert-error" role="alert"><?= escapeHtml($erreurs['general']) ?></div>
    <?php endif; ?>
    <form action="<?= escapeHtml($action) ?>" method="post">
        <div class="form-grid">
            <div class="field">
                <label for="id_animal">Animal *</label>
                <select id="id_animal" name="id_animal" required>
                    <option value="">Sélectionner un animal</option>
                    <?php foreach ($animaux as $animal): ?>
                        <option value="<?= (int) $animal['id_animal'] ?>" <?= (string) ($consultation['id_animal'] ?? '') === (string) $animal['id_animal'] ? 'selected' : '' ?>>
                            <?= escapeHtml($animal['nom']) ?> (#<?= (int) $animal['id_animal'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['id_animal'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_animal']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="date_consultation">Date de consultation *</label>
                <input id="date_consultation" name="date_consultation" type="date" value="<?= escapeHtml($consultation['date_consultation'] ?? '') ?>" required>
                <?php if (isset($erreurs['date_consultation'])): ?><p class="form-error"><?= escapeHtml($erreurs['date_consultation']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="prix_consultation">Tarif (Ar) *</label>
                <input id="prix_consultation" name="prix_consultation" type="number" min="0" step="1" value="<?= escapeHtml($consultation['prix_consultation'] ?? '0') ?>" required>
                <?php if (isset($erreurs['prix_consultation'])): ?><p class="form-error"><?= escapeHtml($erreurs['prix_consultation']) ?></p><?php endif; ?>
            </div>
            <div class="field field-full">
                <label for="symptomes">Symptômes</label>
                <textarea id="symptomes" name="symptomes"><?= escapeHtml($consultation['symptomes'] ?? '') ?></textarea>
            </div>
            <div class="field field-full">
                <label for="diagnostique">Diagnostic</label>
                <textarea id="diagnostique" name="diagnostique"><?= escapeHtml($consultation['diagnostique'] ?? '') ?></textarea>
            </div>
            <div class="field field-full">
                <label for="observations">Observations</label>
                <textarea id="observations" name="observations"><?= escapeHtml($consultation['observations'] ?? '') ?></textarea>
            </div>
            <?php require __DIR__ . '/../prescriptions/formulaire.php'; ?>
        </div>
        <?php if (isset($erreurs['id_veterinaire'])): ?>
            <p class="form-error" role="alert"><?= escapeHtml($erreurs['id_veterinaire']) ?></p>
        <?php else: ?>
            <p class="card-desc">Cette consultation sera automatiquement associée à votre compte vétérinaire.</p>
        <?php endif; ?>
        <div class="form-footer">
            <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>consultations">Annuler</a>
            <button class="btn" type="submit">Enregistrer</button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
