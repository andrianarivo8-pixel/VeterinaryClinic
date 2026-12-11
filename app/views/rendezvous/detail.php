<?php

declare(strict_types=1);

/** @var \App\Model\Appointment $rendezvous */
/** @var string $base_url */

$title = 'Rendez-vous — Docteur Pet';
$peutGerer = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization && $autorisation->aPermission('rendezvous.gerer');
$timestamp = strtotime((string) $rendezvous->date_rendezvous);
$dateAffichee = $timestamp === false ? (string) $rendezvous->date_rendezvous : date('d/m/Y à H:i', $timestamp);
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">FICHE RENDEZ-VOUS</span><h1 class="page-title"><?= escapeHtml($rendezvous->animal) ?></h1><p class="page-subtitle">Rendez-vous #<?= $rendezvous->id() ?></p></div><div><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>rendezvous">← Retour</a><?php if ($peutGerer): ?><a class="btn" href="<?= escapeHtml($base_url) ?>rendezvous/<?= $rendezvous->id() ?>/modifier">Modifier</a><?php if ($rendezvous->statut !== 'Annulé'): ?><form class="form-archiver" data-confirmation="Voulez-vous vraiment annuler ce rendez-vous ?" action="<?= escapeHtml($base_url) ?>rendezvous/<?= $rendezvous->id() ?>/annuler" method="post" style="display:inline"><button class="btn btn-danger" type="submit">Annuler</button></form><?php endif; ?><?php endif; ?></div></div>
<section class="card"><div class="card-head"><div><h2 class="card-title">Informations du rendez-vous</h2><p class="card-desc">Détails de la planification</p></div></div><div class="detail-grid">
    <div class="detail-item"><div class="label">Date et heure</div><div class="value"><?= escapeHtml($dateAffichee) ?></div></div>
    <div class="detail-item"><div class="label">Animal</div><div class="value"><?= escapeHtml($rendezvous->animal) ?></div></div>
    <div class="detail-item"><div class="label">Propriétaire(s)</div><div class="value"><?= escapeHtml(trim((string) $rendezvous->proprietaire_prenom . ' ' . (string) $rendezvous->proprietaire_nom)) ?></div></div>
    <div class="detail-item"><div class="label">Vétérinaire</div><div class="value"><?= escapeHtml(trim((string) $rendezvous->veterinaire_prenom . ' ' . (string) $rendezvous->veterinaire_nom)) ?></div></div>
    <div class="detail-item"><div class="label">Statut</div><div class="value"><?= escapeHtml($rendezvous->statut) ?></div></div>
    <div class="detail-item"><div class="label">Motif</div><div class="value"><?= escapeHtml($rendezvous->motif ?: 'Non renseigné') ?></div></div>
</div></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
