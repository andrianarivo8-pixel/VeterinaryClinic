<?php
$titre=$titre??'Aucun résultat';
$message=$message??'Aucune donnée disponible pour le moment.';
?>
<div class="empty-state">
 <div class="empty-icon">🐾</div>
 <h3><?= htmlspecialchars($titre,ENT_QUOTES,'UTF-8') ?></h3>
 <p><?= htmlspecialchars($message,ENT_QUOTES,'UTF-8') ?></p>
 <?php if(!empty($actionUrl)&&!empty($actionTexte)): ?>
 <a class="btn" href="<?= htmlspecialchars($actionUrl,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($actionTexte,ENT_QUOTES,'UTF-8') ?></a>
 <?php endif; ?>
</div>
