<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array<int, \App\Model\Proprietaire> $proprietaires
 * @var string $recherche
 * @var string $tri
 * @var string $ordre
 * @var int $page
 * @var int $total
 * @var int $total_pages
 * @var string $query_retour
 * @var array<int, array{libelle:string, url?:string}> $fil_ariane
 */

$title = 'Propriétaires — Docteur Pet';
ob_start();
?>
<div class="card">
    <div class="toolbar">
        <div>
            <h1>Propriétaires</h1>
            <p class="muted">
                <?= (int) $total ?> <?= (int) $total === 1 ? 'propriétaire trouvé' : 'propriétaires trouvés' ?>
                <?php if ((int) $total > 0): ?> · Page <?= (int) $page ?> / <?= (int) $total_pages ?><?php endif; ?>
            </p>
        </div>
        <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>proprietaires" role="search">
            <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Nom, prénom ou téléphone…" aria-label="Rechercher un propriétaire">
            <input type="hidden" name="tri" value="<?= escapeHtml($tri) ?>">
            <input type="hidden" name="ordre" value="<?= escapeHtml($ordre) ?>">
            <button class="btn" type="submit">Rechercher</button>
            <?php if ($recherche !== ''): ?><a class="btn btn-secondary" href="<?= escapeHtml($base_url) ?>proprietaires">Réinitialiser</a><?php endif; ?>
        </form>
    </div>
        <div>
            <a href="/proprietaires/nouveau">
                Ajouter un propriétaire
            </a>
        </div>

    <?php if (count($proprietaires) === 0): ?>
        <div class="empty-state">
            <?php if ($recherche !== ''): ?>
                <p>Aucun propriétaire ne correspond à « <?= escapeHtml($recherche) ?> ».</p>
                <a class="btn btn-secondary" href="<?= escapeHtml($base_url) ?>proprietaires">Afficher tous les propriétaires</a>
            <?php else: ?>
                <p>Aucun propriétaire enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php
        $colonnes = ['nom' => 'Nom', 'prenom' => 'Prénom', 'telephone' => 'Téléphone', 'mail' => 'E-mail'];
        ?>
        <div class="table-wrap"><table>
            <thead><tr>
                <?php foreach ($colonnes as $cle => $libelle): ?>
                    <?php $actif = $tri === $cle; $prochainOrdre = $actif && $ordre === 'ASC' ? 'DESC' : 'ASC'; ?>
                    <th scope="col"><a href="<?= escapeHtml($base_url) ?>proprietaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $cle, 'ordre' => $prochainOrdre, 'page' => 1]), ENT_QUOTES, 'UTF-8') ?>"><?= escapeHtml($libelle) ?><?php if ($actif): ?> <span aria-hidden="true"><?= $ordre === 'ASC' ? '▲' : '▼' ?></span><?php endif; ?></a></th>
                <?php endforeach; ?>
                <th scope="col">Adresse</th>
                <th scope="col">Détails</th>
                <th>Action</th>
                <th>Archivage</th>
            </tr></thead>
            <tbody>
            <?php foreach ($proprietaires as $proprietaire): ?>
                <tr>
                    <td><strong><?= escapeHtml($proprietaire->nom) ?></strong></td>
                    <td><?= escapeHtml($proprietaire->prenom) ?></td>
                    <td><?= escapeHtml($proprietaire->telephone ?: '—') ?></td>
                    <td><?= escapeHtml($proprietaire->mail ?: '—') ?></td>
                    <td><?= escapeHtml($proprietaire->adresse ?: '—') ?></td>
                    <td><a href="<?= escapeHtml($base_url) ?>proprietaires/<?= (int) $proprietaire->id_proprietaire ?><?= $query_retour !== '' ? '?' . escapeHtml($query_retour) : '' ?>">Consulter</a></td>
                    <td><a href="/proprietaires/<?= $proprietaire->id_proprietaire ?>/modifier">Modifier</a></td>
                    <td><form action="/proprietaires/<?= $proprietaire->id_proprietaire ?>/archiver"
                        method="POST"
                        class="form-archiver">

                        <button type="submit">Archiver</button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <?php if ((int) $total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des propriétaires">
                <?php if ((int) $page > 1): ?><a class="page-link" href="<?= escapeHtml($base_url) ?>proprietaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => (int) $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php else: ?><span class="page-link disabled">← Précédent</span><?php endif; ?>
                <?php for ($num = 1; $num <= (int) $total_pages; $num++): ?>
                    <?php if ($num === (int) $page): ?><span class="page-link active" aria-current="page"><?= $num ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>proprietaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => $num]), ENT_QUOTES, 'UTF-8') ?>"><?= $num ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ((int) $page < (int) $total_pages): ?><a class="page-link" href="<?= escapeHtml($base_url) ?>proprietaires?<?= htmlspecialchars(http_build_query(['q' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => (int) $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php else: ?><span class="page-link disabled">Suivant →</span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
?>

<script nonce="<?= htmlspecialchars($csp_nonce, ENT_QUOTES, 'UTF-8') ?>">
    document.addEventListener('submit', function(event) {
        if (event.target.classList.contains('form-archiver')) {
            if (!confirm('Voulez-vous vraiment archiver ce propriétaire ?')) {
                event.preventDefault();
            }
        }
    });
</script>