<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array<int, \App\Model\Utilisateur> $utilisateurs
 * @var string $recherche
 * @var string $tri
 * @var string $ordre
 * @var int $page
 * @var int $total
 * @var int $total_pages
 * @var string $query_retour
 * @var array<int, array{libelle:string, url?:string}> $fil_ariane
 */

$title = 'Vétérinaires — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title">Vétérinaires</h1>
        <p class="page-subtitle">
            <?= (int) $total ?> <?= (int) $total === 1 ? 'vétérinaire trouvé' : 'vétérinaires trouvés' ?>
            <?php if ((int) $total > 0): ?> · Page <?= (int) $page ?> / <?= (int) $total_pages ?><?php endif; ?>
        </p>
    </div>
</div>
<section class="card">
    <div class="toolbar">
        <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>veterinaires" role="search">
            <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Nom, prénom" aria-label="Rechercher un vétérinaire">
            <input type="hidden" name="tri" value="<?= escapeHtml($tri) ?>">
            <input type="hidden" name="ordre" value="<?= escapeHtml($ordre) ?>">
            <button class="btn" type="submit">Rechercher</button>
            <?php if ($recherche !== ''): ?><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>veterinaires">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (count($utilisateurs) === 0): ?>
        <div class="empty-state">
            <?php if ($recherche !== ''): ?>
                <p>Aucun vétérinaire ne correspond à « <?= escapeHtml($recherche) ?> ».</p>
                <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>veterinaires">Afficher tous les vétérinaires</a>
            <?php else: ?>
                <p>Aucun vétérinaire enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php
        $colonnes = ['nom' => 'Nom', 'prenom' => 'Prénom', 'mail' => 'E-mail'];
        ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr>
                <?php foreach ($colonnes as $cle => $libelle): ?>
                    <?php $actif = $tri === $cle; $prochainOrdre = $actif && $ordre === 'ASC' ? 'DESC' : 'ASC'; ?>
                    <th scope="col"><a href="<?= escapeHtml($base_url) ?>veterinaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $cle, 'ordre' => $prochainOrdre, 'page' => 1]), ENT_QUOTES, 'UTF-8') ?>"><?= escapeHtml($libelle) ?><?php if ($actif): ?> <span aria-hidden="true"><?= $ordre === 'ASC' ? '▲' : '▼' ?></span><?php endif; ?></a></th>
                <?php endforeach; ?>
                <th>Détail</th>
            </tr></thead>
            <tbody>
            <?php foreach ($utilisateurs as $utilisateur): ?>
                <tr>
                    <td><strong><?= escapeHtml($utilisateur->nom) ?></strong></td>
                    <td><?= escapeHtml($utilisateur->prenom) ?></td>
                    <td><?= escapeHtml($utilisateur->mail ?: '—') ?></td>
                    <td><a class="text-link" href="<?= escapeHtml($base_url) ?>veterinaires/<?= (int) $utilisateur->id_utilisateur ?><?= $query_retour !== '' ? '?' . escapeHtml($query_retour) : '' ?>">Consulter</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <?php if ((int) $total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des vétérinaires">
                <?php if ((int) $page > 1): ?><a class="page-link" href="<?= escapeHtml($base_url) ?>veterinaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => (int) $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php else: ?><span class="page-link disabled">← Précédent</span><?php endif; ?>
                <?php for ($num = 1; $num <= (int) $total_pages; $num++): ?>
                    <?php if ($num === (int) $page): ?><span class="page-link active" aria-current="page"><?= $num ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>veterinaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => $num]), ENT_QUOTES, 'UTF-8') ?>"><?= $num ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ((int) $page < (int) $total_pages): ?><a class="page-link" href="<?= escapeHtml($base_url) ?>veterinaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => (int) $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php else: ?><span class="page-link disabled">Suivant →</span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
?>