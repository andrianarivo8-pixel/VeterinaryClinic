<?php

declare(strict_types=1);

/** @var array<string,string> $erreurs */
/** @var array<string,string> $donnees */
/** @var string $csrf_token */
/** @var string $base_url */

$title = 'Inscription — Docteur Pet';
ob_start();
?>
<div class="auth-shell">
<div class="card auth-card">
    <h1>Créer un compte</h1>
    <p class="auth-intro">Rejoignez l'équipe de la clinique vétérinaire.</p>
    <?php if (isset($erreurs['general'])): ?><p class="form-error"><?= escapeHtml($erreurs['general']) ?></p><?php endif; ?>
    <form method="post" action="<?= escapeHtml($base_url) ?>inscription">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>">
        <?php foreach ([['nom', 'Nom'], ['prenom', 'Prénom'], ['mail', 'E-mail']] as $champ): ?>
            <label for="<?= escapeHtml($champ[0]) ?>"><?= escapeHtml($champ[1]) ?></label>
            <input id="<?= escapeHtml($champ[0]) ?>" name="<?= escapeHtml($champ[0]) ?>" type="<?= $champ[0] === 'mail' ? 'email' : 'text' ?>" value="<?= escapeHtml($donnees[$champ[0]] ?? '') ?>" required>
            <?php if (isset($erreurs[$champ[0]])): ?><p class="form-error"><?= escapeHtml($erreurs[$champ[0]]) ?></p><?php endif; ?>
        <?php endforeach; ?>
        <label for="mdp">Mot de passe</label>
        <input id="mdp" name="mdp" type="password" minlength="8" required>
        <?php if (isset($erreurs['mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['mdp']) ?></p><?php endif; ?>
        <label for="confirmation">Confirmer le mot de passe</label>
        <input id="confirmation" name="confirmation" type="password" minlength="8" required>
        <?php if (isset($erreurs['confirmation'])): ?><p class="form-error"><?= escapeHtml($erreurs['confirmation']) ?></p><?php endif; ?>
        <button class="btn" type="submit">Créer mon compte</button>
    </form>
    <p class="muted">Vous avez déjà un compte ? <a href="<?= escapeHtml($base_url) ?>connexion">Se connecter</a></p>
</div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
