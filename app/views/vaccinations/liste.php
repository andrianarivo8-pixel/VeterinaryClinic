<?php

declare(strict_types=1);

/** @var array<int,\App\Model\Vaccination> $vaccinations */
/** @var string $base_url */
/** @var string $recherche */
/** @var bool $rappels */
/** @var int $page */
/** @var int $total */
/** @var int $total_pages */

$title = 'Vaccinations — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">SUIVI MÉDICAL</span><h1 class="page-title">Vaccinations</h1><p class="page-subtitle"><?= (int) $total ?> vaccination<?= $total === 1 ? '' : 's' ?> enregistrée<?= $total === 1 ? '' : 's' ?>.</p></div><a class="btn" href="<?= escapeHtml($base_url) ?>vaccinations/nouveau">＋ Nouvelle vaccination</a></div>
<section class="card"><form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>vaccinations"><input type="search" name="q" value="<?= escapeHtml($recherche) ?>" placeholder="Animal ou vaccin…" aria-label="Rechercher"><label class="check-option"><input type="checkbox" name="rappels" value="1" <?= $rappels ? 'checked' : '' ?>> Rappels à venir</label><button class="btn btn-sm" type="submit">Rechercher</button><?php if ($recherche !== '' || $rappels): ?><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>vaccinations">Réinitialiser</a><?php endif; ?></form></section>
<section class="card"><?php if ($vaccinations === []): ?><div class="empty-state"><div class="empty-icon" aria-hidden="true">✚</div><h3>Aucune vaccination trouvée</h3><p>Modifiez la recherche ou ajoutez une vaccination.</p></div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Animal</th><th>Vaccin</th><th>Date</th><th>Prochain rappel</th><th>Vétérinaire</th><th>Action</th></tr></thead><tbody><?php foreach ($vaccinations as $vaccination): ?><tr><td><strong><?= escapeHtml($vaccination->animal) ?></strong></td><td><?= escapeHtml($vaccination->vaccin) ?></td><td><?= escapeHtml($vaccination->date_vaccination) ?></td><td><?= escapeHtml($vaccination->date_rappel ?: 'Non planifié') ?></td><td><?= escapeHtml($vaccination->veterinaire) ?></td><td><a class="text-link" href="<?= escapeHtml($base_url) ?>vaccinations/<?= $vaccination->id() ?>">Voir →</a></td></tr><?php endforeach; ?></tbody></table></div><?php if ($total_pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($numero = 1; $numero <= $total_pages; $numero++): ?><?php if ($numero === $page): ?><span class="page-link active"><?= $numero ?></span><?php else: ?><a class="page-link" href="<?= escapeHtml($base_url) ?>vaccinations?<?= escapeHtml(http_build_query(['q' => $recherche, 'rappels' => $rappels ? 1 : 0, 'page' => $numero])) ?>"><?= $numero ?></a><?php endif; ?><?php endfor; ?></nav><?php endif; ?><?php endif; ?></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
