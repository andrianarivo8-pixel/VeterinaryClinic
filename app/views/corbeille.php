<?php

declare(strict_types=1);

/**
 * @var array<int,array<string,mixed>> $proprietaires_archives
 * @var array<int,array<string,mixed>> $animaux_archives
 * @var string $base_url
 */

$title = 'Corbeille — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div><span class="eyebrow">ADMINISTRATION</span><h1 class="page-title">Corbeille</h1><p class="page-subtitle">Les éléments archivés peuvent être restaurés.</p></div>
</div>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Propriétaires archivés</h2><p class="card-desc"><?= count($proprietaires_archives) ?> élément<?= count($proprietaires_archives) === 1 ? '' : 's' ?></p></div></div>
    <?php if ($proprietaires_archives === []): ?>
        <div class="empty-state"><h3>Aucun propriétaire archivé</h3></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Propriétaire</th><th>Téléphone</th><th>E-mail</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($proprietaires_archives as $proprietaire): ?>
                    <tr>
                        <td><strong><?= escapeHtml(trim($proprietaire['prenom'] . ' ' . $proprietaire['nom'])) ?></strong></td>
                        <td><?= escapeHtml($proprietaire['telephone'] ?? '—') ?></td>
                        <td><?= escapeHtml($proprietaire['mail'] ?? '—') ?></td>
                        <td><form action="<?= escapeHtml($base_url) ?>corbeille/proprietaires/<?= (int) $proprietaire['id_proprietaire'] ?>/restaurer" method="post"><button class="btn btn-outline btn-sm" type="submit">Restaurer</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Animaux archivés</h2><p class="card-desc"><?= count($animaux_archives) ?> élément<?= count($animaux_archives) === 1 ? '' : 's' ?></p></div></div>
    <?php if ($animaux_archives === []): ?>
        <div class="empty-state"><h3>Aucun animal archivé</h3></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Animal</th><th>Espèce</th><th>Race</th><th>Sexe</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($animaux_archives as $animal): ?>
                    <tr>
                        <td><strong><?= escapeHtml($animal['nom']) ?></strong></td>
                        <td><?= escapeHtml($animal['espece'] ?? '—') ?></td>
                        <td><?= escapeHtml($animal['race'] ?? '—') ?></td>
                        <td><?= escapeHtml($animal['sexe'] ?? '—') ?></td>
                        <td><form action="<?= escapeHtml($base_url) ?>corbeille/animaux/<?= (int) $animal['id_animal'] ?>/restaurer" method="post"><button class="btn btn-outline btn-sm" type="submit">Restaurer</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
