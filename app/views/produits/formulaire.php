<?php

declare(strict_types=1);

/** @var string $titre */
/** @var string $action */
/** @var array<string,mixed> $produit */
/** @var array<string,string> $erreurs */
/** @var string $base_url */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">GESTION DU STOCK</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1><p class="page-subtitle">Gérez le prix et la quantité disponible.</p></div></div>
<section class="card form-card"><?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?><form action="<?= escapeHtml($action) ?>" method="post" data-loading-form><div class="form-grid">
<div class="field field-full"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= escapeHtml($produit['nom'] ?? '') ?>" required><?php if (isset($erreurs['nom'])): ?><p class="form-error"><?= escapeHtml($erreurs['nom']) ?></p><?php endif; ?></div>
<div class="field field-full"><label for="description">Description</label><textarea id="description" name="description"><?= escapeHtml($produit['description'] ?? '') ?></textarea></div>
<div class="field"><label for="prix_unitaire">Prix unitaire (Ar) *</label><input id="prix_unitaire" name="prix_unitaire" type="number" min="0" step="1" value="<?= escapeHtml($produit['prix_unitaire'] ?? '') ?>" required><?php if (isset($erreurs['prix_unitaire'])): ?><p class="form-error"><?= escapeHtml($erreurs['prix_unitaire']) ?></p><?php endif; ?></div>
<div class="field"><label for="stock">Stock disponible *</label><input id="stock" name="stock" type="number" min="0" step="1" value="<?= escapeHtml($produit['stock'] ?? '') ?>" required><?php if (isset($erreurs['stock'])): ?><p class="form-error"><?= escapeHtml($erreurs['stock']) ?></p><?php endif; ?></div>
</div><div class="form-footer"><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>produits">Annuler</a><button class="btn" type="submit">Enregistrer</button></div></form></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
