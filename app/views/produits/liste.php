<?php

declare(strict_types=1);

/** @var array<int,\App\Model\Product> $produits */
/** @var string $base_url */
/** @var string $recherche */
/** @var bool $stock_faible */
/** @var int $page */
/** @var int $total */
/** @var int $total_pages */

$title = 'Produits — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">GESTION DU STOCK</span><h1 class="page-title">Produits</h1><p class="page-subtitle"><?= (int) $total ?> produit<?= $total === 1 ? '' : 's' ?> enregistré<?= $total === 1 ? '' : 's' ?>.</p></div><a class="btn" href="<?= escapeHtml($base_url) ?>produits/nouveau">＋ Nouveau produit</a></div>
<section class="card"><form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>produits"><input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Nom ou description…" aria-label="Rechercher un produit"><label class="check-option"><input type="checkbox" name="stock_faible" value="1" <?= $stock_faible ? 'checked' : '' ?>> Stock faible ou épuisé</label><button class="btn btn-sm" type="submit">Rechercher</button><?php if ($recherche !== '' || $stock_faible): ?><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>produits">Réinitialiser</a><?php endif; ?></form></section>
<section class="card"><?php if ($produits === []): ?><div class="empty-state"><div class="empty-icon" aria-hidden="true">▤</div><h3>Aucun produit trouvé</h3><p>Modifiez la recherche ou ajoutez un produit.</p></div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Produit</th><th>Description</th><th>Prix unitaire</th><th>Stock</th><th>Action</th></tr></thead><tbody><?php foreach ($produits as $produit): ?><tr><td><strong><?= escapeHtml($produit->nom) ?></strong></td><td><?= escapeHtml($produit->description ?: '—') ?></td><td><?= number_format((int) $produit->prix_unitaire, 0, ',', ' ') ?> Ar</td><td><span class="badge <?= (int) $produit->stock === 0 ? 'badge-red' : ((int) $produit->stock <= 5 ? 'badge-orange' : 'badge-green') ?>"><?= (int) $produit->stock ?></span></td><td><a class="text-link" href="<?= escapeHtml($base_url) ?>produits/<?= $produit->id() ?>">Voir →</a></td></tr><?php endforeach; ?></tbody></table></div><?php if ($total_pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($numero = 1; $numero <= $total_pages; $numero++): ?><?php if ($numero === $page): ?><span class="page-link active"><?= $numero ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>produits?<?= escapeHtml(http_build_query(['q' => $recherche, 'stock_faible' => $stock_faible ? 1 : 0, 'page' => $numero])) ?>"><?= $numero ?></a><?php endif; ?><?php endfor; ?></nav><?php endif; ?><?php endif; ?></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
