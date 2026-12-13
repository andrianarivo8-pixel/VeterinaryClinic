<?php

declare(strict_types=1);

/** @var array<int,\App\Model\Appointment> $rendezvous */
/** @var string $base_url */
/** @var string $recherche */
/** @var string $statut_filtre */
/** @var string $date_filtre */
/** @var array<int,string> $statuts */
/** @var int $page */
/** @var int $total */
/** @var int $total_pages */

$title = 'Rendez-vous — Docteur Pet';
$peutGerer = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization && $autorisation->aPermission('rendezvous.gerer');
ob_start();
?>
<div class="welcome-row">
    <div><span class="eyebrow">ESPACE UTILISATEUR</span><h1 class="page-title">Rendez-vous</h1><p class="page-subtitle"><?= (int) $total ?> rendez-vous enregistré<?= $total === 1 ? '' : 's' ?>.</p></div>
    <?php if ($peutGerer): ?><a class="btn" href="<?= escapeHtml($base_url) ?>rendezvous/nouveau">＋ Nouveau rendez-vous</a><?php endif; ?>
</div>
<section class="card">
    <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>rendezvous">
        <input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Animal, propriétaire ou vétérinaire…" aria-label="Rechercher">
        <input type="date" name="date" value="<?= escapeHtml($date_filtre) ?>" aria-label="Filtrer par date">
        <select name="statut" aria-label="Filtrer par statut"><option value="">Tous les statuts</option><?php foreach ($statuts as $statut): ?><option value="<?= escapeHtml($statut) ?>" <?= $statut_filtre === $statut ? 'selected' : '' ?>><?= escapeHtml($statut) ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm" type="submit">Rechercher</button>
        <?php if ($recherche !== '' || $date_filtre !== '' || $statut_filtre !== ''): ?><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>rendezvous">Réinitialiser</a><?php endif; ?>
    </form>
</section>
<section class="card">
    <?php if ($rendezvous === []): ?>
        <div class="empty-state"><div class="empty-icon" aria-hidden="true">📅</div><h3>Aucun rendez-vous trouvé</h3><p>Modifiez vos filtres<?= $peutGerer ? ' ou planifiez un nouveau rendez-vous' : '' ?>.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Date / heure</th><th>Animal</th><th>Propriétaire(s)</th><th>Vétérinaire</th><th>Motif</th><th>Statut</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($rendezvous as $rdv): ?>
            <?php $classe = $rdv->statut === 'Annulé' ? 'badge-red' : ($rdv->statut === 'Confirmé' || $rdv->statut === 'Honoré' ? 'badge-green' : 'badge-orange'); ?>
            <?php $timestamp = strtotime((string) $rdv->date_rendezvous); $dateAffichee = $timestamp === false ? (string) $rdv->date_rendezvous : date('d/m/Y H:i', $timestamp); ?>
            <tr><td><?= escapeHtml($dateAffichee) ?></td><td><strong><?= escapeHtml($rdv->animal) ?></strong></td><td><?= escapeHtml(trim((string) $rdv->proprietaire_prenom . ' ' . (string) $rdv->proprietaire_nom)) ?></td><td><?= escapeHtml(trim((string) $rdv->veterinaire_prenom . ' ' . (string) $rdv->veterinaire_nom)) ?></td><td><?= escapeHtml($rdv->motif ?: '—') ?></td><td><span class="badge <?= $classe ?>"><?= escapeHtml($rdv->statut) ?></span></td><td><a class="text-link" href="<?= escapeHtml($base_url) ?>rendezvous/<?= $rdv->id() ?>">Voir →</a></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($total_pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($numero = 1; $numero <= $total_pages; $numero++): ?><?php if ($numero === $page): ?><span class="page-link active"><?= $numero ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>rendezvous?<?= escapeHtml(http_build_query(['q' => $recherche, 'date' => $date_filtre, 'statut' => $statut_filtre, 'page' => $numero])) ?>"><?= $numero ?></a><?php endif; ?><?php endfor; ?></nav><?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
