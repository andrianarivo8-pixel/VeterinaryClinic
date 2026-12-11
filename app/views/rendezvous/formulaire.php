<?php

declare(strict_types=1);

/** @var string $titre */
/** @var string $action */
/** @var array<string,mixed> $rendezvous */
/** @var array<int,array<string,mixed>> $animaux */
/** @var array<int,array<string,mixed>> $veterinaires */
/** @var array<int,string> $statuts */
/** @var array<string,string> $erreurs */
/** @var string $base_url */

$title = $titre . ' — Docteur Pet';
ob_start();
?>
<div class="welcome-row"><div><span class="eyebrow">AGENDA DE LA CLINIQUE</span><h1 class="page-title"><?= escapeHtml($titre) ?></h1><p class="page-subtitle">Planifiez un rendez-vous avec l’animal et le vétérinaire concernés.</p></div></div>
<section class="card form-card">
    <?php if (isset($erreurs['general'])): ?><div class="alert alert-error"><?= escapeHtml($erreurs['general']) ?></div><?php endif; ?>
    <form action="<?= escapeHtml($action) ?>" method="post" data-loading-form>
        <div class="form-grid">
            <div class="field"><label for="id_animal">Animal *</label><select id="id_animal" name="id_animal" required><option value="">Sélectionner un animal</option><?php foreach ($animaux as $animal): ?><option value="<?= (int) $animal['id_animal'] ?>" <?= (string) ($rendezvous['id_animal'] ?? '') === (string) $animal['id_animal'] ? 'selected' : '' ?>><?= escapeHtml($animal['nom']) ?> (#<?= (int) $animal['id_animal'] ?>)</option><?php endforeach; ?></select><?php if (isset($erreurs['id_animal'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_animal']) ?></p><?php endif; ?></div>
            <div class="field"><label for="id_veterinaire">Vétérinaire *</label><select id="id_veterinaire" name="id_veterinaire" required><option value="">Sélectionner un vétérinaire</option><?php foreach ($veterinaires as $veterinaire): ?><option value="<?= (int) $veterinaire['id_veterinaire'] ?>" <?= (string) ($rendezvous['id_veterinaire'] ?? '') === (string) $veterinaire['id_veterinaire'] ? 'selected' : '' ?>>Dr <?= escapeHtml($veterinaire['prenom'] . ' ' . $veterinaire['nom']) ?></option><?php endforeach; ?></select><?php if (isset($erreurs['id_veterinaire'])): ?><p class="form-error"><?= escapeHtml($erreurs['id_veterinaire']) ?></p><?php endif; ?></div>
            <div class="field"><label for="date_rendezvous">Date et heure *</label><input id="date_rendezvous" name="date_rendezvous" type="datetime-local" value="<?= escapeHtml($rendezvous['date_rendezvous'] ?? '') ?>" required><?php if (isset($erreurs['date_rendezvous'])): ?><p class="form-error"><?= escapeHtml($erreurs['date_rendezvous']) ?></p><?php endif; ?></div>
            <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach ($statuts as $statut): ?><option value="<?= escapeHtml($statut) ?>" <?= ($rendezvous['statut'] ?? 'En attente') === $statut ? 'selected' : '' ?>><?= escapeHtml($statut) ?></option><?php endforeach; ?></select><?php if (isset($erreurs['statut'])): ?><p class="form-error"><?= escapeHtml($erreurs['statut']) ?></p><?php endif; ?></div>
            <div class="field field-full"><label for="motif">Motif</label><textarea id="motif" name="motif" placeholder="Raison du rendez-vous…"><?= escapeHtml($rendezvous['motif'] ?? '') ?></textarea></div>
        </div>
        <div class="form-footer"><a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>rendezvous">Annuler</a><button class="btn" type="submit">Enregistrer</button></div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
