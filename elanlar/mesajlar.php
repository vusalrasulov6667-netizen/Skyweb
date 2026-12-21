<?php
/**
 * SkyWeb Satış Elanları — user messages
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$user = el_require_login();
$pdo = el_db();
$userId = (int) $user['id'];

/* ---------- Send reply ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adId = (int) ($_POST['ad_id'] ?? 0);
    $otherId = (int) ($_POST['other_id'] ?? 0);
    $body = trim((string) ($_POST['body'] ?? ''));
    $backUrl = el_url('mesajlar.php' . ($adId > 0 && $otherId > 0 ? '?ad=' . $adId . '&with=' . $otherId : ''));

    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        el_flash('error', 'Təhlükəsizlik xətası. Yenidən cəhd edin.');
        header('Location: ' . $backUrl);
        exit;
    }
    if ($adId <= 0 || $otherId <= 0 || $otherId === $userId) {
        el_flash('error', 'Yanlış mesaj ünvanı.');
        header('Location: ' . $backUrl);
        exit;
    }
    if ($body === '' || mb_strlen($body) < 1) {
        el_flash('error', 'Mesaj boş ola bilməz.');
        header('Location: ' . $backUrl);
        exit;
    }
    if (mb_strlen($body) > 2000) {
        $body = mb_substr($body, 0, 2000, 'UTF-8');
    }
    try {
        $st = $pdo->prepare('SELECT id, user_id, title FROM sky_ads WHERE id = ? AND status <> ? LIMIT 1');
        $st->execute([$adId, 'deleted']);
        $ad = $st->fetch();
        if (!$ad || ((int) $ad['user_id'] !== $otherId && (int) $ad['user_id'] !== $userId)) {
            el_flash('error', 'Elan tapılmadı.');
        } else {
            $ins = $pdo->prepare('INSERT INTO sky_messages (ad_id, sender_id, receiver_id, body, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
            $ins->execute([$adId, $userId, $otherId, $body, date('Y-m-d H:i:s')]);
            el_flash('success', 'Mesaj göndərildi.');
        }
    } catch (Throwable $e) {
        error_log('[elanlar/messages] ' . $e->getMessage());
        el_flash('error', 'Mesaj göndərilə bilmədi.');
    }
    header('Location: ' . $backUrl . '#thread');
    exit;
}

$adId = (int) ($_GET['ad'] ?? 0);
$otherId = (int) ($_GET['with'] ?? 0);

$thread = [];
$threadAd = null;
$otherUser = null;

if ($adId > 0 && $otherId > 0) {
    try {
        $st = $pdo->prepare("SELECT a.*, u.fullname AS seller_name,
                                    (SELECT COUNT(*) FROM sky_ad_images i WHERE i.ad_id = a.id) AS image_count
                             FROM sky_ads a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = ? LIMIT 1");
        $st->execute([$adId]);
        $threadAd = $st->fetch() ?: null;

        $st = $pdo->prepare('SELECT id, fullname, email, phone FROM users WHERE id = ? LIMIT 1');
        $st->execute([$otherId]);
        $otherUser = $st->fetch() ?: null;

        if ($threadAd && $otherUser) {
            // Mark received messages in this thread as read
            $pdo->prepare('UPDATE sky_messages SET is_read = 1 WHERE ad_id = ? AND receiver_id = ? AND sender_id = ?')
                ->execute([$adId, $userId, $otherId]);

            $st = $pdo->prepare('SELECT * FROM sky_messages
                                 WHERE ad_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
                                 ORDER BY created_at ASC, id ASC');
            $st->execute([$adId, $userId, $otherId, $otherId, $userId]);
            $thread = $st->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('[elanlar/thread] ' . $e->getMessage());
    }
}

$threads = [];
if (!$threadAd) {
    try {
        $sql = "SELECT m.ad_id, m.body, m.created_at, m.is_read,
                       CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END AS other_id,
                       CASE WHEN m.sender_id = ? THEN 1 ELSE 0 END AS is_out,
                       a.title AS ad_title, a.category AS ad_category, a.status AS ad_status,
                       u.fullname AS other_name,
                       (SELECT COUNT(*) FROM sky_messages x
                         WHERE x.ad_id = m.ad_id AND x.receiver_id = ? AND x.is_read = 0
                           AND x.sender_id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END) AS unread_count
                FROM sky_messages m
                JOIN sky_ads a ON a.id = m.ad_id
                LEFT JOIN users u ON u.id = (CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END)
                WHERE m.id IN (
                    SELECT MAX(m2.id) FROM sky_messages m2
                    WHERE m2.sender_id = ? OR m2.receiver_id = ?
                    GROUP BY m2.ad_id, CASE WHEN m2.sender_id = ? THEN m2.receiver_id ELSE m2.sender_id END
                )
                ORDER BY m.created_at DESC, m.id DESC";
        $st = $pdo->prepare($sql);
        $st->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
        $threads = $st->fetchAll();
    } catch (Throwable $e) {
        error_log('[elanlar/threads] ' . $e->getMessage());
        $threads = [];
    }
}

el_header('Mesajlar', 'messages');
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('hesabim.php')) ?>">Hesabım</a>
    <span class="sep">/</span>
    <span>Mesajlar</span>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1><?= $threadAd ? 'Söhbət' : 'Mesajlar' ?></h1>
      <p><?= $threadAd ? 'Elan üzrə yazışma' : 'Elanlarınızla bağlı bütün söhbətlər' ?></p>
    </div>
    <?php if ($threadAd): ?>
      <a class="el-btn el-btn-ghost" href="<?= e(el_url('mesajlar.php')) ?>">← Bütün mesajlar</a>
    <?php endif; ?>
  </div>

  <?php if ($threadAd && $otherUser): ?>
    <?php $tImg = el_ad_main_image($threadAd); ?>
    <div class="el-thread" id="thread">
      <div class="el-thread-head">
        <a class="el-adrow-thumb el-ph-<?= e((string) $threadAd['category']) ?>" href="<?= e(el_url('elan.php?id=' . (int) $threadAd['id'])) ?>">
          <?php if ($tImg): ?><img src="<?= e(el_upload_url($tImg)) ?>" alt="" loading="lazy"><?php else: ?><?= el_cat_icon((string) $threadAd['category']) ?><?php endif; ?>
        </a>
        <div style="min-width:0; flex:1;">
          <a class="el-adrow-title" href="<?= e(el_url('elan.php?id=' . (int) $threadAd['id'])) ?>" data-sky-no-translate><?= e((string) $threadAd['title']) ?></a>
          <div class="el-adrow-meta">
            <span>Söhbət: <strong data-sky-no-translate><?= e((string) $otherUser['fullname']) ?></strong></span>
            <span><?= el_format_price($threadAd) ?></span>
          </div>
        </div>
        <a class="el-btn el-btn-ghost el-btn-sm" href="<?= e(el_url('elan.php?id=' . (int) $threadAd['id'])) ?>">Elana bax</a>
      </div>
      <div class="el-thread-body" id="threadBody">
        <?php if ($thread): foreach ($thread as $m): $out = ((int) $m['sender_id'] === $userId); ?>
          <div class="el-bubble <?= $out ? 'out' : 'in' ?>">
            <span data-sky-no-translate><?= e((string) $m['body']) ?></span>
            <time><?= e(el_date((string) $m['created_at'])) ?></time>
          </div>
        <?php endforeach; else: ?>
          <p style="text-align:center; color:var(--el-muted); font-size:13.5px; margin:10px 0;">Hələ mesaj yoxdur. İlk mesajı yazın.</p>
        <?php endif; ?>
      </div>
      <form class="el-thread-reply" action="<?= e(el_url('mesajlar.php')) ?>" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="ad_id" value="<?= (int) $threadAd['id'] ?>">
        <input type="hidden" name="other_id" value="<?= $otherId ?>">
        <textarea class="el-textarea" name="body" required placeholder="Mesajınızı yazın..." aria-label="Mesaj"></textarea>
        <button type="submit" class="el-btn el-btn-primary">Göndər</button>
      </form>
    </div>
    <script>
      (function(){ var b = document.getElementById('threadBody'); if (b) b.scrollTop = b.scrollHeight; })();
    </script>
  <?php elseif ($threads): ?>
    <div class="el-adlist">
      <?php foreach ($threads as $t):
          $isOut = (int) $t['is_out'] === 1;
          $unread = (int) ($t['unread_count'] ?? 0);
      ?>
        <a class="el-adrow" style="grid-template-columns: 52px minmax(0,1fr);" href="<?= e(el_url('mesajlar.php?ad=' . (int) $t['ad_id'] . '&with=' . (int) $t['other_id'])) ?>">
          <span class="el-adrow-thumb el-ph-<?= e((string) $t['ad_category']) ?>" style="width:52px; height:52px; border-radius:50%;">
            <?= e(el_initials((string) ($t['other_name'] ?: 'User'))) ?>
          </span>
          <div style="min-width:0;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
              <strong style="font-size:14.5px;"<?= (string) $t['other_name'] !== '' ? ' data-sky-no-translate' : '' ?>><?= e((string) ($t['other_name'] ?: 'İstifadəçi')) ?></strong>
              <?php if ($unread > 0): ?><span class="el-badge" style="margin-left:0;"><?= $unread ?></span><?php endif; ?>
              <span style="font-size:12px; color:var(--el-muted);"><?= e(el_time_ago((string) $t['created_at'])) ?></span>
            </div>
            <div style="font-size:13px; color:var(--el-primary-dark); font-weight:600; margin-bottom:2px;" data-sky-no-translate><?= e((string) $t['ad_title']) ?></div>
            <p class="el-msg-preview"><?= $isOut ? e(el_t('Siz:')) . ' ' : '' ?><span data-sky-no-translate><?= e((string) $t['body']) ?></span></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="el-empty">
      <div class="el-empty-icon">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </div>
      <h3>Mesaj yoxdur</h3>
      <p>Elanlarınızla bağlı alıcı və satıcılardan gələn mesajlar burada göstəriləcək. Siz də istənilən elanın səhifəsindən satıcıya mesaj yaza bilərsiniz.</p>
      <a class="el-btn el-btn-primary" href="<?= e(el_url('elanlar.php')) ?>">Elanlara bax</a>
    </div>
  <?php endif; ?>
</div>

<?php el_footer(); ?>
