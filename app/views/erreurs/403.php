<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Accès interdit</title>
</head>
<body>
    <h1>403 - Accès interdit</h1>

    <p>Vous n'avez pas les autorisations nécessaires pour accéder à cette page.</p>

    <a href="/proprietaires">Retour à l'accueil</a>
</body>
</html>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
