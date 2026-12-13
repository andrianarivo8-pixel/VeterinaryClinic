<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var \App\Model\Utilisateur $utilisateur
 * @var array<int, array{
 *     id_consultation:int,
 *     nom_animal:string,
 *     sexe:string|null,
 *     date_consultation:string,
 *     symptomes:string|null,
 *     diagnostique:string|null,
 *     observations:string|null,
 *     prix_consultation:int,
 *     prescriptions:array<int, array{medicament:string, posologie:string|null, duree:string|null}>
 * }> $consultations
 * @var string $retour_query
 * @var array<int, array{libelle:string, url?:string}> $fil_ariane
 */
$title = trim((string) $utilisateur->prenom . ' ' . (string) $utilisateur->nom) . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE UTILISATEUR</span>
        <h1 class="page-title"><?= escapeHtml($utilisateur->prenom) ?> <?= escapeHtml($utilisateur->nom) ?></h1>
        <p class="page-subtitle">Fiche vétérinaire #<?= (int) $utilisateur->id_utilisateur ?></p>
    </div>
    <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>veterinaires<?= $retour_query !== '' ? '?' . escapeHtml($retour_query) : '' ?>">← Retour aux vétérinaires</a>
</div>
<div class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Coordonnées</h2>
            <p class="card-desc">Informations de contact du véterinaire</p>
        </div>
    </div>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($utilisateur->nom) ?></div></div>
        <div class="detail-item"><div class="label">Prénom</div><div class="value"><?= escapeHtml($utilisateur->prenom) ?></div></div>
        <div class="detail-item"><div class="label">E-mail</div><div class="value"><?= escapeHtml($utilisateur->mail ?: 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">Spécialités</div><div class="value"><?= escapeHtml($utilisateur->specialite ?: 'Non renseignée') ?></div></div>
    </div>
</div>
<div class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Consultations associées (<?= count($consultations) ?>)</h2>
            <p class="card-desc">Consultations rattachées à ce vétérinaire</p>
        </div>
    </div>
    <?php if (count($consultations) === 0): ?>
        <div class="empty-state"><p>Aucune consultation associée à ce vétérinaire.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Nom Animaux</th>
                    <th scope="col">Date de consultation</th>
                    <th scope="col">Détail</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($consultations as $consultation): ?>
                <tr>
                    <td><strong><?= escapeHtml($consultation['nom_animal']) ?></strong></td>
                    <td><?= escapeHtml($consultation['date_consultation'] ?: '—') ?></td>
                    <td>
                        <details class="consultation-disclosure">
                            <summary class="text-link">Voir les détails</summary>
                            <div class="consultation-details">
                                <dl>
                                    <div><dt>Sexe</dt><dd><?= escapeHtml($consultation['sexe'] ?: 'Non renseigné') ?></dd></div>
                                    <div><dt>Symptômes</dt><dd><?= escapeHtml($consultation['symptomes'] ?: 'Non renseignés') ?></dd></div>
                                    <div><dt>Diagnostic</dt><dd><?= escapeHtml($consultation['diagnostique'] ?: 'Non renseigné') ?></dd></div>
                                    <div><dt>Observations</dt><dd><?= escapeHtml($consultation['observations'] ?: 'Aucune') ?></dd></div>
                                    <div><dt>Tarif</dt><dd><?= number_format($consultation['prix_consultation'], 0, ',', ' ') ?> Ar</dd></div>
                                </dl>
                                <div class="prescription-details">
                                    <strong>Prescriptions</strong>
                                    <?php if ($consultation['prescriptions'] === []): ?>
                                        <p>Aucune prescription enregistrée.</p>
                                    <?php else: ?>
                                        <ul>
                                            <?php foreach ($consultation['prescriptions'] as $prescription): ?>
                                                <li>
                                                    <strong><?= escapeHtml($prescription['medicament']) ?></strong>
                                                    <?php if ($prescription['posologie'] !== null && $prescription['posologie'] !== ''): ?>
                                                        — <?= escapeHtml($prescription['posologie']) ?>
                                                    <?php endif; ?>
                                                    <?php if ($prescription['duree'] !== null && $prescription['duree'] !== ''): ?>
                                                        (<?= escapeHtml($prescription['duree']) ?>)
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
