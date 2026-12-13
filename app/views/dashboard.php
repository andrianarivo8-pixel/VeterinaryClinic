<?php

declare(strict_types=1);

/**
 * @var array{proprietaires:int,animaux:int,rendezvous:int,ventes:int,revenus:int,stocks_faibles:int} $statistiques
 * @var array<int,array{id_produit:int,nom:string,prix_unitaire:int,stock:int}> $produits_stock_faible
 * @var array<int,array{id_rendezvous:int,date_rendezvous:string,statut:string,motif:string|null,animal:string}> $rendezvous_periode
 * @var string $periode
 * @var array<string,string> $periodes
 * @var string $libelle_periode
 * @var string $base_url
 */

$title = 'Tableau de bord — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div>
        <span class="eyebrow">ESPACE GESTIONNAIRE</span>
        <h1 class="page-title">Vue générale de la clinique</h1>
        <p class="page-subtitle">Suivez les opérations et les indicateurs de votre établissement.</p>
    </div>
    <form class="search-form" method="get" action="<?= escapeHtml($base_url) ?>dashboard">
        <label class="muted" for="periode">Période</label>
        <select id="periode" name="periode">
            <?php foreach ($periodes as $valeur => $libelle): ?>
                <option value="<?= escapeHtml($valeur) ?>" <?= $periode === $valeur ? 'selected' : '' ?>><?= escapeHtml($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm" type="submit">Appliquer</button>
    </form>
</div>
<div class="grid stats-grid">
    <article class="stat-card">
        <div class="stat-top"><span class="stat-label">Propriétaires</span><span class="stat-icon" aria-hidden="true">♙</span></div>
        <div class="stat-value"><?= number_format($statistiques['proprietaires'], 0, ',', ' ') ?></div>
        <div class="stat-note">Total enregistrés</div>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span class="stat-label">Animaux</span><span class="stat-icon" aria-hidden="true">🐾</span></div>
        <div class="stat-value"><?= number_format($statistiques['animaux'], 0, ',', ' ') ?></div>
        <div class="stat-note">Dossiers actifs</div>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span class="stat-label">Rendez-vous</span><span class="stat-icon" aria-hidden="true">▦</span></div>
        <div class="stat-value"><?= number_format($statistiques['rendezvous'], 0, ',', ' ') ?></div>
        <div class="stat-note"><?= escapeHtml($libelle_periode) ?></div>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span class="stat-label">Recettes</span><span class="stat-icon" aria-hidden="true">↗</span></div>
        <div class="stat-value"><?= number_format($statistiques['revenus'], 0, ',', ' ') ?> Ar</div>
        <div class="stat-note"><?= number_format($statistiques['ventes'], 0, ',', ' ') ?> vente<?= $statistiques['ventes'] === 1 ? '' : 's' ?> — <?= escapeHtml($libelle_periode) ?></div>
    </article>
</div>
<div class="grid dashboard-grid">
    <section class="card">
        <div class="card-head">
            <div><h2 class="card-title">Rendez-vous de la période</h2><p class="card-desc">Les rendez-vous enregistrés pour la période choisie.</p></div>
            <a class="text-link" href="<?= escapeHtml($base_url) ?>rendezvous">Voir tout →</a>
        </div>
        <?php if ($rendezvous_periode === []): ?>
            <div class="empty-state"><h3>Aucun rendez-vous</h3><p>Aucun rendez-vous n’est prévu pour cette période.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Animal</th><th>Motif</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($rendezvous_periode as $rendezvous): ?>
                        <?php
                        $timestamp = strtotime($rendezvous['date_rendezvous']);
                        $dateAffichee = $timestamp === false
                            ? $rendezvous['date_rendezvous']
                            : date('d/m/Y H:i', $timestamp);
                        $classeStatut = $rendezvous['statut'] === 'Confirmé'
                            ? 'badge-green'
                            : ($rendezvous['statut'] === 'Annulé' ? 'badge-gray' : 'badge-orange');
                        ?>
                        <tr>
                            <td><?= escapeHtml($dateAffichee) ?></td>
                            <td><strong><?= escapeHtml($rendezvous['animal']) ?></strong></td>
                            <td><?= escapeHtml($rendezvous['motif'] ?: '—') ?></td>
                            <td><span class="badge <?= escapeHtml($classeStatut) ?>"><?= escapeHtml($rendezvous['statut']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section class="card">
        <div class="card-head">
            <div><h2 class="card-title">Stock à surveiller</h2><p class="card-desc">Produits avec cinq unités ou moins.</p></div>
            <span class="badge <?= $statistiques['stocks_faibles'] > 0 ? 'badge-orange' : 'badge-green' ?>"><?= (int) $statistiques['stocks_faibles'] ?> produit<?= $statistiques['stocks_faibles'] === 1 ? '' : 's' ?></span>
        </div>
        <?php if ($produits_stock_faible === []): ?>
            <div class="empty-state"><h3>Stock suffisant</h3><p>Aucun produit ne nécessite de réapprovisionnement.</p></div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($produits_stock_faible as $produit): ?>
                    <div class="activity-item">
                        <span class="stat-icon" aria-hidden="true">▤</span>
                        <div style="flex:1"><strong><?= escapeHtml($produit['nom']) ?></strong><small>Prix unitaire : <?= number_format((int) $produit['prix_unitaire'], 0, ',', ' ') ?> Ar</small></div>
                        <span class="badge <?= (int) $produit['stock'] === 0 ? 'badge-red' : 'badge-orange' ?>"><?= (int) $produit['stock'] ?> en stock</span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p><a class="text-link" href="<?= escapeHtml($base_url) ?>produits">Gérer les produits →</a></p>
        <?php endif; ?>
    </section>
</div>
<section class="card">
    <div class="card-head"><div><h2 class="card-title">Accès rapides</h2><p class="card-desc">Les espaces de gestion les plus utilisés.</p></div></div>
    <div class="activity-list">
        <div class="activity-item"><span class="stat-icon" aria-hidden="true">♙</span><div style="flex:1"><strong>Propriétaires</strong><small>Consulter les dossiers des propriétaires</small></div><a class="text-link" href="<?= escapeHtml($base_url) ?>proprietaires">Ouvrir →</a></div>
        <div class="activity-item"><span class="stat-icon" aria-hidden="true">🐾</span><div style="flex:1"><strong>Animaux</strong><small>Consulter les dossiers des animaux</small></div><a class="text-link" href="<?= escapeHtml($base_url) ?>animaux">Ouvrir →</a></div>
        <div class="activity-item"><span class="stat-icon" aria-hidden="true">▦</span><div style="flex:1"><strong>Rendez-vous</strong><small>Consulter le planning de la clinique</small></div><a class="text-link" href="<?= escapeHtml($base_url) ?>rendezvous">Ouvrir →</a></div>
        <div class="activity-item"><span class="stat-icon" aria-hidden="true">▣</span><div style="flex:1"><strong>Ventes</strong><small>Consulter les ventes et recettes</small></div><a class="text-link" href="<?= escapeHtml($base_url) ?>ventes">Ouvrir →</a></div>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
