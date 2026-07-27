<?php
/**
 * TaskNova — App shell chrome: fixed sidebar + topbar + FAB.
 * Included by every authenticated app page. Everything here is
 * position:fixed / out-of-flow, so page markup stays untouched;
 * CSS offsets .app-shell for the sidebar width + topbar height.
 */
$user = current_user();
$currentSection = explode('/', trim($_SERVER['SCRIPT_NAME'] ?? '', '/'))[0] ?? '';
$currentScript  = basename($_SERVER['SCRIPT_NAME'] ?? '');
// Board lives under /tasks/ too, so distinguish it from the Tasks list explicitly.
$isBoard = ($currentSection === 'tasks' && $currentScript === 'board.php');
$isAdmin = (($user['role_name'] ?? '') === 'admin');
$GLOBALS['__app_shell'] = true; // tells footer.php to skip the marketing footer

if (!function_exists('nav_active')) {
    function nav_active(string $section, string $current): string {
        return $section === $current ? ' active' : '';
    }
}
?>
<a href="#tnMain" class="skip-link">Skip to main content</a>

<!-- ===================== SIDEBAR ===================== -->
<aside class="tn-sidebar" id="tnSidebar" aria-label="Primary navigation">
  <a class="tn-brand" href="<?= APP_URL ?>/dashboard/index.php">
    <span class="tn-brand-glyph">◆</span><span class="tn-brand-text">TaskNova</span>
  </a>

  <nav class="tn-nav">
    <a class="tn-nav-link<?= nav_active('dashboard', $currentSection) ?>" href="<?= APP_URL ?>/dashboard/index.php">
      <i class="bi bi-speedometer2"></i><span><?= htmlspecialchars(t('nav.dashboard')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('projects', $currentSection) ?>" href="<?= APP_URL ?>/projects/index.php">
      <i class="bi bi-kanban"></i><span><?= htmlspecialchars(t('nav.projects')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('team', $currentSection) ?>" href="<?= APP_URL ?>/team/index.php">
      <i class="bi bi-people"></i><span><?= htmlspecialchars(t('nav.team')) ?></span>
    </a>
    <a class="tn-nav-link<?= ($currentSection === 'tasks' && !$isBoard) ? ' active' : '' ?>" href="<?= APP_URL ?>/tasks/index.php">
      <i class="bi bi-check2-square"></i><span><?= htmlspecialchars(t('nav.tasks')) ?></span>
    </a>
    <a class="tn-nav-link<?= $isBoard ? ' active' : '' ?>" href="<?= APP_URL ?>/tasks/board.php">
      <i class="bi bi-columns-gap"></i><span><?= htmlspecialchars(t('nav.board')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('calendar', $currentSection) ?>" href="<?= APP_URL ?>/calendar/index.php">
      <i class="bi bi-calendar3"></i><span><?= htmlspecialchars(t('nav.calendar')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('gantt', $currentSection) ?>" href="<?= APP_URL ?>/gantt/index.php">
      <i class="bi bi-bar-chart-steps"></i><span><?= htmlspecialchars(t('nav.timeline')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('notes', $currentSection) ?>" href="<?= APP_URL ?>/notes/index.php">
      <i class="bi bi-sticky"></i><span><?= htmlspecialchars(t('nav.notes')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('goals', $currentSection) ?>" href="<?= APP_URL ?>/goals/index.php">
      <i class="bi bi-trophy"></i><span><?= htmlspecialchars(t('nav.goals')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('activity', $currentSection) ?>" href="<?= APP_URL ?>/activity/index.php">
      <i class="bi bi-clock-history"></i><span><?= htmlspecialchars(t('nav.activity')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('notifications', $currentSection) ?>" href="<?= APP_URL ?>/notifications/index.php">
      <i class="bi bi-bell"></i><span><?= htmlspecialchars(t('nav.notifications')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('reports', $currentSection) ?>" href="<?= APP_URL ?>/reports/index.php">
      <i class="bi bi-file-earmark-bar-graph"></i><span><?= htmlspecialchars(t('nav.reports')) ?></span>
    </a>
    <a class="tn-nav-link<?= nav_active('security', $currentSection) ?>" href="<?= APP_URL ?>/security/index.php">
      <i class="bi bi-shield-lock"></i><span><?= htmlspecialchars(t('nav.security')) ?></span>
    </a>

    <?php if ($isAdmin): ?>
      <div class="tn-nav-sep"><?= htmlspecialchars(t('nav.admin')) ?></div>
      <a class="tn-nav-link<?= nav_active('admin', $currentSection) ?>" href="<?= APP_URL ?>/admin/index.php">
        <i class="bi bi-shield-lock"></i><span><?= htmlspecialchars(t('nav.admin')) ?></span>
      </a>
      <a class="tn-nav-link" href="<?= APP_URL ?>/admin/analytics.php">
        <i class="bi bi-graph-up-arrow"></i><span><?= htmlspecialchars(t('nav.analytics')) ?></span>
      </a>
    <?php endif; ?>
  </nav>

  <div class="tn-sidebar-foot">
    <div class="dropdown dropup w-100">
      <a href="#" class="tn-user" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="<?= APP_URL . '/' . htmlspecialchars($user['avatar'] ?? 'assets/img/default-avatar.png') ?>" class="avatar-sm" alt="avatar">
        <span class="tn-user-name"><?= htmlspecialchars($user['full_name'] ?? 'User') ?></span>
        <i class="bi bi-three-dots ms-auto"></i>
      </a>
      <ul class="dropdown-menu w-100">
        <li><a class="dropdown-item" href="<?= APP_URL ?>/profile/index.php"><i class="bi bi-person"></i> <?= htmlspecialchars(t('nav.profile')) ?></a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> <?= htmlspecialchars(t('nav.logout')) ?></a></li>
      </ul>
    </div>
  </div>
</aside>

<!-- ===================== TOPBAR ===================== -->
<header class="tn-topbar">
  <button class="tn-burger" id="tnBurger" type="button" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
  <a class="tn-topbar-brand" href="<?= APP_URL ?>/dashboard/index.php"><span class="tn-brand-glyph">◆</span> TaskNova</a>

  <button class="tn-search-trigger" id="tnSearchTrigger" type="button" aria-label="Search (Ctrl+K)">
    <i class="bi bi-search"></i><span><?= htmlspecialchars(t('nav.search_ph')) ?></span><kbd class="tn-kbd"><span class="tn-kbd-cmd">⌘</span>K</kbd>
  </button>

  <div class="tn-topbar-actions">
    <button class="icon-btn" id="tnFocusOpenBtn" type="button" aria-label="Focus mode & Pomodoro" title="Focus mode (Pomodoro)"><i class="bi bi-stopwatch"></i></button>
    <button class="icon-btn tn-ai-btn" id="tnAiToggle" type="button" aria-label="Open AI assistant" title="Ask TaskNova AI"><img src="<?= APP_URL ?>/assets/img/ai-bot.svg" alt="AI" class="tn-ai-glyph"></button>
    <button class="icon-btn" id="tnCzToggle" type="button" aria-label="Customize appearance" title="Customize"><i class="bi bi-sliders"></i></button>
    <?php $widgetVariant = 'default'; require __DIR__ . '/theme_lang_widget.php'; ?>
    <div class="dropdown">
      <button class="icon-btn position-relative" data-bs-toggle="dropdown" aria-label="Notifications">
        <i class="bi bi-bell-fill"></i>
        <span id="notifBadge" class="notif-badge d-none">0</span>
      </button>
      <div class="dropdown-menu dropdown-menu-end notif-dropdown">
        <div id="notifList">
          <div class="text-center text-muted py-3"><?= htmlspecialchars(t('common.loading')) ?></div>
        </div>
        <a class="notif-see-all" href="<?= APP_URL ?>/notifications/index.php">See all notifications</a>
      </div>
    </div>
  </div>
</header>

<div class="tn-overlay" id="tnOverlay"></div>

<!-- ===================== THEME CUSTOMIZER ===================== -->
<div class="tn-cz-overlay" id="tnCzOverlay"></div>
<aside class="tn-customizer" id="tnCustomizer" role="dialog" aria-modal="true" aria-label="Appearance settings">
  <div class="tn-cz-head">
    <h5><i class="bi bi-sliders"></i> Customize</h5>
    <button class="icon-btn" id="tnCzClose" type="button" aria-label="Close"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="tn-cz-body">
    <div class="tn-cz-group">
      <label>Theme</label>
      <div class="tn-cz-themes" id="tnCzThemes">
        <button class="tn-cz-opt" data-theme-val="light"><i class="bi bi-sun"></i> Light</button>
        <button class="tn-cz-opt" data-theme-val="dark"><i class="bi bi-moon-stars"></i> Dark</button>
        <button class="tn-cz-opt" data-theme-val="bright"><i class="bi bi-stars"></i> Bright</button>
      </div>
    </div>
    <div class="tn-cz-group">
      <label>Accent color</label>
      <div class="tn-cz-accents" id="tnCzAccents">
        <span class="tn-cz-swatch" data-accent-val="indigo"  style="background:#4F46E5" title="Indigo"></span>
        <span class="tn-cz-swatch" data-accent-val="violet"  style="background:#7C3AED" title="Violet"></span>
        <span class="tn-cz-swatch" data-accent-val="teal"    style="background:#0D9488" title="Teal"></span>
        <span class="tn-cz-swatch" data-accent-val="emerald" style="background:#059669" title="Emerald"></span>
        <span class="tn-cz-swatch" data-accent-val="rose"    style="background:#E11D48" title="Rose"></span>
        <span class="tn-cz-swatch" data-accent-val="amber"   style="background:#D97706" title="Amber"></span>
        <span class="tn-cz-swatch" data-accent-val="sky"     style="background:#0284C7" title="Sky"></span>
      </div>
    </div>
    <div class="tn-cz-group">
      <label>Density</label>
      <div class="tn-cz-density" id="tnCzDensity">
        <button class="tn-cz-opt" data-density-val="comfortable">Comfortable</button>
        <button class="tn-cz-opt" data-density-val="compact">Compact</button>
      </div>
    </div>
  </div>
</aside>

<!-- ===================== FOCUS MODE + POMODORO ===================== -->
<div class="tn-focus" id="tnFocus" role="dialog" aria-modal="true" aria-label="Focus mode" hidden>
  <div class="tn-focus-bg"></div>
  <button class="tn-focus-close" id="tnFocusClose" type="button" aria-label="Exit focus mode"><i class="bi bi-x-lg"></i></button>
  <div class="tn-focus-inner">
    <div class="tn-focus-mode" id="tnFocusMode">Focus session</div>
    <div class="tn-focus-ring">
      <svg viewBox="0 0 240 240" aria-hidden="true">
        <circle class="ring-track" cx="120" cy="120" r="110"></circle>
        <circle class="ring-prog" id="tnFocusRing" cx="120" cy="120" r="110"></circle>
      </svg>
      <div class="tn-focus-time" id="tnFocusTime" aria-live="polite">25:00</div>
    </div>
    <input class="tn-focus-task" id="tnFocusTask" placeholder="What are you focusing on?" maxlength="120" aria-label="Focus task">
    <div class="tn-focus-controls">
      <button id="tnFocusToggle" class="tn-focus-btn primary" type="button"><i class="bi bi-play-fill"></i> <span>Start</span></button>
      <button id="tnFocusReset" class="tn-focus-btn" type="button" aria-label="Reset"><i class="bi bi-arrow-counterclockwise"></i></button>
      <button id="tnFocusSkip" class="tn-focus-btn" type="button" aria-label="Skip to next"><i class="bi bi-skip-forward-fill"></i></button>
    </div>
    <div class="tn-focus-sessions" id="tnFocusSessions" aria-label="Completed focus sessions"></div>
    <div class="tn-focus-settings">
      <label>Focus <input type="number" id="tnFocusWork" min="1" max="90" value="25"> min</label>
      <label>Break <input type="number" id="tnFocusBreak" min="1" max="30" value="5"> min</label>
    </div>
  </div>
</div>
<!-- Mini pill: keeps the timer visible after you close the overlay & navigate -->
<button class="tn-pomo-pill" id="tnPomoPill" type="button" aria-label="Open focus timer" hidden>
  <span class="tn-pomo-dot"></span><span id="tnPomoPillTime">25:00</span>
</button>

<!-- ===================== COMMAND PALETTE (⌘/Ctrl+K) ===================== -->
<div class="tn-cmdk" id="tnCmdk" role="dialog" aria-modal="true" aria-label="Command palette" hidden>
  <div class="tn-cmdk-backdrop" id="tnCmdkBackdrop"></div>
  <div class="tn-cmdk-panel" role="combobox" aria-expanded="true" aria-haspopup="listbox">
    <div class="tn-cmdk-input">
      <i class="bi bi-search"></i>
      <input type="text" id="tnCmdkInput" placeholder="<?= htmlspecialchars(t('cmd.ph')) ?>" autocomplete="off"
             aria-label="Search or run a command" aria-controls="tnCmdkResults" aria-activedescendant="">
      <kbd class="tn-kbd">esc</kbd>
    </div>
    <div class="tn-cmdk-results" id="tnCmdkResults" role="listbox" aria-label="Results"></div>
    <div class="tn-cmdk-foot">
      <span><kbd class="tn-kbd">↑</kbd><kbd class="tn-kbd">↓</kbd> <?= htmlspecialchars(t('sc.nav')) ?></span>
      <span><kbd class="tn-kbd">↵</kbd> <?= htmlspecialchars(t('sc.select')) ?></span>
      <span class="ms-auto"><kbd class="tn-kbd">?</kbd> <?= htmlspecialchars(t('sc.shortcuts_hint')) ?></span>
    </div>
  </div>
</div>

<!-- ===================== KEYBOARD SHORTCUTS HELP ===================== -->
<div class="tn-shortcuts" id="tnShortcuts" role="dialog" aria-modal="true" aria-label="Keyboard shortcuts" hidden>
  <div class="tn-shortcuts-backdrop" id="tnShortcutsBackdrop"></div>
  <div class="tn-shortcuts-panel">
    <div class="tn-shortcuts-head"><h5><i class="bi bi-keyboard"></i> <?= htmlspecialchars(t('sc.title')) ?></h5>
      <button class="icon-btn" id="tnShortcutsClose" type="button" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="tn-shortcuts-body">
      <div class="tn-sc-group">
        <h6><?= htmlspecialchars(t('sc.general')) ?></h6>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('sc.open_palette')) ?></span><span><kbd class="tn-kbd">Ctrl</kbd><kbd class="tn-kbd">K</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('sc.open_ai')) ?></span><span><kbd class="tn-kbd">Ctrl</kbd><kbd class="tn-kbd">J</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('sc.this_help')) ?></span><span><kbd class="tn-kbd">?</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('sc.close')) ?></span><span><kbd class="tn-kbd">Esc</kbd></span></div>
      </div>
      <div class="tn-sc-group">
        <h6><?= htmlspecialchars(t('sc.goto')) ?></h6>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('nav.dashboard')) ?></span><span><kbd class="tn-kbd">g</kbd><kbd class="tn-kbd">d</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('nav.projects')) ?></span><span><kbd class="tn-kbd">g</kbd><kbd class="tn-kbd">p</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('nav.tasks')) ?></span><span><kbd class="tn-kbd">g</kbd><kbd class="tn-kbd">t</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('nav.board')) ?></span><span><kbd class="tn-kbd">g</kbd><kbd class="tn-kbd">b</kbd></span></div>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('nav.calendar')) ?></span><span><kbd class="tn-kbd">g</kbd><kbd class="tn-kbd">c</kbd></span></div>
      </div>
      <div class="tn-sc-group">
        <h6><?= htmlspecialchars(t('sc.create')) ?></h6>
        <div class="tn-sc-row"><span><?= htmlspecialchars(t('cmd.new_task')) ?></span><span><kbd class="tn-kbd">n</kbd></span></div>
      </div>
    </div>
  </div>
</div>

<!-- ===================== AI ASSISTANT ===================== -->
<div class="tn-ai-overlay" id="tnAiOverlay"></div>
<aside class="tn-ai" id="tnAi" role="dialog" aria-modal="true" aria-label="AI assistant">
  <div class="tn-ai-head">
    <div class="tn-ai-title"><span class="tn-ai-orb tn-ai-orb-img"><img src="<?= APP_URL ?>/assets/img/ai-bot.svg" alt="TaskNova AI"></span>
      <div><strong>TaskNova AI</strong><small>Ask about your work</small></div>
    </div>
    <button class="icon-btn" id="tnAiClose" type="button" aria-label="Close"><i class="bi bi-x-lg"></i></button>
  </div>

  <div class="tn-ai-log" id="tnAiLog" aria-live="polite">
    <!-- messages injected here; a greeting is added on first open -->
  </div>

  <div class="tn-ai-suggests" id="tnAiSuggests"></div>

  <form class="tn-ai-input" id="tnAiForm" autocomplete="off">
    <input type="text" id="tnAiText" placeholder="Ask about your tasks…" aria-label="Message" maxlength="500">
    <button type="submit" class="tn-ai-send" aria-label="Send"><i class="bi bi-arrow-up"></i></button>
  </form>
</aside>

<!-- ===================== FLOATING ACTION BUTTON ===================== -->
<div class="tn-fab-wrap" id="tnFabWrap">
  <div class="tn-fab-menu">
    <a href="<?= APP_URL ?>/projects/index.php" class="tn-fab-item"><i class="bi bi-diagram-3"></i> <?= htmlspecialchars(t('projects.new')) ?></a>
    <a href="<?= APP_URL ?>/tasks/index.php?new=1" class="tn-fab-item"><i class="bi bi-check2-square"></i> <?= htmlspecialchars(t('tasks.new')) ?></a>
  </div>
  <button class="tn-fab" id="tnFab" type="button" aria-label="Quick create"><i class="bi bi-plus-lg"></i></button>
</div>
