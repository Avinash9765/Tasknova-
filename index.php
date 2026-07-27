<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'TaskNova — Plan, assign, and ship work in one place';
$bodyClass = 'lp';
require_once __DIR__ . '/includes/header.php';
?>
<nav id="navWrap" class="navbar navbar-expand-lg landing-nav sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#"><i class="bi bi-diagram-3-fill"></i> TaskNova</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#landingNav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="landingNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="#features"><?= htmlspecialchars(t('landing.nav_features')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="#preview"><?= htmlspecialchars(t('lp.nav_product')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="#workflow"><?= htmlspecialchars(t('landing.nav_workflow')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="#testimonials"><?= htmlspecialchars(t('lp.nav_customers')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="#pricing"><?= htmlspecialchars(t('landing.nav_pricing')) ?></a></li>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <?php $widgetVariant = 'onDark'; require __DIR__ . '/includes/theme_lang_widget.php'; ?>
        <div class="d-flex gap-2">
          <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-outline-light"><?= htmlspecialchars(t('landing.sign_in')) ?></a>
          <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary"><?= htmlspecialchars(t('landing.get_started')) ?></a>
        </div>
      </div>
    </div>
  </div>
</nav>

<!-- ==================== HERO ==================== -->
<header class="hero" id="hero">
  <div class="hero-bg" aria-hidden="true">
    <div class="hero-aurora"></div>
    <div class="hero-grid-tex"></div>
    <span class="hero-orb orb-1"></span>
    <span class="hero-orb orb-2"></span>
    <span class="hero-orb orb-3"></span>
  </div>

  <div class="container hero-grid">
    <div class="hero-copy">
      <a href="#preview" class="hero-pill"><span class="pill-dot"></span> <?= htmlspecialchars(t('lp.hero_pill')) ?> <i class="bi bi-arrow-right"></i></a>
      <h1><?= t('hero.title') ?></h1>
      <p class="hero-sub"><?= htmlspecialchars(t('hero.sub')) ?></p>
      <div class="hero-cta">
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-lg btn-glow"><?= htmlspecialchars(t('hero.cta_primary')) ?></a>
        <a href="#preview" class="btn btn-ghost btn-lg"><i class="bi bi-play-circle"></i> <?= htmlspecialchars(t('lp.hero_cta2')) ?></a>
      </div>
      <div class="hero-badges">
        <span><i class="bi bi-shield-check"></i> <?= htmlspecialchars(t('lp.badge_security')) ?></span>
        <span><i class="bi bi-lightning-charge-fill"></i> <?= htmlspecialchars(t('lp.badge_setup')) ?></span>
        <span><i class="bi bi-credit-card-2-front"></i> <?= htmlspecialchars(t('lp.badge_nocard')) ?></span>
      </div>
      <div class="hero-metrics">
        <div class="hm-item"><span class="hm-v"><span class="counter" data-to="10000" data-suffix="+">0</span></span><span class="hm-l"><?= htmlspecialchars(t('lp.metric_tasks')) ?></span></div>
        <div class="hm-item"><span class="hm-v"><span class="counter" data-to="98" data-suffix="%">0</span></span><span class="hm-l"><?= htmlspecialchars(t('lp.metric_sat')) ?></span></div>
        <div class="hm-item"><span class="hm-v"><span class="counter" data-to="500" data-suffix="+">0</span></span><span class="hm-l"><?= htmlspecialchars(t('lp.metric_projects')) ?></span></div>
        <div class="hm-item"><span class="hm-v"><span class="counter" data-to="99.9" data-suffix="%" data-decimals="1">0</span></span><span class="hm-l"><?= htmlspecialchars(t('lp.metric_uptime')) ?></span></div>
      </div>
    </div>

    <div class="hero-visual" id="heroVisual">
      <div class="app-window app-window-hero reveal" data-depth="0.6">
        <div class="aw-top"><span class="aw-dot"></span><span class="aw-dot"></span><span class="aw-dot"></span>
          <span class="aw-url">app.tasknova.io/dashboard</span><span class="aw-search"><i class="bi bi-search"></i></span></div>
        <div class="aw-body">
          <aside class="aw-side">
            <div class="aw-brand"><span>◆</span> TaskNova</div>
            <div class="aw-nav on"><i class="bi bi-speedometer2"></i> <?= htmlspecialchars(t('nav.dashboard')) ?></div>
            <div class="aw-nav"><i class="bi bi-kanban"></i> <?= htmlspecialchars(t('nav.projects')) ?></div>
            <div class="aw-nav"><i class="bi bi-check2-square"></i> <?= htmlspecialchars(t('nav.tasks')) ?></div>
            <div class="aw-nav"><i class="bi bi-columns-gap"></i> <?= htmlspecialchars(t('nav.board')) ?></div>
            <div class="aw-nav"><i class="bi bi-calendar3"></i> <?= htmlspecialchars(t('nav.calendar')) ?></div>
            <div class="aw-nav"><i class="bi bi-graph-up"></i> <?= htmlspecialchars(t('nav.analytics')) ?></div>
            <div class="aw-user"><span class="aw-ava g1">AL</span> Alex Lee</div>
          </aside>
          <main class="aw-main">
            <div class="aw-greet"><div><strong><?= htmlspecialchars(t('lp.mk_greet')) ?></strong><small><?= htmlspecialchars(t('lp.mk_greet_sub')) ?></small></div>
              <div class="aw-avastack"><span class="aw-ava g1">AL</span><span class="aw-ava g2">PN</span><span class="aw-ava g3">DC</span><span class="aw-ava more">+4</span></div></div>
            <div class="aw-kpis">
              <div class="aw-kpi"><span class="k-v">128</span><span class="k-l"><?= htmlspecialchars(t('lp.mk_tasks')) ?></span><span class="k-t up">+8%</span></div>
              <div class="aw-kpi"><span class="k-v">92%</span><span class="k-l"><?= htmlspecialchars(t('lp.mk_ontime')) ?></span><span class="k-t up">+3%</span></div>
              <div class="aw-kpi"><span class="k-v">14</span><span class="k-l"><?= htmlspecialchars(t('lp.mk_projects')) ?></span><span class="k-t"><?= htmlspecialchars(t('projects.status_active')) ?></span></div>
            </div>
            <div class="aw-2col">
              <div class="aw-panel">
                <div class="aw-panel-h"><?= htmlspecialchars(t('lp.mk_completed')) ?></div>
                <div class="aw-chart">
                  <span style="--h:38%"></span><span style="--h:62%"></span><span style="--h:48%"></span>
                  <span style="--h:80%"></span><span style="--h:58%"></span><span style="--h:92%"></span><span style="--h:70%"></span>
                </div>
              </div>
              <div class="aw-panel aw-panel-donut">
                <div class="aw-panel-h"><?= htmlspecialchars(t('lp.mk_health')) ?></div>
                <div class="aw-donut"><div class="aw-donut-h"><strong>86</strong></div></div>
              </div>
            </div>
          </main>
        </div>
      </div>

      <div class="float-card fc-ai reveal" data-depth="2.4"><div class="fc-ai-orb fc-ai-orb-img"><img src="<?= APP_URL ?>/assets/img/ai-bot.svg" alt="AI"></div>
        <div><strong>TaskNova AI</strong><small><?= htmlspecialchars(t('lp.fc_ai_msg')) ?></small></div></div>
      <div class="float-card fc-done reveal" data-depth="2.8"><span class="fc-check"><i class="bi bi-check-lg"></i></span>
        <div><strong><?= htmlspecialchars(t('lp.fc_done_title')) ?></strong><small>Ship v2.1 release</small></div></div>
      <div class="float-card fc-stat reveal" data-depth="3.2"><span class="fc-trend"><i class="bi bi-graph-up-arrow"></i></span>
        <div><strong>+8%</strong><small><?= htmlspecialchars(t('lp.fc_throughput')) ?></small></div></div>
      <div class="float-card fc-team reveal" data-depth="2"><div class="fc-team-avas"><span class="aw-ava g1">AL</span><span class="aw-ava g2">PN</span><span class="aw-ava g3">DC</span></div>
        <div><strong><?= htmlspecialchars(t('lp.fc_team_title')) ?></strong><small><?= htmlspecialchars(t('lp.fc_team_sub')) ?></small></div></div>
      <div class="float-card fc-cal reveal" data-depth="2.6"><div class="fc-cal-ico"><span><?= date('D') ?></span><b><?= date('j') ?></b></div>
        <div><strong><?= htmlspecialchars(t('lp.fc_cal_title')) ?></strong><small><?= htmlspecialchars(t('lp.chat_today')) ?> · 3:00 PM</small></div></div>
      <div class="float-card fc-goal reveal" data-depth="3"><div class="fc-ring-gauge fc-ring-95"><span>95%</span></div>
        <div><strong><?= htmlspecialchars(t('lp.fc_goal_title')) ?></strong><small><?= htmlspecialchars(t('lp.fc_goal_sub')) ?></small></div></div>
    </div>
  </div>

  <div class="hero-fade" aria-hidden="true"></div>
</header>

<!-- ==================== TRUSTED BY ==================== -->
<section class="trusted">
  <div class="container">
    <p class="trusted-label"><?= htmlspecialchars(t('lp.trusted')) ?></p>
    <div class="logo-cloud">
      <span><i class="bi bi-cloud-fill"></i> Nimbus</span>
      <span><i class="bi bi-triangle-fill"></i> Vertex</span>
      <span><i class="bi bi-infinity"></i> Loopwork</span>
      <span><i class="bi bi-compass-fill"></i> Northwind</span>
      <span><i class="bi bi-hexagon-fill"></i> Quanta</span>
      <span><i class="bi bi-circle-fill"></i> Orbit</span>
    </div>
  </div>
</section>

<!-- ==================== PRODUCT PREVIEW ==================== -->
<section id="preview" class="preview-section">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.preview_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.preview_title')) ?></h2>
      <p class="section-sub"><?= htmlspecialchars(t('lp.preview_sub')) ?></p>
    </div>
    <div class="preview-tabs reveal">
      <span class="on"><i class="bi bi-columns-gap"></i> <?= htmlspecialchars(t('lp.tab_board')) ?></span>
      <span><i class="bi bi-graph-up-arrow"></i> <?= htmlspecialchars(t('lp.tab_analytics')) ?></span>
      <span><i class="bi bi-stars"></i> <?= htmlspecialchars(t('lp.tab_ai')) ?></span>
      <span><i class="bi bi-calendar3"></i> <?= htmlspecialchars(t('lp.tab_calendar')) ?></span>
    </div>
    <div class="app-window app-window-lg reveal">
      <div class="aw-top"><span class="aw-dot"></span><span class="aw-dot"></span><span class="aw-dot"></span><span class="aw-url">app.tasknova.io/board</span></div>
      <div class="aw-body">
        <aside class="aw-side">
          <div class="aw-brand"><span>◆</span> TaskNova</div>
          <div class="aw-nav"><i class="bi bi-speedometer2"></i> <?= htmlspecialchars(t('nav.dashboard')) ?></div>
          <div class="aw-nav on"><i class="bi bi-columns-gap"></i> <?= htmlspecialchars(t('nav.board')) ?></div>
          <div class="aw-nav"><i class="bi bi-calendar3"></i> <?= htmlspecialchars(t('nav.calendar')) ?></div>
          <div class="aw-nav"><i class="bi bi-people"></i> <?= htmlspecialchars(t('nav.team')) ?></div>
          <div class="aw-nav"><i class="bi bi-trophy"></i> <?= htmlspecialchars(t('nav.goals')) ?></div>
        </aside>
        <main class="aw-main aw-board">
          <?php
          $cols = [t('lp.col_todo')     => ['todo', ['Design onboarding email', 'Write pricing copy']],
                   t('lp.col_progress') => ['progress', ['Build responsive navbar', 'API rate limiting']],
                   t('lp.col_review')   => ['review', ['Onboarding checklist']],
                   t('lp.col_done')     => ['done', ['Landing page copy', 'Ship v2.1']]];
          foreach ($cols as $name => [$cls, $cards]): ?>
            <div class="awb-col">
              <div class="awb-head"><span class="awb-dot d-<?= $cls ?>"></span><?= htmlspecialchars($name) ?> <em><?= count($cards) ?></em></div>
              <?php foreach ($cards as $c): ?><div class="awb-card"><p><?= htmlspecialchars($c) ?></p><span class="awb-chip c-<?= $cls ?>"></span></div><?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </main>
      </div>
    </div>
  </div>
</section>

<!-- ==================== FEATURES ==================== -->
<section id="features" class="features-section">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('features.eyebrow')) ?></span>
      <h2><?= t('features.title') ?></h2>
    </div>
    <div class="row g-4">
      <?php
      $feats = [
        ['bi-kanban', 'grad-indigo', t('features.f1_title'), t('features.f1_desc')],
        ['bi-bar-chart-fill', 'grad-teal', t('features.f2_title'), t('features.f2_desc')],
        ['bi-search', 'grad-violet', t('features.f3_title'), t('features.f3_desc')],
        ['bi-shield-lock-fill', 'grad-rose', t('features.f4_title'), t('features.f4_desc')],
        ['bi-bell-fill', 'grad-amber', t('features.f5_title'), t('features.f5_desc')],
        ['bi-stars', 'grad-sky', t('features.f6_title'), t('features.f6_desc')],
      ];
      foreach ($feats as [$icon, $grad, $title, $desc]): ?>
        <div class="col-md-6 col-lg-4">
          <div class="feature-card reveal">
            <div class="feature-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
            <h5><?= $title ?></h5>
            <p><?= htmlspecialchars($desc) ?></p>
            <a href="<?= APP_URL ?>/auth/register.php" class="feature-link"><?= htmlspecialchars(t('lp.learn_more')) ?> <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==================== SPOTLIGHT: AI WORKSPACE ==================== -->
<section class="spotlight spotlight-alt">
  <div class="container spot-grid">
    <div class="spot-copy reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.spot_ai_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.spot_ai_title')) ?></h2>
      <p><?= htmlspecialchars(t('lp.spot_ai_desc')) ?></p>
      <ul class="spot-list">
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_ai_li1')) ?></li>
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_ai_li2')) ?></li>
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_ai_li3')) ?></li>
      </ul>
      <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary"><?= htmlspecialchars(t('lp.spot_ai_btn')) ?></a>
    </div>
    <div class="spot-visual reveal">
      <div class="chat-mock">
        <div class="chat-h"><span class="fc-ai-orb fc-ai-orb-img"><img src="<?= APP_URL ?>/assets/img/ai-bot.svg" alt="AI"></span> TaskNova AI</div>
        <div class="chat-b">
          <div class="bubble bot"><?= htmlspecialchars(t('lp.chat_bot1')) ?></div>
          <div class="chat-card"><span class="dot p-urgent"></span> Fix broken links in footer <em><?= htmlspecialchars(t('lp.chat_overdue')) ?></em></div>
          <div class="chat-card"><span class="dot p-high"></span> Build onboarding checklist <em><?= htmlspecialchars(t('lp.chat_today')) ?></em></div>
          <div class="bubble user"><?= htmlspecialchars(t('lp.chat_user1')) ?></div>
          <div class="bubble bot"><?= htmlspecialchars(t('lp.chat_bot2')) ?></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ==================== SPOTLIGHT: ANALYTICS ==================== -->
<section class="spotlight">
  <div class="container spot-grid spot-reverse">
    <div class="spot-copy reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.spot_an_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.spot_an_title')) ?></h2>
      <p><?= htmlspecialchars(t('lp.spot_an_desc')) ?></p>
      <ul class="spot-list">
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_an_li1')) ?></li>
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_an_li2')) ?></li>
        <li><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars(t('lp.spot_an_li3')) ?></li>
      </ul>
      <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary"><?= htmlspecialchars(t('lp.spot_an_btn')) ?></a>
    </div>
    <div class="spot-visual reveal">
      <div class="analytics-mock">
        <div class="am-row">
          <div class="am-tile"><span class="am-v">128</span><span class="am-l"><?= htmlspecialchars(t('lp.am_total')) ?></span></div>
          <div class="am-tile"><span class="am-v">92%</span><span class="am-l"><?= htmlspecialchars(t('lp.am_completion')) ?></span></div>
        </div>
        <div class="am-donut"><div class="am-donut-hole"><strong>86</strong><small><?= htmlspecialchars(t('lp.am_score')) ?></small></div></div>
        <div class="am-bars"><span style="height:40%"></span><span style="height:65%"></span><span style="height:52%"></span><span style="height:88%"></span><span style="height:60%"></span><span style="height:95%"></span></div>
      </div>
    </div>
  </div>
</section>

<!-- ==================== HOW IT WORKS ==================== -->
<section id="workflow" class="workflow-section">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('workflow.eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('workflow.title')) ?></h2>
    </div>
    <div class="row g-4">
      <div class="col-md-4"><div class="workflow-step reveal"><div class="workflow-number">1</div>
        <h5><?= htmlspecialchars(t('workflow.s1_title')) ?></h5><p><?= htmlspecialchars(t('workflow.s1_desc')) ?></p></div></div>
      <div class="col-md-4"><div class="workflow-step reveal"><div class="workflow-number">2</div>
        <h5><?= t('workflow.s2_title') ?></h5><p><?= htmlspecialchars(t('workflow.s2_desc')) ?></p></div></div>
      <div class="col-md-4"><div class="workflow-step reveal"><div class="workflow-number">3</div>
        <h5><?= t('workflow.s3_title') ?></h5><p><?= htmlspecialchars(t('workflow.s3_desc')) ?></p></div></div>
    </div>
  </div>
</section>

<!-- ==================== TESTIMONIALS ==================== -->
<section id="testimonials" class="testimonials">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.testi_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.testi_title')) ?></h2>
    </div>
    <div class="row g-4">
      <?php
      $quotes = [
        [t('lp.testi_q1'), 'Priya Nair', t('lp.testi_r1'), 'Nimbus', 'PN', 'grad-indigo'],
        [t('lp.testi_q2'), 'Daniel Cho', t('lp.testi_r2'), 'Vertex', 'DC', 'grad-teal'],
        [t('lp.testi_q3'), 'Amara Okafor', t('lp.testi_r3'), 'Loopwork', 'AO', 'grad-violet'],
      ];
      foreach ($quotes as [$q, $name, $role, $co, $ini, $grad]): ?>
        <div class="col-md-4">
          <div class="tcard reveal">
            <div class="tstars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
            <p class="tquote"><?= htmlspecialchars($q) ?></p>
            <div class="twho"><span class="tavatar <?= $grad ?>"><?= $ini ?></span>
              <div><strong><?= htmlspecialchars($name) ?></strong><small><?= htmlspecialchars($role) ?> · <?= htmlspecialchars($co) ?></small></div></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==================== PRICING ==================== -->
<section id="pricing" class="pricing-section">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.pricing_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.pricing_title')) ?></h2>
      <p class="section-sub"><?= htmlspecialchars(t('lp.pricing_sub')) ?></p>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-6 col-lg-4"><div class="pricing-card reveal">
        <div class="pricing-name"><?= htmlspecialchars(t('lp.tier_starter')) ?></div>
        <div class="pricing-price"><span class="pricing-amt">$0</span><span class="pricing-per"><?= htmlspecialchars(t('lp.price_forever')) ?></span></div>
        <p class="pricing-tag"><?= htmlspecialchars(t('lp.tier_starter_tag')) ?></p>
        <ul class="pricing-feats">
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_s1')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_s2')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_s3')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_s4')) ?></li>
        </ul>
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-outline-primary w-100"><?= htmlspecialchars(t('lp.btn_get_started')) ?></a>
      </div></div>
      <div class="col-md-6 col-lg-4"><div class="pricing-card pricing-featured reveal">
        <span class="pricing-badge"><?= htmlspecialchars(t('lp.badge_popular')) ?></span>
        <div class="pricing-name"><?= htmlspecialchars(t('lp.tier_pro')) ?></div>
        <div class="pricing-price"><span class="pricing-amt">$9</span><span class="pricing-per"><?= htmlspecialchars(t('lp.price_per')) ?></span></div>
        <p class="pricing-tag"><?= htmlspecialchars(t('lp.tier_pro_tag')) ?></p>
        <ul class="pricing-feats">
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_p1')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_p2')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_p3')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_p4')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_p5')) ?></li>
        </ul>
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary w-100"><?= htmlspecialchars(t('lp.btn_start_trial')) ?></a>
      </div></div>
      <div class="col-md-6 col-lg-4"><div class="pricing-card reveal">
        <div class="pricing-name"><?= htmlspecialchars(t('lp.tier_business')) ?></div>
        <div class="pricing-price"><span class="pricing-amt">$19</span><span class="pricing-per"><?= htmlspecialchars(t('lp.price_per')) ?></span></div>
        <p class="pricing-tag"><?= htmlspecialchars(t('lp.tier_business_tag')) ?></p>
        <ul class="pricing-feats">
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_b1')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_b2')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_b3')) ?></li>
          <li><i class="bi bi-check-lg"></i> <?= htmlspecialchars(t('lp.feat_b4')) ?></li>
        </ul>
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-outline-primary w-100"><?= htmlspecialchars(t('lp.btn_contact_sales')) ?></a>
      </div></div>
    </div>
  </div>
</section>

<!-- ==================== FAQ ==================== -->
<section id="faq" class="faq-section">
  <div class="container">
    <div class="section-heading reveal">
      <span class="eyebrow"><?= htmlspecialchars(t('lp.faq_eyebrow')) ?></span>
      <h2><?= htmlspecialchars(t('lp.faq_title')) ?></h2>
    </div>
    <div class="faq-list reveal">
      <?php
      $faqs = [
        [t('lp.faq_q1'), t('lp.faq_a1')],
        [t('lp.faq_q2'), t('lp.faq_a2')],
        [t('lp.faq_q3'), t('lp.faq_a3')],
        [t('lp.faq_q4'), t('lp.faq_a4')],
        [t('lp.faq_q5'), t('lp.faq_a5')],
      ];
      foreach ($faqs as $i => [$q, $a]): ?>
        <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
          <summary><?= htmlspecialchars($q) ?><i class="bi bi-plus-lg faq-ico"></i></summary>
          <div class="faq-a"><?= htmlspecialchars($a) ?></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==================== FINAL CTA ==================== -->
<section class="cta-section">
  <div class="cta-shape cta-shape-1"></div>
  <div class="cta-shape cta-shape-2"></div>
  <div class="container text-center cta-inner reveal">
    <h2><?= htmlspecialchars(t('lp.cta_title')) ?></h2>
    <p><?= htmlspecialchars(t('lp.cta_sub')) ?></p>
    <div class="cta-btns">
      <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-lg btn-cta-primary"><?= htmlspecialchars(t('lp.cta_btn1')) ?></a>
      <a href="#preview" class="btn btn-lg btn-cta-ghost"><?= htmlspecialchars(t('lp.cta_btn2')) ?></a>
    </div>
  </div>
</section>

<script defer src="<?= APP_URL ?>/assets/js/script.js"></script>
<script defer src="<?= APP_URL ?>/assets/js/landing.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
