<?php
if (!isset($mailbox) || !is_array($mailbox)) {
    http_response_code(403);
    exit;
}
/**
 * Mailbox panel markup shared by the full admin page and the lightweight
 * AJAX fragment endpoint (admin/index.php?tab=mailbox&ajax=mailbox).
 * Expects: $mailbox, $mailUnseen, optional $mailPanelAjax.
 */
$mailFolders = [
    'inbox'   => __('admin_mail_folder_inbox', 'Gələnlər'),
    'archive' => __('admin_mail_folder_archive', 'Arxiv'),
    'sent'    => __('admin_mail_folder_sent', 'Göndərilənlər'),
    'trash'   => __('admin_mail_folder_trash', 'Zibil'),
];
$mailBase = 'index.php?tab=mailbox';
$mfKey    = (string) $mailbox['folderKey'];
$inCompose = $mailbox['compose'] !== null;
$inMessage = $mailbox['message'] !== null;
?>
    <section class="tab-panel<?= !empty($mailPanelAjax) ? ' is-active' : '' ?>" data-panel="mailbox" data-mailbox-loaded="<?= (!empty($mailPanelAjax) || (isset($activeTab) && $activeTab === 'mailbox')) ? '1' : '0' ?>">
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title"><span data-i18n="admin_mail_title"><?= e(__('admin_mail_title', 'Skyweb Poçt qutusu')) ?></span></div>
            <div class="card-sub">
              <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
              · <span data-i18n="admin_mail_sub"><?= e(__('admin_mail_sub', 'Saytdan gələn və xarici məktublar bir yerdə: oxunmamış, arxiv, göndərilənlər.')) ?></span>
            </div>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&compose=new') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px"><path d="M12 5v14M5 12h14"/></svg>
            <span data-i18n="admin_mail_compose"><?= e(__('admin_mail_compose', 'Yeni məktub yaz')) ?></span>
          </a>
        </div>

        <div class="mail-tabs">
          <?php foreach ($mailFolders as $fk => $flabel): ?>
            <a class="mail-tab<?= ($mfKey === $fk && !$inCompose && !$inMessage) ? ' is-active' : '' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($fk)) ?>">
              <?= e($flabel) ?>
              <?php if ($fk === 'inbox' && $mailUnseen > 0): ?><span class="mail-unseen"><?= (int) $mailUnseen ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if (!empty($mailbox['error'])): ?>
          <div class="flash error" style="margin-bottom:1rem"><span><?= e((string) $mailbox['error']) ?></span></div>
        <?php endif; ?>

        <?php if ($inCompose): ?>
          <?php $cmp = $mailbox['compose']; ?>
          <form method="post" action="index.php" class="mail-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="mail_send">
            <input type="hidden" name="tab" value="mailbox">
            <div class="field">
              <label for="mail-to" data-i18n="admin_mail_to"><?= e(__('admin_mail_to', 'Kimə (e-poçt)')) ?></label>
              <input type="email" id="mail-to" name="to" required value="<?= e((string) $cmp['to']) ?>" placeholder="ad@gmail.com">
            </div>
            <div class="field">
              <label for="mail-subject" data-i18n="admin_mail_subject"><?= e(__('admin_mail_subject', 'Mövzu')) ?></label>
              <input type="text" id="mail-subject" name="subject" required maxlength="200" value="<?= e((string) $cmp['subject']) ?>">
            </div>
            <div class="field">
              <label for="mail-message" data-i18n="admin_mail_message"><?= e(__('admin_mail_message', 'Mətn')) ?></label>
              <textarea id="mail-message" name="message" rows="10" required><?= e((string) $cmp['body']) ?></textarea>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary" data-i18n="admin_mail_send_btn"><?= e(__('admin_mail_send_btn', 'Göndər')) ?></button>
              <a class="btn" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey)) ?>" data-i18n="admin_cancel"><?= e(__('admin_cancel', 'Ləğv et')) ?></a>
            </div>
          </form>

        <?php elseif ($inMessage): ?>
          <?php $msg = $mailbox['message']; ?>
          <div class="mail-view">
            <div class="mail-view-head">
              <h3><?= e(($msg['subject'] ?? '') !== '' ? (string) $msg['subject'] : __('admin_mail_no_subject', '(Mövzu yoxdur)')) ?></h3>
              <div class="mail-meta">
                <div><b><?= e(__('admin_mail_from', 'Kimdən')) ?>:</b> <?= e((string) ($msg['from'] ?? '')) ?></div>
                <div><b><?= e(__('admin_mail_to_label', 'Kimə')) ?>:</b> <?= e((string) ($msg['to'] ?? '')) ?></div>
                <div><b><?= e(__('admin_mail_date', 'Tarix')) ?>:</b> <?= e(sky_admin_mail_date((string) ($msg['date'] ?? ''))) ?></div>
                <div><b><?= e(__('admin_mail_folder', 'Qovluq')) ?>:</b> <?= e($mailFolders[$mfKey] ?? $mfKey) ?></div>
              </div>
            </div>
            <pre class="mail-body"><?= e((string) ($msg['text'] ?? '')) ?></pre>
            <div class="mail-actions">
              <a class="btn btn-primary btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&compose=reply&reply_uid=' . (int) $msg['uid']) ?>">
                <?= e(__('admin_mail_reply', 'Cavabla')) ?>
              </a>
              <?php if ($mfKey !== 'archive'): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_archive">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm"><?= e(__('admin_mail_archive_btn', 'Arxivə at')) ?></button>
                </form>
              <?php endif; ?>
              <?php if ($mfKey !== 'trash'): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_trash">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(__('admin_mail_trash_btn', 'Zibilə at')) ?></button>
                </form>
              <?php else: ?>
                <form method="post" style="display:inline" data-confirm-text="<?= e(__('admin_mail_confirm_delete', 'Mesaj həmişəlik silinsin?')) ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_delete">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(__('admin_mail_delete_btn', 'Həmişəlik sil')) ?></button>
                </form>
              <?php endif; ?>
              <?php if (!empty($msg['seen'])): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_unread">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm"><?= e(__('admin_mail_mark_unread_btn', 'Oxunmadı et')) ?></button>
                </form>
              <?php endif; ?>
              <a class="btn btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey)) ?>">← <?= e(__('admin_mail_back', 'Geri')) ?></a>
            </div>
          </div>

        <?php else: ?>
          <?php if (!$mailbox['items']): ?>
            <div class="empty">
              <b data-i18n="admin_mail_empty"><?= e(__('admin_mail_empty', 'Bu qovluqda məktub yoxdur.')) ?></b>
              <span data-i18n="admin_mail_empty_hint"><?= e(__('admin_mail_empty_hint', 'Saytdaki əlaqə formundan və ya info@skyweb.az ünvanına gələn yeni məktublar burada görünəcək.')) ?></span>
            </div>
          <?php else: ?>
            <div class="mail-list">
              <?php foreach ($mailbox['items'] as $m): ?>
                <?php
                $sender = ($m['from_name'] ?? '') !== '' ? (string) $m['from_name'] : (string) ($m['from_email'] ?? '');
                if ($sender === '') {
                    $sender = (string) ($m['from'] ?? '');
                }
                $subj = ($m['subject'] ?? '') !== '' ? (string) $m['subject'] : __('admin_mail_no_subject', '(Mövzu yoxdur)');
                ?>
                <a class="mail-item<?= !empty($m['seen']) ? '' : ' is-unseen' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&uid=' . (int) $m['uid']) ?>">
                  <span class="mail-dot" aria-hidden="true"></span>
                  <span class="mail-from" title="<?= e((string) ($m['from'] ?? '')) ?>"><?= e($sender) ?></span>
                  <span class="mail-subj"><?= e($subj) ?></span>
                  <span class="mail-date"><?= e(sky_admin_mail_date((string) ($m['date'] ?? ''))) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
            <?php
            $totalPages = (int) ceil($mailbox['total'] / max(1, (int) $mailbox['perPage']));
            if ($totalPages > 1):
            ?>
              <div class="mail-pager">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                  <a class="btn btn-sm<?= $p === (int) $mailbox['page'] ? ' btn-primary' : '' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&page=' . $p) ?>"><?= $p ?></a>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>
