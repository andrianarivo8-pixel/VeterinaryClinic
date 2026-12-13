<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var array{id_utilisateur:int,nom:string,prenom:string,mail:string,telephone:?string,statut:string,roles:array<int,array{id_role:int,nom:string}>} $utilisateur
 * @var array<int,array{libelle:string,url?:string}> $fil_ariane
 */

$title = 'Utilisateur — Docteur Pet';
$libellesStatuts = [
    'EN_ATTENTE' => 'En attente',
    'ACTIF' => 'Actif',
    'SUSPENDU' => 'Suspendu',
];
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ADMINISTRATION</span>
        <h1 class="page-title"><?= escapeHtml(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></h1>
        <p class="page-subtitle">Compte utilisateur #<?= (int) $utilisateur['id_utilisateur'] ?></p>
    </div>
    <div class="button-row">
        <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>utilisateurs">← Liste des utilisateurs</a>
        <a class="btn" href="<?= escapeHtml($base_url) ?>utilisateurs/<?= (int) $utilisateur['id_utilisateur'] ?>/modifier">Modifier le compte</a>
    </div>
</div>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Informations du compte</h2></div></div>
    <div class="detail-grid">
        <div class="detail-item"><div class="label">Nom</div><div class="value"><?= escapeHtml($utilisateur['nom']) ?></div></div>
        <div class="detail-item"><div class="label">Prénom</div><div class="value"><?= escapeHtml($utilisateur['prenom']) ?></div></div>
        <div class="detail-item"><div class="label">E-mail</div><div class="value"><?= escapeHtml($utilisateur['mail']) ?></div></div>
        <div class="detail-item"><div class="label">Téléphone</div><div class="value"><?= escapeHtml($utilisateur['telephone'] ?? 'Non renseigné') ?></div></div>
        <div class="detail-item"><div class="label">Statut</div><div class="value"><?= escapeHtml($libellesStatuts[$utilisateur['statut']] ?? $utilisateur['statut']) ?></div></div>
        <div class="detail-item">
            <div class="label">Rôle(s)</div>
            <div class="value">
                <?php if ($utilisateur['roles'] === []): ?>
                    Aucun rôle attribué
                <?php else: ?>
                    <?= escapeHtml(implode(', ', array_column($utilisateur['roles'], 'nom'))) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if ($utilisateur['statut'] === 'EN_ATTENTE' || $utilisateur['roles'] === []): ?>
        <p class="alert alert-info" role="status">Ce compte ne pourra pas se connecter avant l’attribution d’au moins un rôle et son activation.</p>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
