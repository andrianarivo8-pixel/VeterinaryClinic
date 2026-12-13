<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array<int, \App\Model\Consultation> $consultations
 * @var string $recherche
 * @var string $tri
 * @var string $ordre
 * @var int $page
 * @var int $total
 * @var int $total_pages
 */

$title = 'Consultations — Docteur Pet';
$peutGerer = isset($autorisation)
    && $autorisation instanceof \App\Utils\Authorization
    && $autorisation->aPermission('consultations.gerer');
$colonnes = [
    'nom_animal' => 'Animal',
    'date_consultation' => 'Date',
    'diagnostique' => 'Diagnostic',
    'prix_consultation' => 'Tarif',
];
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE VÉTÉRINAIRE</span>
        <h1 class="page-title">Consultations</h1>
        <p class="page-subtitle">
            <?= (int) $total ?> consultation<?= $total === 1 ? '' : 's' ?> enregistrée<?= $total === 1 ? '' : 's' ?>.
            <?php if ($total > 0): ?> · Page <?= (int) $page ?> / <?= (int) $total_pages ?><?php endif; ?>
        </p>
    </div>
    <?php if ($peutGerer): ?>
        <a class="btn" href="<?= escapeHtml($base_url) ?>consultations/nouveau">＋ Nouvelle consultation</a>
    <?php endif; ?>
</div>
<section class="card">
    <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>consultations" role="search">
        <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Animal, vétérinaire ou diagnostic…" aria-label="Rechercher une consultation">
        <input type="hidden" name="tri" value="<?= escapeHtml($tri) ?>">
        <input type="hidden" name="ordre" value="<?= escapeHtml($ordre) ?>">
        <button class="btn btn-sm" type="submit">Rechercher</button>
        <?php if ($recherche !== ''): ?>
            <a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>consultations">Réinitialiser</a>
        <?php endif; ?>
    </form>
</section>
<section class="card">
    <?php if ($consultations === []): ?>
        <div class="empty-state">
            <h3>Aucune consultation trouvée</h3>
            <p><?= $recherche !== '' ? 'Modifiez votre recherche ou réinitialisez le filtre.' : 'Aucune consultation enregistrée pour le moment.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach ($colonnes as $cle => $libelle): ?>
                            <?php
                            $prochainOrdre = $tri === $cle && $ordre === 'ASC' ? 'DESC' : 'ASC';
                            $queryTri = http_build_query([
                                'q' => $recherche,
                                'tri' => $cle,
                                'ordre' => $prochainOrdre,
                            ]);
                            ?>
                            <th scope="col">
                                <a href="<?= escapeHtml($base_url) ?>consultations?<?= escapeHtml($queryTri) ?>">
                                    <?= escapeHtml($libelle) ?>
                                    <?php if ($tri === $cle): ?><span aria-hidden="true"><?= $ordre === 'ASC' ? '▲' : '▼' ?></span><?php endif; ?>
                                </a>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col">Vétérinaire</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($consultations as $consultation): ?>
                        <tr>
                            <td><strong><?= escapeHtml($consultation->nom_animal) ?></strong></td>
                            <td><?= escapeHtml($consultation->date_consultation) ?></td>
                            <td><?= escapeHtml($consultation->diagnostique ?: '—') ?></td>
                            <td><?= number_format((int) $consultation->prix_consultation, 0, ',', ' ') ?> Ar</td>
                            <td><?= escapeHtml(trim((string) $consultation->prenom_veterinaire . ' ' . (string) $consultation->nom_veterinaire)) ?></td>
                            <td><a class="text-link" href="<?= escapeHtml($base_url) ?>consultations/<?= $consultation->id() ?>">Détail →</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des consultations">
                <?php for ($numero = 1; $numero <= $total_pages; $numero++): ?>
                    <?php if ($numero === $page): ?>
                        <span class="page-link active" aria-current="page"><?= $numero ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?= escapeHtml($base_url) ?>consultations?<?= escapeHtml(http_build_query([
                            'q' => $recherche,
                            'tri' => $tri,
                            'ordre' => $ordre,
                            'page' => $numero,
                        ])) ?>"><?= $numero ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
