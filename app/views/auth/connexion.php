<?php

declare(strict_types=1);

/** @var array<string,string> $erreurs */
/** @var array<string,string> $donnees */
/** @var string $csrf_token */
/** @var string $base_url */

$title = 'Connexion — Docteur Pet';
ob_start();
?>
<div class="auth-shell">
<div class="card auth-card">
    <h1>Connexion</h1>
    <p class="auth-intro">Accédez à votre espace Docteur Pet.</p>
    <?php if (isset($erreurs['general'])): ?><p class="form-error"><?= escapeHtml($erreurs['general']) ?></p><?php endif; ?>
    <form method="post" action="<?= escapeHtml($base_url) ?>connexion">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>">
        <label for="mail">E-mail</label>
        <input id="mail" name="mail" type="email" value="<?= escapeHtml($donnees['mail'] ?? '') ?>" required autocomplete="username">
        <?php if (isset($erreurs['mail'])): ?><p class="form-error"><?= escapeHtml($erreurs['mail']) ?></p><?php endif; ?>
        <label for="mdp">Mot de passe</label>
        <input id="mdp" name="mdp" type="password" required autocomplete="current-password">
        <?php if (isset($erreurs['mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['mdp']) ?></p><?php endif; ?>
        <button class="btn" type="submit">Se connecter</button>
    </form>
    <p class="muted">Pas encore de compte ? <a href="<?= escapeHtml($base_url) ?>inscription">Créer un compte</a></p>
</div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
