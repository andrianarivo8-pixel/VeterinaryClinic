<?php

declare(strict_types=1);

/**
 * @var array<int,array<string,mixed>> $actions
 * @var int $page
 * @var int $total
 * @var int $total_pages
 * @var string $base_url
 */

$title = 'Journal des actions — Docteur Pet';
ob_start();
?>
<div class="welcome-row">
    <div><span class="eyebrow">ADMINISTRATION</span><h1 class="page-title">Journal des actions</h1><p class="page-subtitle"><?= (int) $total ?> action<?= $total === 1 ? '' : 's' ?> enregistrée<?= $total === 1 ? '' : 's' ?>.</p></div>
    <a class="btn btn-outline" href="<?= escapeHtml($base_url) ?>corbeille">Ouvrir la corbeille</a>
</div>
<section class="card">
    <?php if ($actions === []): ?>
        <div class="empty-state"><div class="empty-icon" aria-hidden="true">▤</div><h3>Aucune action enregistrée</h3><p>Les créations, modifications et autres opérations apparaîtront ici.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Module</th><th>Élément</th><th>Description</th></tr></thead>
                <tbody>
                <?php foreach ($actions as $action): ?>
                    <?php
                    $timestamp = strtotime((string) $action['date_action']);
                    $dateAffichee = $timestamp === false ? (string) $action['date_action'] : date('d/m/Y H:i', $timestamp);
                    ?>
                    <tr>
                        <td><?= escapeHtml($dateAffichee) ?></td>
                        <td><?= escapeHtml($action['nom_utilisateur']) ?></td>
                        <td><span class="badge badge-gray"><?= escapeHtml($action['action']) ?></span></td>
                        <td><?= escapeHtml($action['table_concernee']) ?></td>
                        <td><?= $action['id_element'] === null ? '—' : '#' . (int) $action['id_element'] ?></td>
                        <td><?= escapeHtml($action['description'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php for ($numero = 1; $numero <= $total_pages; $numero++): ?>
                    <?php if ($numero === $page): ?>
                        <span class="page-link active"><?= $numero ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?= escapeHtml($base_url) ?>journal?page=<?= $numero ?>"><?= $numero ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
