<?php

declare(strict_types=1);

/** @var array<string,mixed> $utilisateur */
/** @var string $base_url */

$title = 'Mon profil — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">COMPTE</span><h1 class="page-title">Mon profil</h1><p class="page-subtitle">Gérez vos informations personnelles.</p></div><div><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>profil/modifier">Modifier mes informations</a></div></div>
<section class="card"><div class="card-head"><div><h2 class="card-title">Informations personnelles</h2><p class="card-desc">Ces informations sont utilisées pour votre compte.</p></div></div><div class="detail-grid"><div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($utilisateur['nom']) ?></div></div><div class="detail-item"><div class="label">Prénom</div><div class="value"><?= escapeHtml($utilisateur['prenom']) ?></div></div><div class="detail-item"><div class="label">E-mail</div><div class="value"><?= escapeHtml($utilisateur['mail']) ?></div></div><div class="detail-item"><div class="label">Téléphone</div><div class="value"><?= escapeHtml($utilisateur['telephone'] ?: 'Non renseigné') ?></div></div></div></section>
<?php if (!empty($utilisateur['est_veterinaire'])): ?>
    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Mes spécialités</h2>
                <p class="card-desc">Spécialités affichées sur votre fiche vétérinaire.</p>
            </div>
        </div>
        <p><?= escapeHtml($utilisateur['specialites'] !== '' ? $utilisateur['specialites'] : 'Aucune spécialité renseignée') ?></p>
    </section>
<?php endif; ?>
<section class="card"><div class="card-head"><div><h2 class="card-title">Sécurité</h2><p class="card-desc">Votre rôle ne peut pas être modifié depuis le profil.</p></div><a class="btn btn-outline btn-sm" href="<?= escapeHtml($base_url) ?>profil/mot-de-passe">Changer le mot de passe</a></div></section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
