<?php

declare(strict_types=1);

/** @var array<int,\App\Model\Animal> $animaux */
/** @var array<int,array<string,mixed>> $proprietaires */
/** @var string $base_url */
/** @var string $recherche */
/** @var int $proprietaire_filtre */
/** @var string $tri */
/** @var string $ordre */
/** @var int $page */
/** @var int $total */
/** @var int $total_pages */
/** @var string $query_retour */

$title = 'Animaux — Docteur Pet';
$peutGerer = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization && $autorisation->aPermission('animaux.gerer');
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title">Animaux</h1>
        <p class="page-subtitle"><?= (int) $total ?> animal<?= (int) $total === 1 ? '' : 'x' ?> enregistré<?= (int) $total === 1 ? '' : 's' ?>.</p>
    </div>
    <?php if ($peutGerer): ?><a class="btn" href="<?= escapeHtml($base_url) ?>animaux/nouveau">＋ Nouvel animal</a><?php endif; ?>
</div>
<section class="card">
    <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>animaux">
        <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Nom, espèce, race ou propriétaire…" aria-label="Rechercher un animal">
        <select name="proprietaire" aria-label="Filtrer par propriétaire">
            <option value="0">Tous les propriétaires</option>
            <?php foreach ($proprietaires as $proprietaire): ?>
                <option value="<?= (int) $proprietaire['id_proprietaire'] ?>" <?= (int) $proprietaire_filtre === (int) $proprietaire['id_proprietaire'] ? 'selected' : '' ?>>
                    <?= escapeHtml($proprietaire['prenom'] . ' ' . $proprietaire['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm" type="submit">Rechercher</button>
        <?php if ($recherche !== '' || $proprietaire_filtre > 0): ?><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>animaux">Réinitialiser</a><?php endif; ?>
    </form>
</section>
<section class="card">
    <?php if ($animaux === []): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">🐾</div>
            <h3>Aucun animal trouvé</h3>
            <p>Modifiez votre recherche ou ajoutez un nouvel animal.</p>
            <?php if ($peutGerer): ?><a class="btn btn-sm" href="<?= escapeHtml($base_url) ?>animaux/nouveau">Ajouter un animal</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Animal</th><th>Espèce</th><th>Race</th><th>Propriétaire(s)</th><th>Sexe</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($animaux as $animal): ?>
                <tr>
                    <td><strong><?= escapeHtml($animal->nom) ?></strong></td>
                    <td><?= escapeHtml($animal->espece ?: '—') ?></td>
                    <td><?= escapeHtml($animal->race ?: '—') ?></td>
                    <td><?= escapeHtml($animal->proprietaires ?: '—') ?></td>
                    <td><?= escapeHtml($animal->sexe ?: '—') ?></td>
                    <td><a class="text-link" href="<?= escapeHtml($base_url) ?>animaux/<?= $animal->id() ?>">Voir la fiche →</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php if ((int) $total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des animaux">
                <?php for ($numero = 1; $numero <= (int) $total_pages; $numero++): ?>
                    <?php if ($numero === (int) $page): ?><span class="page-link active"><?= $numero ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>animaux?<?= escapeHtml(http_build_query(['q' => $recherche, 'proprietaire' => $proprietaire_filtre, 'page' => $numero])) ?>"><?= $numero ?></a><?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
