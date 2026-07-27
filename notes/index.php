<?php
/**
 * TaskNova — Sticky Notes (personal corkboard).
 * Server-renders the user's notes; notes.js handles add / autosave /
 * color / delete via api/notes.php. DB-backed, so notes follow the user.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT note_id, body, color, updated_at FROM sticky_notes WHERE user_id = ? ORDER BY updated_at DESC');
$stmt->execute([$userId]);
$notes = $stmt->fetchAll();

$colors = ['yellow', 'green', 'blue', 'pink', 'purple', 'orange'];

$pageTitle = 'Sticky Notes — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title mb-1"><i class="bi bi-sticky"></i> <?= htmlspecialchars(t('page.notes_title')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('page.notes_sub')) ?></p>
      </div>
      <button class="btn btn-primary" id="noteAddBtn"><i class="bi bi-plus-lg"></i> <?= htmlspecialchars(t('page.notes_new')) ?></button>
    </div>

    <div class="notes-board" id="notesBoard">
      <?php foreach ($notes as $n): ?>
        <article class="note note-<?= htmlspecialchars(in_array($n['color'], $colors, true) ? $n['color'] : 'yellow') ?>" data-id="<?= (int) $n['note_id'] ?>">
          <div class="note-bar">
            <div class="note-colors">
              <?php foreach ($colors as $c): ?>
                <button type="button" class="note-swatch note-swatch-<?= $c ?><?= $c === $n['color'] ? ' active' : '' ?>" data-color="<?= $c ?>" aria-label="<?= $c ?>"></button>
              <?php endforeach; ?>
            </div>
            <button type="button" class="note-del" aria-label="Delete note"><i class="bi bi-trash"></i></button>
          </div>
          <textarea class="note-body" placeholder="Write something…" maxlength="5000"><?= htmlspecialchars($n['body']) ?></textarea>
          <div class="note-foot"><span class="note-saved"></span><span class="note-time">edited <?= date('M j, g:i A', strtotime($n['updated_at'])) ?></span></div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="notes-empty<?= $notes ? ' d-none' : '' ?>" id="notesEmpty">
      <div class="empty-state"><i class="bi bi-sticky"></i>
        <div class="empty-state-title">No notes yet</div>
        <div class="empty-state-sub">Click “New note” to pin your first thought.</div>
      </div>
    </div>
  </div>
</div>

<!-- template for new notes -->
<template id="noteTemplate">
  <article class="note note-yellow" data-id="">
    <div class="note-bar">
      <div class="note-colors">
        <?php foreach ($colors as $c): ?>
          <button type="button" class="note-swatch note-swatch-<?= $c ?><?= $c === 'yellow' ? ' active' : '' ?>" data-color="<?= $c ?>" aria-label="<?= $c ?>"></button>
        <?php endforeach; ?>
      </div>
      <button type="button" class="note-del" aria-label="Delete note"><i class="bi bi-trash"></i></button>
    </div>
    <textarea class="note-body" placeholder="Write something…" maxlength="5000"></textarea>
    <div class="note-foot"><span class="note-saved"></span><span class="note-time">new</span></div>
  </article>
</template>

<script defer src="<?= APP_URL ?>/assets/js/notes.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
