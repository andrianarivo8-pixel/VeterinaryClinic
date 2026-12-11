<?php

declare(strict_types=1);

/** @var \App\Model\Animal $animal */
/** @var array<int,array<string,mixed>> $proprietaires */
/** @var array<int,array<string,mixed>> $historique */
/** @var string $base_url */

$title = (string) $animal->nom . ' — Docteur Pet';
$peutGerer = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization && $autorisation->aPermission('animaux.gerer');
$peutVoirHistorique = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization && $autorisation->aPermission('historique_medical.consulter');
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">FICHE ANIMAL</span>
        <h1 class="page-title"><?= escapeHtml($animal->nom) ?></h1>
        <p class="page-subtitle">Dossier animal #<?= $animal->id() ?></p>
    </div>
    <div>
        <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>animaux">← Retour</a>
        <?php if ($peutGerer): ?><a class="btn" href="<?= escapeHtml($base_url) ?>animaux/<?= $animal->id() ?>/modifier">Modifier</a>
        <form class="form-archiver" data-confirmation="Voulez-vous vraiment archiver cet animal ?" action="<?= escapeHtml($base_url) ?>animaux/<?= $animal->id() ?>/archiver" method="post" style="display:inline">
            <button class="btn btn-danger" type="submit">Archiver</button>
        </form><?php endif; ?>
    </div>
</div>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Informations générales</h2><p class="card-desc">Identité et caractéristiques</p></div></div>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($animal->nom) ?></div></div>
        <div class="detail-item"><div class="label">Espèce</div><div class="value"><?= escapeHtml($animal->espece ?: 'Non renseignée') ?></div></div>
        <div class="detail-item"><div class="label">Race</div><div class="value"><?= escapeHtml($animal->race ?: 'Non renseignée') ?></div></div>
        <div class="detail-item"><div class="label">Sexe</div><div class="value"><?= escapeHtml($animal->sexe ?: 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">Naissance</div><div class="value"><?= escapeHtml($animal->naissance ?: 'Non renseignée') ?></div></div>
    </div>
</section>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Propriétaire(s)</h2><p class="card-desc">Les personnes rattachées à cet animal</p></div></div>
    <?php if ($proprietaires === []): ?><div class="empty-state"><p>Aucun propriétaire associé.</p></div><?php else: ?>
        <div class="owner-list"><?php foreach ($proprietaires as $proprietaire): ?><span class="badge badge-green"><?= escapeHtml($proprietaire['prenom'] . ' ' . $proprietaire['nom']) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
</section>
<?php if ($peutVoirHistorique): ?><section class="card">
    <div class="card-head"><div><h2 class="card-title">Historique médical</h2><p class="card-desc">Consultations et vaccinations enregistrées</p></div></div>
    <?php if ($historique === []): ?><div class="empty-state"><p>Aucun événement médical enregistré.</p></div><?php else: ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Vétérinaire</th></tr></thead><tbody>
        <?php foreach ($historique as $evenement): ?><tr><td><?= escapeHtml($evenement['date_evenement']) ?></td><td><span class="badge badge-gray"><?= escapeHtml($evenement['type_evenement']) ?></span></td><td><?= escapeHtml($evenement['description'] ?: '—') ?></td><td><?= escapeHtml($evenement['veterinaire'] ?: '—') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section><?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
