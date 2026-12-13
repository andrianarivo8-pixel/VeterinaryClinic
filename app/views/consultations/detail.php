<?php

declare(strict_types=1);

/** @var \App\Model\Consultation $consultation */
/** @var string $base_url */

$title = 'Consultation #' . $consultation->id() . ' — Docteur Pet';
$peutGerer = isset($autorisation)
    && $autorisation instanceof \App\Utils\Authorization
    && $autorisation->aPermission('consultations.gerer');
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">DOSSIER MÉDICAL</span>
        <h1 class="page-title"><?= escapeHtml($consultation->nom_animal) ?></h1>
        <p class="page-subtitle">Consultation #<?= $consultation->id() ?></p>
    </div>
    <div>
        <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>consultations">← Retour à la liste</a>
        <?php if ($peutGerer): ?>
            <a class="btn" href="<?= escapeHtml($base_url) ?>consultations/<?= $consultation->id() ?>/modifier">Modifier</a>
        <?php endif; ?>
    </div>
</div>
<section class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Informations de consultation</h2>
            <p class="card-desc">Détails de l’examen et de son suivi.</p>
        </div>
    </div>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Animal</div><div class="value"><?= escapeHtml($consultation->nom_animal) ?></div></div>
        <div class="detail-item"><div class="label">Sexe</div><div class="value"><?= escapeHtml($consultation->sexe ?: 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">Date</div><div class="value"><?= escapeHtml($consultation->date_consultation) ?></div></div>
        <div class="detail-item"><div class="label">Vétérinaire</div><div class="value"><?= escapeHtml(trim((string) $consultation->prenom_veterinaire . ' ' . (string) $consultation->nom_veterinaire)) ?></div></div>
        <div class="detail-item"><div class="label">Tarif</div><div class="value"><?= number_format((int) $consultation->prix_consultation, 0, ',', ' ') ?> Ar</div></div>
        <div class="detail-item"><div class="label">Symptômes</div><div class="value"><?= nl2br(escapeHtml($consultation->symptomes ?: 'Non renseignés')) ?></div></div>
        <div class="detail-item"><div class="label">Diagnostic</div><div class="value"><?= nl2br(escapeHtml($consultation->diagnostique ?: 'Non renseigné')) ?></div></div>
        <div class="detail-item"><div class="label">Observations</div><div class="value"><?= nl2br(escapeHtml($consultation->observations ?: 'Aucune')) ?></div></div>
    </div>
</section>
<section class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Prescriptions</h2>
            <p class="card-desc">Médicaments associés à cette consultation.</p>
        </div>
    </div>
    <?php if ($consultation->prescriptions === []): ?>
        <div class="empty-state"><p>Aucune prescription enregistrée.</p></div>
    <?php else: ?>
        <ul>
            <?php foreach ($consultation->prescriptions as $prescription): ?>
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
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
