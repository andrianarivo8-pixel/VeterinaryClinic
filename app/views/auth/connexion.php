<?php

declare(strict_types=1);

/** @var array<string,string> $erreurs */
/** @var array<string,string> $donnees */
/** @var string $csrf_token */
/** @var string $base_url */

$title = 'Connexion — Docteur Pet';
ob_start();
?>
<div class="auth-screen">
    <section class="auth-visual">
        <a class="brand" href="<?= escapeHtml($base_url) ?>connexion">
            <span class="brand-icon" aria-hidden="true">🐾</span>
            <span><span class="brand-name">Docteur Pet</span><span class="brand-sub">CLINIQUE VÉTÉRINAIRE</span></span>
        </a>
        <div class="auth-quote">
            <span class="eyebrow">DOCTEUR PET · CLINIQUE VÉTÉRINAIRE</span>
            <h1>Leur santé, notre<br><em>engagement.</em></h1>
            <p>Un espace simple pour suivre les soins, les rendez-vous et le bien-être de vos compagnons.</p>
        </div>
        <div class="auth-foot">© 2026 Docteur Pet — Prendre soin de ceux qui comptent.</div>
    </section>
    <section class="auth-panel">
        <div class="auth-box">
            <span class="eyebrow">HEUREUX DE VOUS RETROUVER</span>
            <h2>Connexion</h2>
            <p class="auth-intro">Connectez-vous pour accéder à votre espace de travail.</p>
            <?php if (isset($erreurs['general'])): ?><p class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></p><?php endif; ?>
            <form class="auth-form" method="post" action="<?= escapeHtml($base_url) ?>connexion">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>">
                <div class="field">
                    <label for="mail">Adresse e-mail</label>
                    <input id="mail" name="mail" type="email" value="<?= escapeHtml($donnees['mail'] ?? '') ?>" required autocomplete="username">
                    <?php if (isset($erreurs['mail'])): ?><p class="form-error"><?= escapeHtml($erreurs['mail']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="mdp">Mot de passe</label>
                    <input id="mdp" name="mdp" type="password" required autocomplete="current-password">
                    <?php if (isset($erreurs['mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['mdp']) ?></p><?php endif; ?>
                </div>
                <button class="btn" type="submit">Se connecter →</button>
            </form>
            <p class="auth-switch">Pas encore de compte ? <a href="<?= escapeHtml($base_url) ?>inscription">Créer un compte</a></p>
        </div>
    </section>
</div>
</div>
<?php
$content = ob_get_clean();
$is_auth_page = true;
require __DIR__ . '/../layout.php';
