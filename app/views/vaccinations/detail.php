<?php

declare(strict_types=1);

/** @var \App\Model\Vaccination $vaccination */
/** @var string $base_url */

$title = 'Détail vaccination — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">SUIVI MÉDICAL</span><h1 class="page-title"><?= escapeHtml($vaccination->animal) ?></h1><p class="page-subtitle">Fiche vaccination #<?= $vaccination->id() ?></p></div><div><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>vaccinations">← Retour</a><a class="btn" href="<?= escapeHtml($base_url) ?>vaccinations/<?= $vaccination->id() ?>/modifier">Modifier</a></div></div>
<section class="card"><div class="card-head"><div><h2 class="card-title">Informations de vaccination</h2><p class="card-desc">Détails du vaccin administré</p></div></div><div class="detail-grid">
<div class="detail-item"><div class="label">Animal</div><div class="value"><?= escapeHtml($vaccination->animal) ?></div></div>
<div class="detail-item"><div class="label">Vaccin</div><div class="value"><?= escapeHtml($vaccination->vaccin) ?></div></div>
<div class="detail-item"><div class="label">Date</div><div class="value"><?= escapeHtml($vaccination->date_vaccination) ?></div></div>
<div class="detail-item"><div class="label">Rappel</div><div class="value"><?= escapeHtml($vaccination->date_rappel ?: 'Non planifié') ?></div></div>
<div class="detail-item"><div class="label">Vétérinaire</div><div class="value"><?= escapeHtml($vaccination->veterinaire) ?></div></div>
<div class="detail-item"><div class="label">Observations</div><div class="value"><?= escapeHtml($vaccination->observations ?: 'Aucune') ?></div></div>
</div></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
