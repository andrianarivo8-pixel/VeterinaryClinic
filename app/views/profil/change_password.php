<?php

declare(strict_types=1);

/** @var array<string,string> $donnees */
/** @var array<string,string> $erreurs */
/** @var string $csrf_token */
/** @var string $base_url */

$title = 'Changer le mot de passe — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">SÉCURITÉ</span><h1 class="page-title">Changer le mot de passe</h1><p class="page-subtitle">L’ancien mot de passe est obligatoire.</p></div></div>
<section class="card form-card"><?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?><form action="<?= escapeHtml($base_url) ?>profil/mot-de-passe" method="post" data-loading-form><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>"><div class="form-grid"><div class="field field-full"><label for="ancien_mdp">Ancien mot de passe *</label><input id="ancien_mdp" name="ancien_mdp" type="password" autocomplete="current-password" required><?php if (isset($erreurs['ancien_mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['ancien_mdp']) ?></p><?php endif; ?></div><div class="field"><label for="nouveau_mdp">Nouveau mot de passe *</label><input id="nouveau_mdp" name="nouveau_mdp" type="password" autocomplete="new-password" required><?php if (isset($erreurs['nouveau_mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['nouveau_mdp']) ?></p><?php endif; ?></div><div class="field"><label for="confirmation">Confirmation *</label><input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required><?php if (isset($erreurs['confirmation'])): ?><p class="form-error"><?= escapeHtml($erreurs['confirmation']) ?></p><?php endif; ?></div></div><div class="form-footer"><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>profil">Annuler</a><button class="btn" type="submit">Modifier le mot de passe</button></div></form></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
