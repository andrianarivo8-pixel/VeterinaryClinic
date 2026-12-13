<?php

declare(strict_types=1);

/** @var string $titre */
/** @var array<string,string> $donnees */
/** @var array<string,string> $erreurs */
/** @var string $csrf_token */
/** @var string $base_url */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">COMPTE</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1><p class="page-subtitle">Le rôle du compte est géré séparément.</p></div></div>
<section class="card form-card"><?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?><form action="<?= escapeHtml($base_url) ?>profil/modifier" method="post" data-loading-form><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>"><div class="form-grid"><div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= escapeHtml($donnees['nom'] ?? '') ?>" required><?php if (isset($erreurs['nom'])): ?><p class="form-error"><?= escapeHtml($erreurs['nom']) ?></p><?php endif; ?></div><div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="<?= escapeHtml($donnees['prenom'] ?? '') ?>" required><?php if (isset($erreurs['prenom'])): ?><p class="form-error"><?= escapeHtml($erreurs['prenom']) ?></p><?php endif; ?></div><div class="field"><label for="mail">E-mail *</label><input id="mail" name="mail" type="email" value="<?= escapeHtml($donnees['mail'] ?? '') ?>" required><?php if (isset($erreurs['mail'])): ?><p class="form-error"><?= escapeHtml($erreurs['mail']) ?></p><?php endif; ?></div><div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="<?= escapeHtml($donnees['telephone'] ?? '') ?>" inputmode="tel"><?php if (isset($erreurs['telephone'])): ?><p class="form-error"><?= escapeHtml($erreurs['telephone']) ?></p><?php endif; ?></div></div><div class="form-footer"><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>profil">Annuler</a><button class="btn" type="submit">Enregistrer</button></div></form></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
