<?php
require __DIR__ . '/../layout.php';
?>
<h1><?= htmlspecialchars($titre) ?></h1>

<form action="<?= htmlspecialchars($action) ?>" method="POST">

    <div>
        <label for="nom">Nom :</label>
        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($proprietaire['nom'] ?? '') ?>">
        <?php if (!empty($erreurs['nom'])): ?>
            <p style="color: red;">
                <?= htmlspecialchars($erreurs['nom']) ?>
            </p>
        <?php endif; ?>
    </div>

    <div>
        <label for="prenom">Prénom :</label>
        <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($proprietaire['prenom'] ?? '') ?>">
        <?php if (!empty($erreurs['prenom'])): ?>
            <p style="color: red;">
                <?= htmlspecialchars($erreurs['prenom']) ?>
            </p>
        <?php endif; ?>
    </div>

    <div>
        <label for="telephone">Téléphone :</label>
        <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($proprietaire['telephone'] ?? '') ?>">
        <?php if (!empty($erreurs['telephone'])): ?>
            <p style="color: red;">
                <?= htmlspecialchars($erreurs['telephone']) ?>
            </p>
        <?php endif; ?>
    </div>

    <div>
        <label for="adresse">Adresse :</label>
        <input type="text" id="adresse" name="adresse" value="<?= htmlspecialchars($proprietaire['adresse'] ?? '') ?>">
        <?php if (!empty($erreurs['adresse'])): ?>
            <p style="color: red;">
                <?= htmlspecialchars($erreurs['adresse']) ?>
            </p>
        <?php endif; ?>
    </div>

    <div>
        <label for="mail">E-mail :</label>
        <input type="email" id="mail" name="mail" value="<?= htmlspecialchars($proprietaire['mail'] ?? '') ?>">
        <?php if (!empty($erreurs['mail'])): ?>
            <p style="color: red;">
                <?= htmlspecialchars($erreurs['mail']) ?>
            </p>
        <?php endif; ?>
    </div>

    <button type="submit">Enregistrer</button>

</form>
