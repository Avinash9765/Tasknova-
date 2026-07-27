<?php
/**
 * Shared theme + language switcher. Included wherever a nav needs it
 * (app navbar, landing nav, auth pages). Pass $widgetVariant = 'light'
 * when embedding on a dark background (landing/auth) so icons stay legible.
 */
$widgetVariant = $widgetVariant ?? 'default';
$activeLocale = current_locale();
?>
<div class="theme-lang-widget widget-<?= htmlspecialchars($widgetVariant) ?>">
  <button type="button" id="themeToggle" class="icon-btn" title="<?= htmlspecialchars(t('common.toggle_theme')) ?>">
    <i class="bi bi-sun-fill"></i>
  </button>
  <div class="dropdown">
    <button type="button" class="icon-btn" data-bs-toggle="dropdown" title="<?= htmlspecialchars(t('common.language')) ?>">
      <i class="bi bi-translate"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end lang-menu">
      <?php foreach (AVAILABLE_LOCALES as $code => $meta): ?>
        <li>
          <a href="#" class="dropdown-item lang-option<?= $code === $activeLocale ? ' active' : '' ?>" data-lang="<?= htmlspecialchars($code) ?>">
            <span class="lang-flag"><?= $meta['flag'] ?></span> <?= htmlspecialchars($meta['label']) ?>
            <?php if ($code === $activeLocale): ?><i class="bi bi-check-lg ms-auto"></i><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
