<?php

declare(strict_types=1);

/**
 * @var string $titre
 * @var string $action
 * @var array<string,mixed> $vente
 * @var array<int,array{id_produit:int,nom:string,prix_unitaire:int,stock:int}> $produits
 * @var array<int,array{id_proprietaire:int,nom:string,prenom:string}> $proprietaires
 * @var array<string,string> $erreurs
 * @var string $base_url
 */

$title = $titre . ' — Docteur Pet';
$lignesVente = is_array($vente['lignes'] ?? null) ? $vente['lignes'] : [];
ob_start();
?>
<div class="welcome-row">
    <div><span class="eyebrow">VENTES ET ENCAISSEMENTS</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1><p class="page-subtitle">Ajoutez les produits et quantités. Le stock est vérifié lors de l’enregistrement.</p></div>
</div>
<section class="card form-card">
    <?php if (isset($erreurs['general'])): ?><div class="alert alert-error" role="alert"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?>
    <form action="<?= escapeHtml($action) ?>" method="post" data-sale-form>
        <div class="form-grid">
            <div class="field field-full">
                <label for="id_proprietaire">Propriétaire (facultatif)</label>
                <select id="id_proprietaire" name="id_proprietaire">
                    <option value="">Aucun propriétaire associé</option>
                    <?php foreach ($proprietaires as $proprietaire): ?>
                        <option value="<?= (int) $proprietaire['id_proprietaire'] ?>" <?= (string) ($vente['id_proprietaire'] ?? '') === (string) $proprietaire['id_proprietaire'] ? 'selected' : '' ?>>
                            <?= escapeHtml($proprietaire['prenom'] . ' ' . $proprietaire['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['id_proprietaire'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_proprietaire']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="card-head">
            <div><h2 class="card-title">Produits de la vente</h2><p class="card-desc">Le prix unitaire est enregistré automatiquement et reste associé à cette vente.</p></div>
            <button class="btn btn-outline btn-sm" type="button" data-sale-add>＋ Ajouter un produit</button>
        </div>
        <?php if (isset($erreurs['lignes.general'])): ?><p class="form-error" role="alert"><?= escapeHtml($erreurs['lignes.general']) ?></p><?php endif; ?>
        <div class="sale-lines" data-sale-lines data-next-index="<?= count($lignesVente) ?>">
            <?php foreach ($lignesVente as $index => $ligne): ?>
                <?php $erreurLigne = $erreurs['lignes.' . $index] ?? null; ?>
                <div class="detail-grid prescription-row" data-sale-row>
                    <div class="field">
                        <label for="sale-product-<?= $index ?>">Produit *</label>
                        <select id="sale-product-<?= $index ?>" name="lignes[<?= $index ?>][id_produit]" required data-sale-product>
                            <option value="">Sélectionner un produit</option>
                            <?php foreach ($produits as $produit): ?>
                                <option value="<?= (int) $produit['id_produit'] ?>" data-price="<?= (int) $produit['prix_unitaire'] ?>" data-stock="<?= (int) $produit['stock'] ?>" <?= (string) ($ligne['id_produit'] ?? '') === (string) $produit['id_produit'] ? 'selected' : '' ?>>
                                    <?= escapeHtml($produit['nom']) ?> — <?= number_format((int) $produit['prix_unitaire'], 0, ',', ' ') ?> Ar (stock : <?= (int) $produit['stock'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($erreurLigne !== null && strpos($erreurLigne, 'produit') !== false): ?><p class="form-error"><?= escapeHtml($erreurLigne) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="sale-quantity-<?= $index ?>">Quantité *</label>
                        <input id="sale-quantity-<?= $index ?>" name="lignes[<?= $index ?>][quantite]" type="number" min="1" step="1" value="<?= escapeHtml($ligne['quantite'] ?? '1') ?>" required>
                        <?php if ($erreurLigne !== null && strpos($erreurLigne, 'quantité') !== false): ?><p class="form-error"><?= escapeHtml($erreurLigne) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label>&nbsp;</label>
                        <button class="btn btn-outline btn-sm" type="button" data-sale-remove>Retirer</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <template data-sale-template>
            <div class="detail-grid prescription-row" data-sale-row>
                <div class="field">
                    <label for="sale-product-__INDEX__">Produit *</label>
                    <select id="sale-product-__INDEX__" name="lignes[__INDEX__][id_produit]" required data-sale-product>
                        <option value="">Sélectionner un produit</option>
                        <?php foreach ($produits as $produit): ?>
                            <option value="<?= (int) $produit['id_produit'] ?>" data-price="<?= (int) $produit['prix_unitaire'] ?>" data-stock="<?= (int) $produit['stock'] ?>">
                                <?= escapeHtml($produit['nom']) ?> — <?= number_format((int) $produit['prix_unitaire'], 0, ',', ' ') ?> Ar (stock : <?= (int) $produit['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sale-quantity-__INDEX__">Quantité *</label>
                    <input id="sale-quantity-__INDEX__" name="lignes[__INDEX__][quantite]" type="number" min="1" step="1" value="1" required>
                </div>
                <div class="field"><label>&nbsp;</label><button class="btn btn-outline btn-sm" type="button" data-sale-remove>Retirer</button></div>
            </div>
        </template>
        <div class="form-footer">
            <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>ventes">Annuler</a>
            <button class="btn" type="submit">Enregistrer la vente</button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
