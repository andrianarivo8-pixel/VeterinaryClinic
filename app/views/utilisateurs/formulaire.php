<?php

declare(strict_types=1);

/**
 * @var string $base_url
 * @var string $title
 * @var string $titre
 * @var string $action
 * @var array<string,mixed> $utilisateur
 * @var array<int,array{id_role:int,nom:string}> $roles_disponibles
 * @var array<int,string> $statuts
 * @var array<string,string> $erreurs
 * @var string $csrf_token
 * @var array<int,array{libelle:string,url?:string}> $fil_ariane
 */

$modification = (int) ($utilisateur['id_utilisateur'] ?? 0) > 0;
$rolesSelectionnes = array_map('intval', is_array($utilisateur['roles'] ?? null) ? $utilisateur['roles'] : []);
$libellesStatuts = [
    'EN_ATTENTE' => 'En attente d’attribution de rôle',
    'ACTIF' => 'Actif',
    'SUSPENDU' => 'Suspendu',
];
ob_start();
?>
<div class="welcome-row">
    <div><span class="eyebrow">ADMINISTRATION</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1></div>
    <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>utilisateurs">← Liste des utilisateurs</a>
</div>
<section class="card form-card">
    <?php if (isset($erreurs['general'])): ?><p class="alert alert-error" role="alert"><?= escapeHtml($erreurs['general']) ?></p><?php endif; ?>
    <form method="post" action="<?= escapeHtml($base_url . ltrim($action, '/')) ?>">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrf_token) ?>">
        <div class="form-grid">
            <?php foreach ([
                'nom' => ['Nom', 'text'],
                'prenom' => ['Prénom', 'text'],
                'mail' => ['Adresse e-mail', 'email'],
                'telephone' => ['Téléphone', 'tel'],
            ] as $cle => [$libelle, $type]): ?>
                <div class="field">
                    <label for="<?= escapeHtml($cle) ?>"><?= escapeHtml($libelle) ?></label>
                    <input id="<?= escapeHtml($cle) ?>" name="<?= escapeHtml($cle) ?>" type="<?= escapeHtml($type) ?>" value="<?= escapeHtml((string) ($utilisateur[$cle] ?? '')) ?>" <?= $cle !== 'telephone' ? 'required' : '' ?>>
                    <?php if (isset($erreurs[$cle])): ?><p class="form-error"><?= escapeHtml($erreurs[$cle]) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="field">
                <label for="statut">Statut du compte</label>
                <select id="statut" name="statut" required>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?= escapeHtml($statut) ?>" <?= ($utilisateur['statut'] ?? '') === $statut ? 'selected' : '' ?>>
                            <?= escapeHtml($libellesStatuts[$statut] ?? $statut) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['statut'])): ?><p class="form-error"><?= escapeHtml($erreurs['statut']) ?></p><?php endif; ?>
            </div>
        </div>

        <fieldset class="field">
            <legend>Rôles attribués</legend>
            <p class="field-help">Un compte actif doit avoir au moins un rôle. Les nouvelles inscriptions restent sans rôle jusqu’à leur validation.</p>
            <div class="checkbox-grid">
                <?php foreach ($roles_disponibles as $role): ?>
                    <label class="checkbox-option">
                        <input type="checkbox" name="roles[]" value="<?= (int) $role['id_role'] ?>" <?= in_array((int) $role['id_role'], $rolesSelectionnes, true) ? 'checked' : '' ?>>
                        <span><?= escapeHtml($role['nom']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($erreurs['roles'])): ?><p class="form-error"><?= escapeHtml($erreurs['roles']) ?></p><?php endif; ?>
        </fieldset>

        <div class="form-grid">
            <div class="field">
                <label for="mdp"><?= $modification ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe temporaire' ?></label>
                <input id="mdp" name="mdp" type="password" minlength="8" <?= $modification ? '' : 'required' ?> autocomplete="new-password">
                <?php if ($modification): ?><small>Laissez vide pour conserver le mot de passe actuel.</small><?php endif; ?>
                <?php if (isset($erreurs['mdp'])): ?><p class="form-error"><?= escapeHtml($erreurs['mdp']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="confirmation">Confirmer le mot de passe</label>
                <input id="confirmation" name="confirmation" type="password" minlength="8" <?= $modification ? '' : 'required' ?> autocomplete="new-password">
                <?php if (isset($erreurs['confirmation'])): ?><p class="form-error"><?= escapeHtml($erreurs['confirmation']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>utilisateurs">Annuler</a>
            <button class="btn" type="submit"><?= $modification ? 'Enregistrer les modifications' : 'Créer le compte' ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
