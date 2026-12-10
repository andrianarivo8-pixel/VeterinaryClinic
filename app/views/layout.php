<?php

declare(strict_types=1);


$title = isset($title) ? (string) $title : 'Docteur Pet — Clinique vétérinaire';
$baseUrl = isset($base_url) ? rtrim((string) $base_url, '/') . '/' : '/';
$nonce = isset($csp_nonce) ? (string) $csp_nonce : '';
$content = isset($content) ? (string) $content : '';
$filAriane = isset($fil_ariane) && is_array($fil_ariane) ? $fil_ariane : [];
$authPage = isset($auth_page) && $auth_page === true;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($title) ?></title>
    <style<?php if ($nonce !== ''): ?> nonce="<?= escapeHtml($nonce) ?>"<?php endif; ?>>
        :root { --bg:#0f1419; --panel:#1a2332; --panel-alt:#141c28; --text:#e7ecf3; --muted:#8b9bb4; --accent:#3d8bfd; --accent-hover:#62a2ff; --border:#2a3548; --danger:#e05d5d; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; background:radial-gradient(circle at top right,#1c3150 0,var(--bg) 42%); color:var(--text); line-height:1.5; min-height:100vh; }
        a { color:var(--accent); text-decoration:none; } a:hover { color:var(--accent-hover); text-decoration:underline; }
        header { border-bottom:1px solid var(--border); padding:1rem 1.5rem; display:flex; gap:1.5rem; align-items:center; justify-content:space-between; flex-wrap:wrap; background:var(--panel); }
        header .brand { font-weight:700; letter-spacing:.02em; color:var(--text); } header nav { display:flex; gap:1rem; font-size:.95rem; flex-wrap:wrap; }
        .auth-shell { max-width:560px; margin:3rem auto; } .auth-card { margin:0; padding:2rem; box-shadow:0 18px 45px rgba(0,0,0,.22); } .auth-intro { color:var(--muted); margin-top:-.7rem; margin-bottom:1.5rem; } .auth-card form { display:grid; gap:.45rem; } .auth-card label { font-size:.9rem; font-weight:600; margin-top:.35rem; } .auth-card input { width:100%; background:var(--panel-alt); color:var(--text); border:1px solid var(--border); border-radius:8px; padding:.7rem .8rem; font-size:.95rem; margin-bottom:.45rem; transition:border-color .2s,box-shadow .2s; } .auth-card input:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(61,139,253,.2); } .auth-card .btn { width:100%; margin-top:.7rem; padding:.7rem 1rem; font-weight:700; } .form-error { color:#ff9898; margin:.2rem 0 .6rem; }
        main { max-width:960px; margin:2rem auto; padding:0 1.5rem; }
        .breadcrumb { display:flex; flex-wrap:wrap; gap:.45rem; align-items:center; margin-bottom:1rem; font-size:.9rem; color:var(--muted); }
        .breadcrumb .sep { opacity:.6; } .card { background:var(--panel); border:1px solid var(--border); border-radius:10px; padding:1.5rem; margin-bottom:1rem; }
        h1 { margin-top:0; font-size:1.75rem; } h2 { margin-top:0; font-size:1.25rem; } .muted { color:var(--muted); font-size:.9rem; }
        .toolbar { display:flex; gap:.75rem; align-items:center; justify-content:space-between; flex-wrap:wrap; margin-bottom:1rem; }
        .search-form { display:flex; gap:.5rem; flex-wrap:wrap; align-items:center; }
        input[type="text"], input[type="search"] { background:var(--panel-alt); color:var(--text); border:1px solid var(--border); border-radius:6px; padding:.5rem .75rem; font-size:.95rem; min-width:240px; }
        .btn { display:inline-block; background:var(--accent); color:#fff; border:1px solid transparent; border-radius:6px; padding:.5rem .9rem; font-size:.9rem; cursor:pointer; text-decoration:none; }
        .btn:hover { background:var(--accent-hover); color:#fff; text-decoration:none; } .btn-secondary { background:transparent; color:var(--text); border-color:var(--border); } .btn-secondary:hover { background:var(--panel-alt); color:var(--text); }
        .table-wrap { overflow-x:auto; } table { width:100%; border-collapse:collapse; margin-top:.5rem; } th,td { text-align:left; padding:.7rem .75rem; border-bottom:1px solid var(--border); }
        th { font-size:.85rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); } th a { color:inherit; } th a:hover { color:var(--text); } tbody tr:hover { background:var(--panel-alt); }
        .pagination { display:flex; gap:.4rem; align-items:center; flex-wrap:wrap; margin-top:1.25rem; } .pagination .page-link { padding:.35rem .7rem; border:1px solid var(--border); border-radius:6px; font-size:.9rem; }
        .pagination .page-link.active { background:var(--accent); border-color:var(--accent); color:#fff; font-weight:600; } .pagination .page-link.disabled { color:var(--muted); opacity:.5; pointer-events:none; }
        .detail-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:1rem; margin-top:1rem; } .detail-item .label { font-size:.8rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); } .detail-item .value { font-size:1rem; margin-top:.2rem; }
        .empty-state { padding:1.5rem; text-align:center; border:1px dashed var(--border); border-radius:8px; color:var(--muted); } ul.posts { list-style:none; padding:0; margin:0; } ul.posts li { padding:.75rem 0; border-bottom:1px solid var(--border); } ul.posts li:last-child { border-bottom:none; }
        code { background:#0b1018; padding:.15rem .4rem; border-radius:4px; font-size:.9em; }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="<?= escapeHtml($baseUrl) ?>">Docteur Pet</a>
        <nav aria-label="Menu principal">
            <?php if ($authPage): ?>
                <a href="<?= escapeHtml($baseUrl) ?>connexion">Connexion</a>
                <a href="<?= escapeHtml($baseUrl) ?>inscription">Inscription</a>
            <?php else: ?>
                <a href="<?= escapeHtml($baseUrl) ?>">Accueil</a>
                <a href="<?= escapeHtml($baseUrl) ?>proprietaires">Propriétaires</a>
                <form class="logout-form" action="<?= escapeHtml($baseUrl) ?>deconnexion" method="POST">
                    <button class="btn btn-secondary" type="submit">Déconnexion</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <?php if ($filAriane !== []): ?>
            <nav aria-label="Fil d'Ariane" class="breadcrumb">
                <?php foreach ($filAriane as $index => $etape): ?>
                    <?php if ($index > 0): ?><span class="sep" aria-hidden="true">/</span><?php endif; ?>
                    <?php if (isset($etape['url']) && $index < count($filAriane) - 1): ?>
                        <a href="<?= escapeHtml($baseUrl . (string) $etape['url']) ?>"><?= escapeHtml($etape['libelle'] ?? '') ?></a>
                    <?php else: ?>
                        <span aria-current="page"><?= escapeHtml($etape['libelle'] ?? '') ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>
