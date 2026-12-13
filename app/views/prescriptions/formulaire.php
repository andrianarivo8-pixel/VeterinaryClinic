<?php

declare(strict_types=1);

$lignesPrescription = $consultation['prescriptions'] ?? [];
if (!is_array($lignesPrescription) || $lignesPrescription === []) {
    $lignesPrescription = [['medicament' => '', 'posologie' => '', 'duree' => '']];
}
?>
<div class="field field-full">
    <div class="card-head">
        <div>
            <h2 class="card-title">Prescriptions</h2>
            <p class="card-desc">Ajoutez un ou plusieurs médicaments à cette consultation.</p>
        </div>
        <button class="btn btn-outline btn-sm" type="button" data-prescription-add>＋ Ajouter un médicament</button>
    </div>
    <?php if (isset($erreurs['prescriptions.general'])): ?>
        <p class="form-error" role="alert"><?= escapeHtml($erreurs['prescriptions.general']) ?></p>
    <?php endif; ?>
    <div data-prescriptions-list data-next-index="<?= count($lignesPrescription) ?>">
        <?php foreach ($lignesPrescription as $index => $prescription): ?>
            <?php
            $medicament = (string) ($prescription['medicament'] ?? '');
            $posologie = (string) ($prescription['posologie'] ?? '');
            $duree = (string) ($prescription['duree'] ?? '');
            $erreurMedicament = $erreurs['prescriptions.' . $index . '.medicament'] ?? null;
            ?>
            <div class="detail-grid prescription-row">
                <div class="field">
                    <label for="prescription-medicament-<?= (int) $index ?>">Médicament</label>
                    <input id="prescription-medicament-<?= (int) $index ?>" name="prescriptions[<?= (int) $index ?>][medicament]" value="<?= escapeHtml($medicament) ?>">
                    <?php if (is_string($erreurMedicament)): ?><p class="form-error"><?= escapeHtml($erreurMedicament) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="prescription-posologie-<?= (int) $index ?>">Posologie</label>
                    <input id="prescription-posologie-<?= (int) $index ?>" name="prescriptions[<?= (int) $index ?>][posologie]" value="<?= escapeHtml($posologie) ?>">
                </div>
                <div class="field">
                    <label for="prescription-duree-<?= (int) $index ?>">Durée</label>
                    <input id="prescription-duree-<?= (int) $index ?>" name="prescriptions[<?= (int) $index ?>][duree]" value="<?= escapeHtml($duree) ?>">
                </div>
                <div class="field">
                    <span class="label" aria-hidden="true">&nbsp;</span>
                    <button class="btn btn-outline btn-sm" type="button" data-prescription-remove>Retirer</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <template data-prescription-template>
        <div class="detail-grid prescription-row">
            <div class="field">
                <label for="prescription-medicament-__INDEX__">Médicament</label>
                <input id="prescription-medicament-__INDEX__" name="prescriptions[__INDEX__][medicament]">
            </div>
            <div class="field">
                <label for="prescription-posologie-__INDEX__">Posologie</label>
                <input id="prescription-posologie-__INDEX__" name="prescriptions[__INDEX__][posologie]">
            </div>
            <div class="field">
                <label for="prescription-duree-__INDEX__">Durée</label>
                <input id="prescription-duree-__INDEX__" name="prescriptions[__INDEX__][duree]">
            </div>
            <div class="field">
                <span class="label" aria-hidden="true">&nbsp;</span>
                <button class="btn btn-outline btn-sm" type="button" data-prescription-remove>Retirer</button>
            </div>
        </div>
    </template>
</div>
