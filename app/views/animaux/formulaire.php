<?php

declare(strict_types=1);

/** @var string $titre */
/** @var string $action */
/** @var array<string,mixed> $animal */
/** @var array<int,int> $ids_proprietaires */
/** @var array<int,array<string,mixed>> $proprietaires */
/** @var array<int,array<string,mixed>> $especes */
/** @var array<int,array<string,mixed>> $races */
/** @var array<string,string> $erreurs */
/** @var string $base_url */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">DOSSIER ANIMAL</span>
        <h1 class="page-title"><?= escapeHtml($titre) ?></h1>
        <p class="page-subtitle">Renseignez l'identité de l'animal et ses propriétaires.</p>
    </div>
</div>
<section class="card form-card">
    <?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?>
    <form action="<?= escapeHtml($action) ?>" method="post" data-loading-form>
        <div class="form-grid">
            <div class="field">
                <label for="nom">Nom *</label>
                <input id="nom" name="nom" value="<?= escapeHtml($animal['nom'] ?? '') ?>" required>
                <?php if (isset($erreurs['nom'])): ?><p class="form-error"><?= escapeHtml($erreurs['nom']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="naissance">Date de naissance</label>
                <input id="naissance" name="naissance" type="date" value="<?= escapeHtml($animal['naissance'] ?? '') ?>">
                <?php if (isset($erreurs['naissance'])): ?><p class="form-error"><?= escapeHtml($erreurs['naissance']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="espece">Espèce</label>
                <select id="espece" name="id_espece">
                    <option value="">Sélectionner une espèce</option>
                    <?php foreach ($especes as $espece): ?><option value="<?= (int) $espece['id_espece'] ?>"><?= escapeHtml($espece['nom']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="id_race">Race</label>
                <select id="id_race" name="id_race">
                    <option value="">Sélectionner une race</option>
                    <?php foreach ($races as $race): ?><option value="<?= (int) $race['id_race'] ?>" <?= (string) ($animal['id_race'] ?? '') === (string) $race['id_race'] ? 'selected' : '' ?>><?= escapeHtml($race['nom']) ?></option><?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['id_race'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_race']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="sexe">Sexe</label>
                <select id="sexe" name="sexe">
                    <option value="">Non renseigné</option>
                    <?php foreach (['Male', 'Femelle'] as $sexe): ?><option value="<?= $sexe ?>" <?= ($animal['sexe'] ?? '') === $sexe ? 'selected' : '' ?>><?= $sexe ?></option><?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['sexe'])): ?><p class="form-error"><?= escapeHtml($erreurs['sexe']) ?></p><?php endif; ?>
            </div>
            <div class="field field-full">
                <div class="field-label-row">
                    <label for="recherche-proprietaire">Propriétaire(s) *</label>
                    <span class="selection-meta"><span class="selection-count" data-owner-count>0 sélectionné</span><span class="owner-visible-count" data-owner-visible></span></span>
                </div>
                <div class="owner-search-row">
                    <select class="owner-search-type" aria-label="Critère de recherche" data-owner-search-type>
                        <option value="name">Nom ou prénom</option>
                        <option value="phone">Téléphone</option>
                        <option value="id">Identifiant</option>
                    </select>
                    <input id="recherche-proprietaire" class="owner-search" type="search" placeholder="Ex. Rakoto ou Nadia…" data-owner-search>
                    <button class="btn btn-sm" type="button" data-owner-search-button>Rechercher</button>
                    <button class="btn btn-outline btn-sm" type="button" data-owner-search-reset>Réinitialiser</button>
                </div>
                <div class="owner-checks" id="owner-options">
                <?php foreach ($proprietaires as $proprietaire): ?>
                    <?php $nomComplet = $proprietaire['prenom'] . ' ' . $proprietaire['nom']; ?>
                    <label class="check-option" data-owner-option data-name="<?= escapeHtml(strtolower($nomComplet)) ?>" data-phone="<?= escapeHtml(strtolower((string) ($proprietaire['telephone'] ?? ''))) ?>" data-id="<?= (int) $proprietaire['id_proprietaire'] ?>">
                        <input type="checkbox" name="proprietaires[]" value="<?= (int) $proprietaire['id_proprietaire'] ?>" <?= in_array((int) $proprietaire['id_proprietaire'], $ids_proprietaires, true) ? 'checked' : '' ?>>
                        <span><strong><?= escapeHtml($nomComplet) ?></strong><small>#<?= (int) $proprietaire['id_proprietaire'] ?> · <?= escapeHtml($proprietaire['telephone'] ?: 'Téléphone non renseigné') ?></small></span>
                    </label>
                <?php endforeach; ?>
                </div>
                <p class="owner-no-result" data-owner-no-result hidden>Aucun propriétaire ne correspond à cette recherche.</p>
                <?php if (isset($erreurs['proprietaires'])): ?><p class="form-error"><?= escapeHtml($erreurs['proprietaires']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="form-footer">
            <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>animaux">Annuler</a>
            <button class="btn" type="submit">Enregistrer</button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
