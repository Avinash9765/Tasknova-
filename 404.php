<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page not found — TaskNova';
require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-column align-items-center justify-content-center text-center" style="min-height:80vh;">
  <h1 class="display-1 fw-bold" style="color:var(--indigo)">404</h1>
  <p class="text-muted mb-4">This page took a wrong turn on the board.</p>
  <a href="<?= APP_URL ?>/" class="btn btn-primary">Back to home</a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
