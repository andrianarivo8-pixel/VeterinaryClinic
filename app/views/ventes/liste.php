<?php

declare(strict_types=1);

/** @var array<int,\App\Model\Vente> $ventes */
/** @var string $base_url */
/** @var string $recherche */
/** @var int $page */
/** @var int $total */
/** @var int $total_pages */

$title = 'Ventes — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">VENTES ET ENCAISSEMENTS</span>
        <h1 class="page-title">Ventes</h1>
        <p class="page-subtitle"><?= (int) $total ?> vente<?= $total === 1 ? '' : 's' ?> enregistrée<?= $total === 1 ? '' : 's' ?>.</p>
    </div>
    <a class="btn" href="<?= escapeHtml($base_url) ?>ventes/nouveau">＋ Nouvelle vente</a>
</div>
<section class="card">
    <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>ventes">
        <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="N° de vente ou propriétaire…" aria-label="Rechercher une vente">
        <button class="btn btn-sm" type="submit">Rechercher</button>
        <?php if ($recherche !== ''): ?><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>ventes">Réinitialiser</a><?php endif; ?>
    </form>
</section>
<section class="card">
    <?php if ($ventes === []): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">▣</div>
            <h3>Aucune vente trouvée</h3>
            <p>Modifiez la recherche ou enregistrez une nouvelle vente.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Vente</th><th>Date</th><th>Propriétaire</th><th>Articles</th><th>Total</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($ventes as $vente): ?>
                    <tr>
                        <td><strong>#<?= $vente->id() ?></strong></td>
                        <td><?= escapeHtml($vente->date_vente) ?></td>
                        <td><?= escapeHtml(trim((string) $vente->prenom_proprietaire . ' ' . (string) $vente->nom_proprietaire) ?: 'Sans propriétaire associé') ?></td>
                        <td><?= (int) $vente->nombre_lignes ?></td>
                        <td><strong><?= number_format((int) $vente->total, 0, ',', ' ') ?> Ar</strong></td>
                        <td><a class="text-link" href="<?= escapeHtml($base_url) ?>ventes/<?= $vente->id() ?>">Détails →</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php for ($numero = 1; $numero <= $total_pages; $numero++): ?>
                    <?php if ($numero === $page): ?>
                        <span class="page-link active"><?= $numero ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?= escapeHtml($base_url) ?>ventes?<?= escapeHtml(http_build_query(['q' => $recherche, 'page' => $numero])) ?>"><?= $numero ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
