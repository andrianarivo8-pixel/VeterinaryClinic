# AGENTS — Views (PHP)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML and fragments only. Use native PHP templates under `app/views/`.

## Nuances

1. Controllers call `$app->render('name', $data)`. Flight maps names to `app/views/name.php` because `flight.views.extension` is `.php`.
2. Keep `layout.php` as the shared page shell. Render page content, then include the layout.
3. Variables: `$base_url`, `$csp_nonce`, `$app_env`, and controller data are extracted by Flight or set on the View.
4. Escape all dynamic HTML with `escapeHtml(...)`. Never concatenate unescaped request or database values into HTML.
5. No DB calls and no Flight facades in templates.
6. Use external assets under `public/` where possible. If inline `<style>` or `<script>` is required, use the CSP nonce.
7. JSON APIs must return `$app->json(...)`, not a PHP view.

## Layout pattern

```php
<?php
$title = 'Titre';
ob_start();
?>
<div class="card">...</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
```

## Do not

- Add Twig syntax or `.twig` files.
- Use `|raw` or print unescaped user/database values.
- Put database queries or secrets in views.
