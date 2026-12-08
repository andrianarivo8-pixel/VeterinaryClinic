<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var \App\Model\Proprietaire $proprietaire
 * @var array<int, array{id_animal:int, nom:string, naissance:string|null, sexe:string|null, race:string|null, espece:string|null}> $animaux
 * @var string $retour_query
 * @var array<int, array{libelle:string, url?:string}> $fil_ariane
 */
$title = trim((string) $proprietaire->prenom . ' ' . (string) $proprietaire->nom) . ' — Docteur Pet';
ob_start();
?>
<div class="card">
    <p class="muted"><a href="<?= escapeHtml($base_url) ?>proprietaires<?= $retour_query !== '' ? '?' . escapeHtml($retour_query) : '' ?>">← Retour à la liste des propriétaires</a></p>
    <h1><?= escapeHtml($proprietaire->prenom) ?> <?= escapeHtml($proprietaire->nom) ?></h1>
    <p class="muted">Fiche propriétaire #<?= (int) $proprietaire->id_proprietaire ?></p>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($proprietaire->nom) ?></div></div>
        <div class="detail-item"><div class="label">Prénom</div><div class="value"><?= escapeHtml($proprietaire->prenom) ?></div></div>
        <div class="detail-item"><div class="label">Téléphone</div><div class="value"><?= escapeHtml($proprietaire->telephone ?: 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">E-mail</div><div class="value"><?= escapeHtml($proprietaire->mail ?: 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">Adresse</div><div class="value"><?= escapeHtml($proprietaire->adresse ?: 'Non renseignée') ?></div></div>
    </div>
</div>
<div class="card">
    <h2>Animaux associés (<?= count($animaux) ?>)</h2>
    <?php if (count($animaux) === 0): ?>
        <div class="empty-state"><p>Aucun animal associé à ce propriétaire.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Nom</th><th scope="col">Espèce</th><th scope="col">Race</th><th scope="col">Sexe</th><th scope="col">Date de naissance</th></tr></thead>
            <tbody>
            <?php foreach ($animaux as $animal): ?>
                <tr>
                    <td><strong><?= escapeHtml($animal['nom']) ?></strong></td>
                    <td><?= escapeHtml($animal['espece'] ?: '—') ?></td>
                    <td><?= escapeHtml($animal['race'] ?: '—') ?></td>
                    <td><?= escapeHtml($animal['sexe'] ?: '—') ?></td>
                    <td><?= escapeHtml($animal['naissance'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
