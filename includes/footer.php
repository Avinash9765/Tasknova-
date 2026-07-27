    <?php if (empty($GLOBALS['__app_shell'])): // marketing footer only outside the app shell ?>
    <footer class="site-footer">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-4 footer-brand-col">
                    <div class="footer-brand"><i class="bi bi-diagram-3-fill"></i> TaskNova</div>
                    <p class="footer-tagline"><?= htmlspecialchars(t('footer.tagline')) ?></p>
                    <form class="footer-news" onsubmit="return false;">
                        <label><?= htmlspecialchars(t('lp.foot_news_label')) ?></label>
                        <div class="footer-news-row">
                            <input type="email" placeholder="you@company.com" aria-label="Email">
                            <button type="submit"><i class="bi bi-arrow-right"></i></button>
                        </div>
                    </form>
                    <div class="footer-social">
                        <a href="#" aria-label="GitHub"><i class="bi bi-github"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                        <a href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-6">
                    <h6><?= htmlspecialchars(t('footer.product')) ?></h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>/#features"><?= htmlspecialchars(t('landing.nav_features')) ?></a></li>
                        <li><a href="<?= APP_URL ?>/#preview"><?= htmlspecialchars(t('lp.foot_tour')) ?></a></li>
                        <li><a href="<?= APP_URL ?>/#pricing"><?= htmlspecialchars(t('landing.nav_pricing')) ?></a></li>
                        <li><a href="<?= APP_URL ?>/dashboard/index.php"><?= htmlspecialchars(t('nav.dashboard')) ?></a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h6><?= htmlspecialchars(t('lp.foot_resources')) ?></h6>
                    <ul class="footer-links">
                        <li><a href="#"><?= htmlspecialchars(t('lp.foot_docs')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('lp.foot_api')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('lp.foot_blog')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('lp.foot_help')) ?></a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h6><?= htmlspecialchars(t('footer.company')) ?></h6>
                    <ul class="footer-links">
                        <li><a href="#"><?= htmlspecialchars(t('footer.about')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('footer.careers')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('footer.contact')) ?></a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h6><?= htmlspecialchars(t('footer.legal')) ?></h6>
                    <ul class="footer-links">
                        <li><a href="#"><?= htmlspecialchars(t('footer.privacy')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('footer.terms')) ?></a></li>
                        <li><a href="#"><?= htmlspecialchars(t('lp.foot_security')) ?></a></li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> TaskNova. <?= htmlspecialchars(t('footer.rights')) ?></span>
                <span><?= htmlspecialchars(t('footer.built')) ?></span>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <!-- Core JS (bootstrap + main.js) is loaded in <head> with defer. -->
    <?php if (!empty($GLOBALS['__app_shell'])): ?>
    <script>
    window.TN_I18N = {
      ph: <?= json_encode(t('cmd.ph')) ?>,
      groups: { Navigate: <?= json_encode(t('cmd.g_navigate')) ?>, Create: <?= json_encode(t('cmd.g_create')) ?>, Actions: <?= json_encode(t('cmd.g_actions')) ?>, Tasks: <?= json_encode(t('cmd.g_tasks')) ?>, Projects: <?= json_encode(t('cmd.g_projects')) ?>, Search: <?= json_encode(t('cmd.g_search')) ?> },
      noResults: <?= json_encode(t('cmd.no_results')) ?>,
      noResultsSub: <?= json_encode(t('cmd.no_results_sub')) ?>,
      cmd: {
        dashboard: <?= json_encode(t('cmd.dashboard')) ?>, projects: <?= json_encode(t('cmd.projects')) ?>, team: <?= json_encode(t('cmd.team')) ?>,
        tasks: <?= json_encode(t('cmd.tasks')) ?>, board: <?= json_encode(t('cmd.board')) ?>, calendar: <?= json_encode(t('cmd.calendar')) ?>,
        timeline: <?= json_encode(t('cmd.timeline')) ?>, activity: <?= json_encode(t('cmd.activity')) ?>, notifications: <?= json_encode(t('cmd.notifications')) ?>,
        reports: <?= json_encode(t('cmd.reports')) ?>, notes: <?= json_encode(t('cmd.notes')) ?>, goals: <?= json_encode(t('cmd.goals')) ?>, security: <?= json_encode(t('cmd.security')) ?>,
        new_task: <?= json_encode(t('cmd.new_task')) ?>, new_project: <?= json_encode(t('cmd.new_project')) ?>, focus: <?= json_encode(t('cmd.focus')) ?>,
        ai: <?= json_encode(t('cmd.ai')) ?>, customize: <?= json_encode(t('cmd.customize')) ?>, toggle_theme: <?= json_encode(t('cmd.toggle_theme')) ?>,
        shortcuts: <?= json_encode(t('cmd.shortcuts')) ?>, signout: <?= json_encode(t('cmd.signout')) ?>
      }
    };
    </script>
    <script defer src="<?= APP_URL ?>/assets/js/assistant.js"></script>
    <script defer src="<?= APP_URL ?>/assets/js/focus.js"></script>
    <script defer src="<?= APP_URL ?>/assets/js/command_palette.js"></script>
    <script defer src="<?= APP_URL ?>/assets/js/accessibility.js"></script>
    <?php endif; ?>
    </body>
</html>
