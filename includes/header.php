<?php
/** Expects optional $pageTitle to be set before include */
$pageTitle = $pageTitle ?? 'TaskNova — Ship work, not busywork';
?>
<!DOCTYPE html>
<?php
$activeTheme = $_SESSION['user']['theme_pref'] ?? $_COOKIE['tasknova_theme'] ?? 'light';
if (!in_array($activeTheme, ['light', 'dark', 'bright'], true)) { $activeTheme = 'light'; }
// Theme Customizer prefs (cookie-based; applied server-side to avoid a flash)
$activeAccent = $_COOKIE['tasknova_accent'] ?? 'indigo';
if (!in_array($activeAccent, ['indigo', 'violet', 'teal', 'emerald', 'rose', 'amber', 'sky'], true)) { $activeAccent = 'indigo'; }
$activeDensity = ($_COOKIE['tasknova_density'] ?? '') === 'compact' ? 'compact' : 'comfortable';
?>
<html lang="<?= htmlspecialchars(current_locale()) ?>" data-theme="<?= htmlspecialchars($activeTheme) ?>" data-accent="<?= htmlspecialchars($activeAccent) ?>" data-density="<?= htmlspecialchars($activeDensity) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<meta name="description" content="TaskNova is a lightweight project & task management platform for small teams — plan, assign, and track work in one place.">
<meta name="robots" content="index, follow">
<meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
<meta property="og:description" content="Plan, assign, and track work in one place.">
<meta property="og:type" content="website">
<link rel="icon" href="<?= APP_URL ?>/assets/img/favicon.svg">
<?php if (function_exists('csrf_token')): ?>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<meta name="app-url" content="<?= APP_URL ?>">
<?php endif; ?>
<script>
  window.APP_URL = <?= json_encode(APP_URL) ?>;
  <?php if (function_exists('csrf_token')): ?>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;<?php endif; ?>
</script>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<!-- App CSS -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<!-- Core JS: loaded here with defer so it runs after the DOM is parsed but
     BEFORE any page-specific script (which appear later in the document).
     This guarantees `bootstrap`, APP_URL and CSRF_TOKEN exist for page scripts. -->
<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="<?= APP_URL ?>/assets/js/main.js"></script>
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '') ?>">
