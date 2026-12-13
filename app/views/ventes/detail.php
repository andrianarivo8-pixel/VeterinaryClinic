<?php

declare(strict_types=1);

/** @var \App\Model\Vente $vente */
/** @var string $base_url */

$title = 'Vente #' . $vente->id() . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">VENTES ET ENCAISSEMENTS</span>
        <h1 class="page-title">Vente #<?= $vente->id() ?></h1>
        <p class="page-subtitle">Enregistrée le <?= escapeHtml($vente->date_vente) ?></p>
    </div>
    <div>
        <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>ventes">← Retour</a>
        <a class="btn" href="<?= escapeHtml($base_url) ?>ventes/<?= $vente->id() ?>/modifier">Modifier</a>
    </div>
</div>
<section class="card">
    <div class="card-head">
        <div><h2 class="card-title">Informations de la vente</h2><p class="card-desc">Propriétaire et récapitulatif des articles vendus.</p></div>
    </div>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Propriétaire</div><div class="value"><?= escapeHtml(trim((string) $vente->prenom_proprietaire . ' ' . (string) $vente->nom_proprietaire) ?: 'Non associé') ?></div></div>
        <div class="detail-item"><div class="label">Date</div><div class="value"><?= escapeHtml($vente->date_vente) ?></div></div>
        <div class="detail-item"><div class="label">Nombre d’articles</div><div class="value"><?= count($vente->lignes) ?></div></div>
        <div class="detail-item"><div class="label">Total</div><div class="value"><?= number_format((int) $vente->total, 0, ',', ' ') ?> Ar</div></div>
    </div>
</section>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Articles vendus</h2><p class="card-desc">Prix unitaires enregistrés au moment de la vente.</p></div></div>
    <?php if ($vente->lignes === []): ?>
        <div class="empty-state"><h3>Aucun article dans cette vente</h3></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                <tbody>
                <?php foreach ($vente->lignes as $ligne): ?>
                    <tr>
                        <td><strong><?= escapeHtml($ligne['nom_produit']) ?></strong></td>
                        <td><?= (int) $ligne['quantite'] ?></td>
                        <td><?= number_format((int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                        <td><?= number_format((int) $ligne['total'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3">Total</th><th><?= number_format((int) $vente->total, 0, ',', ' ') ?> Ar</th></tr></tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
