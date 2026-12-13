<?php

declare(strict_types=1);

/** @var \App\Model\Product $produit */
/** @var string $base_url */

$title = (string) $produit->nom . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">GESTION DU STOCK</span><h1 class="page-title"><?= escapeHtml($produit->nom) ?></h1><p class="page-subtitle">Fiche produit #<?= $produit->id() ?></p></div><div><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>produits">← Retour</a><a class="btn" href="<?= escapeHtml($base_url) ?>produits/<?= $produit->id() ?>/modifier">Modifier</a></div></div>
<section class="card"><div class="card-head"><div><h2 class="card-title">Informations du produit</h2><p class="card-desc">Prix et disponibilité en stock</p></div></div><div class="detail-grid"><div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($produit->nom) ?></div></div><div class="detail-item"><div class="label">Prix unitaire</div><div class="value"><?= number_format((int) $produit->prix_unitaire, 0, ',', ' ') ?> Ar</div></div><div class="detail-item"><div class="label">Stock</div><div class="value"><?= (int) $produit->stock ?></div></div><div class="detail-item"><div class="label">Description</div><div class="value"><?= escapeHtml($produit->description ?: 'Aucune') ?></div></div></div></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
