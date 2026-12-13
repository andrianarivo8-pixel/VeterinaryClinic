<?php
declare(strict_types=1);

$title = isset($title) ? (string) $title : 'Docteur Pet — Clinique vétérinaire';
$baseUrl = isset($base_url) ? rtrim((string) $base_url, '/') . '/' : '/';
$content = isset($content) ? (string) $content : '';
$filAriane = isset($fil_ariane) && is_array($fil_ariane) ? $fil_ariane : [];
$flashMessages = isset($flash_messages) && is_array($flash_messages) ? $flash_messages : [];
$isAuthPage = isset($is_auth_page) && $is_auth_page === true;
$nonce = isset($csp_nonce) ? (string) $csp_nonce : '';
$autorisationDisponible = isset($autorisation) && $autorisation instanceof \App\Utils\Authorization;
$activeMenu = isset($active_menu) ? (string) $active_menu : '';
$peutConsulterDashboard = $autorisationDisponible && $autorisation->aPermission('tableau_bord.consulter');
$peutConsulterJournal = $autorisationDisponible && $autorisation->aPermission('journal.consulter');
$peutConsulterCorbeille = $autorisationDisponible && $autorisation->aPermission('corbeille.consulter');
$peutConsulterProprietaires = $autorisationDisponible && $autorisation->aPermission('proprietaires.consulter');
$peutConsulterAnimaux = $autorisationDisponible && $autorisation->aPermission('animaux.consulter');
$peutConsulterRendezvous = $autorisationDisponible && $autorisation->aPermission('rendezvous.consulter');
$peutConsulterVaccinations = $autorisationDisponible && $autorisation->aPermission('vaccinations.consulter');
$peutConsulterProduits = $autorisationDisponible && $autorisation->aPermission('produits.consulter');
$peutConsulterVentes = $autorisationDisponible && $autorisation->aPermission('ventes.consulter');
$peutConsulterVeterinaires = $autorisationDisponible && $autorisation->aPermission('veterinaires.consulter');
$peutConsulterConsultations = $autorisationDisponible && $autorisation->aPermission('consultations.consulter');
$peutConsulterUtilisateurs = $autorisationDisponible && $autorisation->aPermission('utilisateurs.consulter');
$rolePrincipal = $autorisationDisponible ? $autorisation->rolePrincipal() : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($title) ?></title>
    <link rel="stylesheet" href="<?= escapeHtml($baseUrl) ?>css/style.css">
</head>
<body>
<?php if ($flashMessages !== []): ?>
    <div class="flash-container" aria-live="polite">
        <?php foreach ($flashMessages as $message): ?>
            <?php
            if (
                !is_array($message)
                || !isset($message['type'], $message['message'])
                || !is_string($message['type'])
                || !is_string($message['message'])
            ) {
                continue;
            }
            $alertClass = [
                'success' => 'alert-success',
                'error' => 'alert-error',
                'info' => 'alert-info',
            ][$message['type']] ?? null;
            if ($alertClass === null) {
                continue;
            }
            ?>
            <div class="alert <?= escapeHtml($alertClass) ?>" role="status">
                <?= escapeHtml($message['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($isAuthPage): ?>
    <?= $content ?>
<?php else: ?>
    <div class="app-layout">
        <aside class="sidebar">
            <a class="brand" href="<?= escapeHtml($baseUrl) ?>proprietaires">
                <span class="brand-icon" aria-hidden="true">🐾</span>
                <span>
                    <span class="brand-name">Docteur Pet</span>
                    <span class="brand-sub">CLINIQUE VÉTÉRINAIRE</span>
                </span>
            </a>
            <div class="nav-label">Espace de travail</div>
            <nav class="side-nav" aria-label="Espace utilisateur">
                <?php if ($peutConsulterDashboard): ?><a class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= escapeHtml($baseUrl) ?>dashboard" <?= $activeMenu === 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true">⌂</span>
                    Tableau de bord
                </a><?php endif; ?>
                <?php if ($peutConsulterProprietaires): ?><a class="<?= $activeMenu === 'dashboard' ? '' : 'active' ?>" href="<?= escapeHtml($baseUrl) ?>proprietaires" <?= $activeMenu !== 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true">♙</span>
                    Propriétaires
                </a><?php endif; ?>
                <?php if ($peutConsulterAnimaux): ?><a href="<?= escapeHtml($baseUrl) ?>animaux">
                    <span class="nav-icon" aria-hidden="true">🐾</span>
                    Animaux
                </a><?php endif; ?>
                <?php if ($peutConsulterRendezvous): ?><a href="<?= escapeHtml($baseUrl) ?>rendezvous">
                    <span class="nav-icon" aria-hidden="true">▦</span>
                    Rendez-vous
                </a><?php endif; ?>
                <?php if ($peutConsulterVeterinaires): ?><a href="<?= escapeHtml($baseUrl) ?>veterinaires">
                    <span class="nav-icon" aria-hidden="true">💉</span>
                    Vétérinaires
                </a><?php endif; ?>
                <?php if ($peutConsulterVaccinations): ?><a href="<?= escapeHtml($baseUrl) ?>vaccinations">
                    <span class="nav-icon" aria-hidden="true">✚</span>
                    Vaccinations
                </a><?php endif; ?>
                <?php if ($peutConsulterProduits): ?><a href="<?= escapeHtml($baseUrl) ?>produits">
                    <span class="nav-icon" aria-hidden="true">▤</span>
                    Produits
                </a><?php endif; ?>
                <?php if ($peutConsulterVentes): ?><a href="<?= escapeHtml($baseUrl) ?>ventes">
                    <span class="nav-icon" aria-hidden="true">▣</span>
                    Ventes
                </a><?php endif; ?>
                <?php if ($peutConsulterConsultations): ?><a href="<?= escapeHtml($baseUrl) ?>consultations">
                    <span class="nav-icon" aria-hidden="true">🩺</span>
                    Consultations
                </a><?php endif; ?>
                <?php if ($peutConsulterUtilisateurs): ?><a class="<?= $activeMenu === 'utilisateurs' ? 'active' : '' ?>" href="<?= escapeHtml($baseUrl) ?>utilisateurs" <?= $activeMenu === 'utilisateurs' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true">♙</span>
                    Utilisateurs
                </a><?php endif; ?>
                <?php if ($peutConsulterJournal): ?><a href="<?= escapeHtml($baseUrl) ?>journal">
                    <span class="nav-icon" aria-hidden="true">▤</span>
                    Journal des actions
                </a><?php endif; ?>
                <?php if ($peutConsulterCorbeille): ?><a href="<?= escapeHtml($baseUrl) ?>corbeille">
                    <span class="nav-icon" aria-hidden="true">▣</span>
                    Corbeille
                </a><?php endif; ?>
            </nav>
            <div class="nav-label">Compte</div>
            <nav class="side-nav" aria-label="Compte">
                <a href="<?= escapeHtml($baseUrl) ?>profil">
                    <span class="nav-icon" aria-hidden="true">◎</span>
                    Mon profil
                </a>
                <form action="<?= escapeHtml($baseUrl) ?>deconnexion" method="POST">
                    <button class="side-nav-action" type="submit">
                        <span class="nav-icon" aria-hidden="true">↪</span>
                        Déconnexion
                    </button>
                </form>
            </nav>
            <div class="sidebar-bottom">
                <div class="profile-mini">
                    <div class="avatar" aria-hidden="true">U</div>
                    <div><strong><?= escapeHtml($rolePrincipal !== '' ? ucfirst(strtolower($rolePrincipal)) : 'Compte') ?></strong><small><?= escapeHtml($rolePrincipal !== '' ? $rolePrincipal : 'NON CONNECTÉ') ?></small></div>
                </div>
            </div>
        </aside>
        <section class="main-area">
            <header class="topbar">
                <div class="topbar-leading">
                    <button class="icon-button mobile-menu" type="button" data-menu-toggle aria-label="Ouvrir le menu">☰</button>
                    <nav class="crumb" aria-label="Fil d'Ariane">
                        <a href="<?= escapeHtml($baseUrl) ?>proprietaires">Docteur Pet</a>
                        <?php foreach ($filAriane as $etape): ?>
                            <span aria-hidden="true">/</span>
                            <?php if (isset($etape['url'])): ?>
                                <a href="<?= escapeHtml($baseUrl . (string) $etape['url']) ?>"><?= escapeHtml($etape['libelle'] ?? '') ?></a>
                            <?php else: ?>
                                <strong aria-current="page"><?= escapeHtml($etape['libelle'] ?? '') ?></strong>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($filAriane === []): ?><strong><?= escapeHtml($title) ?></strong><?php endif; ?>
                    </nav>
                </div>
                <div class="top-actions">
                    <span class="top-date">Espace UTILISATEUR</span>
                    <div class="avatar" aria-hidden="true">U</div>
                </div>
            </header>
            <main class="content">
                <?= $content ?>
            </main>
        </section>
    </div>
<?php endif; ?>
<script src="<?= escapeHtml($baseUrl) ?>js/app.js" defer<?php if ($nonce !== ''): ?> nonce="<?= escapeHtml($nonce) ?>"<?php endif; ?>></script>
</body>
</html>
