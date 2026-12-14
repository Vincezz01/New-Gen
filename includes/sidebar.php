<?php
/** Renders the sidebar. Needs $connect (mysqli) and the session from php_action/core.php. */
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/branding.php';

function sb_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Name shown in the footer: the logged-in user's username
$sbUserName = 'User';
if (isset($_SESSION['userId'])) {
    $sbStmt = $connect->prepare('SELECT username FROM users WHERE user_id = ?');
    if ($sbStmt) {
        $sbStmt->bind_param('i', $_SESSION['userId']);
        $sbStmt->execute();
        $sbStmt->bind_result($sbFound);
        if ($sbStmt->fetch()) {
            $sbUserName = $sbFound;
        }
        $sbStmt->close();
    }
}
?>
<aside id="sbSidebar" class="sb-sidebar" aria-label="Main navigation">
  <div>
    <div class="sb-top">
      <a href="dashboard.php" class="sb-brand">
        <?= admin_brand_mark(sb_icon('sun')) ?>
      </a>
      <button type="button" id="sbToggleBtn" class="sb-btn" aria-label="Toggle sidebar"><?= sb_icon('menu') ?></button>
    </div>

    <ul class="sb-menu">
      <?php foreach (sb_menu() as $item): ?>
        <?php if (!empty($item['admin']) && !sb_is_admin()) { continue; } ?>

        <?php if (isset($item['children'])): ?>
          <?php
            $isOpen = false;
            foreach ($item['children'] as $child) {
                if (sb_is_active($child)) { $isOpen = true; break; }
            }
          ?>
          <li class="sb-has-sub<?= $isOpen ? ' open' : '' ?>">
            <button type="button" class="sb-link sb-sub-toggle" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
              <span class="sb-icon"><?= $item['icon'] ?></span>
              <span class="sb-label"><?= sb_e($item['label']) ?></span>
              <span class="sb-chevron sb-label"><?= sb_icon('chevron') ?></span>
            </button>
            <ul class="sb-sub">
              <?php foreach ($item['children'] as $child): ?>
                <li>
                  <a href="<?= sb_e($child['url']) ?>" class="sb-link<?= sb_is_active($child) ? ' active' : '' ?>">
                    <span class="sb-label"><?= sb_e($child['label']) ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </li>

        <?php else: ?>
          <li>
            <a href="<?= sb_e($item['url']) ?>" class="sb-link<?= sb_is_active($item) ? ' active' : '' ?>">
              <span class="sb-icon"><?= $item['icon'] ?></span>
              <span class="sb-label"><?= sb_e($item['label']) ?></span>
            </a>
          </li>
        <?php endif; ?>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="sb-footer">
    <span class="sb-link sb-user">
      <span class="sb-icon"><?= sb_icon('users') ?></span><span class="sb-label"><?= sb_e($sbUserName) ?></span>
    </span>
    <a href="logout.php" class="sb-link">
      <span class="sb-icon"><?= sb_icon('logout') ?></span><span class="sb-label">Logout</span>
    </a>
  </div>
</aside>
