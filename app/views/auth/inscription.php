<?php

declare(strict_types=1);

/** @var array<string,string> $erreurs */
/** @var array<string,string> $donnees */
/** @var string $csrf_token */
/** @var string $base_url */

$title = 'Inscription — Docteur Pet';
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
            <h1>Rejoignez notre<br><em>communauté.</em></h1>
            <p>Un espace simple pour suivre les soins, les rendez-vous et le bien-être de vos compagnons.</p>
        </div>
        <div class="auth-foot">© 2026 Docteur Pet — Prendre soin de ceux qui comptent.</div>
    </section>
    <section class="auth-panel">
        <div class="auth-box">
            <span class="eyebrow">CRÉER UN COMPTE</span>
            <h2>Inscription</h2>
            <p class="auth-intro">Créez votre compte. Un administrateur devra lui attribuer un rôle et l’activer.</p>
            <?php if (isset($erreurs['general'])): ?><p class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></p><?php endif; ?>
            <form class="auth-form" method="post" action="<?= escapeHtml($base_url) ?>inscription">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>">
                <?php foreach ([['nom', 'Nom'], ['prenom', 'Prénom'], ['mail', 'Adresse e-mail']] as [$cle, $libelle]): ?>
                    <div class="field">
                        <label for="<?= escapeHtml($cle) ?>"><?= escapeHtml($libelle) ?></label>
                        <input id="<?= escapeHtml($cle) ?>" name="<?= escapeHtml($cle) ?>" type="<?= $cle === 'mail' ? 'email' : 'text' ?>" value="<?= escapeHtml($donnees[$cle] ?? '') ?>" required>
                        <?php if (isset($erreurs[$cle])): ?><p class="form-error"><?= escapeHtml($erreurs[$cle]) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="field">
                    <label for="mdp">Mot de passe</label>
                    <input id="mdp" name="mdp" type="password" minlength="8" required autocomplete="new-password">
                    <?php if (isset($erreurs['mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['mdp']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input id="confirmation" name="confirmation" type="password" minlength="8" required autocomplete="new-password">
                    <?php if (isset($erreurs['confirmation'])): ?><p class="form-error"><?= escapeHtml($erreurs['confirmation']) ?></p><?php endif; ?>
                </div>
                <button class="btn" type="submit">Créer mon compte →</button>
            </form>
            <p class="auth-switch">Vous avez déjà un compte ? <a href="<?= escapeHtml($base_url) ?>connexion">Se connecter</a></p>
        </div>
    </section>
</div>
</div>
<?php
$content = ob_get_clean();
$is_auth_page = true;
require __DIR__ . '/../layout.php';
