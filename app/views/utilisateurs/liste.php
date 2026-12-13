<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array<int,array{id_utilisateur:int,nom:string,prenom:string,mail:string,telephone:?string,statut:string,roles:string}> $utilisateurs
 * @var string $recherche
 * @var string $statut_filtre
 * @var array<int,string> $statuts
 * @var int $page
 * @var int $total
 * @var int $total_pages
 * @var string $query_retour
 * @var array<int,array{libelle:string,url?:string}> $fil_ariane
 */

$title = 'Utilisateurs — Docteur Pet';
$libellesStatuts = [
    'EN_ATTENTE' => 'En attente',
    'ACTIF' => 'Actif',
    'SUSPENDU' => 'Suspendu',
];
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ADMINISTRATION</span>
        <h1 class="page-title">Utilisateurs</h1>
        <p class="page-subtitle">
            <?= (int) $total ?> compte<?= $total === 1 ? '' : 's' ?> · Page <?= (int) $page ?> / <?= (int) $total_pages ?>
        </p>
    </div>
    <a class="btn" href="<?= escapeHtml($base_url) ?>utilisateurs/nouveau">＋ Créer un utilisateur</a>
</div>
<section class="card">
    <div class="toolbar">
        <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>utilisateurs" role="search">
            <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Nom, prénom ou e-mail" aria-label="Rechercher un utilisateur">
            <select name="statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts as $statut): ?>
                    <option value="<?= escapeHtml($statut) ?>" <?= $statut_filtre === $statut ? 'selected' : '' ?>>
                        <?= escapeHtml($libellesStatuts[$statut] ?? $statut) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Filtrer</button>
            <?php if ($recherche !== '' || $statut_filtre !== ''): ?>
                <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>utilisateurs">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>
    <?php if ($utilisateurs === []): ?>
        <div class="empty-state"><p>Aucun utilisateur ne correspond à ces critères.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Utilisateur</th><th>E-mail</th><th>Rôle(s)</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <tr>
                        <td><strong><?= escapeHtml(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></strong></td>
                        <td><?= escapeHtml($utilisateur['mail']) ?></td>
                        <td><?= escapeHtml($utilisateur['roles'] !== '' ? $utilisateur['roles'] : 'Aucun rôle') ?></td>
                        <td><span class="badge <?= $utilisateur['statut'] === 'ACTIF' ? 'badge-green' : 'badge-gray' ?>">
                            <?= escapeHtml($libellesStatuts[$utilisateur['statut']] ?? $utilisateur['statut']) ?>
                        </span></td>
                        <td class="table-actions">
                            <a class="text-link" href="<?= escapeHtml($base_url) ?>utilisateurs/<?= (int) $utilisateur['id_utilisateur'] ?><?= $query_retour !== '' ? '?' . escapeHtml($query_retour) : '' ?>">Détail</a>
                            <a class="text-link" href="<?= escapeHtml($base_url) ?>utilisateurs/<?= (int) $utilisateur['id_utilisateur'] ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des utilisateurs">
                <?php for ($numero = 1; $numero <= $total_pages; $numero++): ?>
                    <?php
                    $parametres = array_filter([
                        'q' => $recherche !== '' ? $recherche : null,
                        'statut' => $statut_filtre !== '' ? $statut_filtre : null,
                        'page' => $numero > 1 ? $numero : null,
                    ], static fn ($value): bool => $value !== null);
                    ?>
                    <?php if ($numero === $page): ?>
                        <span class="page-link active" aria-current="page"><?= $numero ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?= escapeHtml($base_url) ?>utilisateurs?<?= escapeHtml(http_build_query($parametres)) ?>"><?= $numero ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
