<?php

declare(strict_types=1);

/** @var string $titre */
/** @var string $action */
/** @var array<string,mixed> $vaccination */
/** @var array<int,array<string,mixed>> $animaux */
/** @var array<int,array<string,mixed>> $vaccins */
/** @var array<int,array<string,mixed>> $veterinaires */
/** @var array<string,string> $erreurs */
/** @var string $base_url */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">SUIVI MÉDICAL</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1><p class="page-subtitle">Enregistrez l’administration du vaccin et son rappel.</p></div></div>
<section class="card form-card"><?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?><form action="<?= escapeHtml($action) ?>" method="post" data-loading-form><div class="form-grid">
<div class="field"><label for="id_animal">Animal *</label><select id="id_animal" name="id_animal" required><option value="">Sélectionner</option><?php foreach ($animaux as $animal): ?><option value="<?= (int) $animal['id_animal'] ?>" <?= (string) ($vaccination['id_animal'] ?? '') === (string) $animal['id_animal'] ? 'selected' : '' ?>><?= escapeHtml($animal['nom']) ?> (#<?= (int) $animal['id_animal'] ?>)</option><?php endforeach; ?></select><?php if (isset($erreurs['id_animal'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_animal']) ?></p><?php endif; ?></div>
<div class="field"><label for="id_vaccin">Vaccin *</label><select id="id_vaccin" name="id_vaccin" required><option value="">Sélectionner</option><?php foreach ($vaccins as $vaccin): ?><option value="<?= (int) $vaccin['id_vaccin'] ?>" <?= (string) ($vaccination['id_vaccin'] ?? '') === (string) $vaccin['id_vaccin'] ? 'selected' : '' ?>><?= escapeHtml($vaccin['nom']) ?></option><?php endforeach; ?></select><?php if (isset($erreurs['id_vaccin'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_vaccin']) ?></p><?php endif; ?></div>
<div class="field"><label for="id_veterinaire">Vétérinaire *</label><select id="id_veterinaire" name="id_veterinaire" required><option value="">Sélectionner</option><?php foreach ($veterinaires as $veterinaire): ?><option value="<?= (int) $veterinaire['id_veterinaire'] ?>" <?= (string) ($vaccination['id_veterinaire'] ?? '') === (string) $veterinaire['id_veterinaire'] ? 'selected' : '' ?>>Dr <?= escapeHtml($veterinaire['prenom'] . ' ' . $veterinaire['nom']) ?></option><?php endforeach; ?></select><?php if (isset($erreurs['id_veterinaire'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_veterinaire']) ?></p><?php endif; ?></div>
<div class="field"><label for="date_vaccination">Date de vaccination *</label><input id="date_vaccination" name="date_vaccination" type="date" value="<?= escapeHtml($vaccination['date_vaccination'] ?? '') ?>" required><?php if (isset($erreurs['date_vaccination'])): ?><p class="form-error"><?= escapeHtml($erreurs['date_vaccination']) ?></p><?php endif; ?></div>
<div class="field"><label for="date_rappel">Prochain rappel</label><input id="date_rappel" name="date_rappel" type="date" value="<?= escapeHtml($vaccination['date_rappel'] ?? '') ?>"><?php if (isset($erreurs['date_rappel'])): ?><p class="form-error"><?= escapeHtml($erreurs['date_rappel']) ?></p><?php endif; ?></div>
<div class="field field-full"><label for="observations">Observations</label><textarea id="observations" name="observations"><?= escapeHtml($vaccination['observations'] ?? '') ?></textarea></div>
</div><div class="form-footer"><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>vaccinations">Annuler</a><button class="btn" type="submit">Enregistrer</button></div></form></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
