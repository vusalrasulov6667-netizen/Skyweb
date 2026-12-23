<?php
/**
 * SKYWEB.AZ — «Şikayət & Təklif» (Complaints & Suggestions)
 * ---------------------------------------------------------------
 * Private two-way conversations between a registered user and admins.
 *
 * Reuses SkyWeb config/database.php, sessions, CSRF and admin auth.
 * Tables are created safely with CREATE TABLE IF NOT EXISTS (no data is
 * ever dropped or altered by sky_feedback_ensure_schema()).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

if (!defined('SKY_FEEDBACK_MAX_LEN')) {
    define('SKY_FEEDBACK_MAX_LEN', 200);
}

if (!defined('SKY_FEEDBACK_TYPES')) {
    define('SKY_FEEDBACK_TYPES', ['complaint', 'suggestion']);
}

if (!defined('SKY_FEEDBACK_STATUSES')) {
    define('SKY_FEEDBACK_STATUSES', ['open', 'answered', 'closed']);
}

/**
 * Creates the feedback tables when they do not exist yet.
 * Safe for both MySQL/MariaDB and SQLite (daemon fallback).
 */
function sky_feedback_ensure_schema(?PDO $pdo = null): PDO
{
    static $ready = false;
    if ($pdo === null) {
        $pdo = db();
    }
    if ($ready) {
        return $pdo;
    }

    $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    $marker = null;
    $cacheRoot = dirname(__DIR__) . '/cache';
    $schemaKey = hash('sha256', $driver . '|' . (defined('DB_HOST') ? DB_HOST : '') . '|' . (defined('DB_PORT') ? DB_PORT : '') . '|' . (defined('DB_NAME') ? DB_NAME : ''));
    $marker = $cacheRoot . '/fb_schema_' . substr($schemaKey, 0, 12) . '.ok';
    if (is_file($marker)) {
        $mtime = @filemtime($marker);
        if ($mtime !== false && (time() - $mtime) < 21600) {
            $ready = true;
            return $pdo;
        }
    } elseif (!is_dir($cacheRoot)) {
        @mkdir($cacheRoot, 0775, true);
    }
    if ($driver === 'sqlite') {
        $sql = [
            "CREATE TABLE IF NOT EXISTS sky_feedback_threads (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                type VARCHAR(16) NOT NULL DEFAULT 'suggestion',
                status VARCHAR(16) NOT NULL DEFAULT 'open',
                user_unread INTEGER NOT NULL DEFAULT 0,
                admin_unread INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_message_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS idx_fb_threads_user ON sky_feedback_threads (user_id, last_message_at)",
            "CREATE INDEX IF NOT EXISTS idx_fb_threads_status ON sky_feedback_threads (status)",
            "CREATE INDEX IF NOT EXISTS idx_fb_threads_admin_unread ON sky_feedback_threads (admin_unread)",
            "CREATE TABLE IF NOT EXISTS sky_feedback_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                thread_id INTEGER NOT NULL,
                sender_id INTEGER NOT NULL DEFAULT 0,
                sender_role VARCHAR(8) NOT NULL DEFAULT 'user',
                body VARCHAR(255) NOT NULL,
                is_read INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS idx_fb_msgs_thread ON sky_feedback_messages (thread_id, id)",
            "CREATE INDEX IF NOT EXISTS idx_fb_msgs_read ON sky_feedback_messages (thread_id, is_read)",
        ];
        foreach ($sql as $q) {
            $pdo->exec($q);
        }
    } else {
        $sql = [
            "CREATE TABLE IF NOT EXISTS `sky_feedback_threads` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `type` VARCHAR(16) NOT NULL DEFAULT 'suggestion',
                `status` VARCHAR(16) NOT NULL DEFAULT 'open',
                `user_unread` INT UNSIGNED NOT NULL DEFAULT 0,
                `admin_unread` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_fb_threads_user` (`user_id`, `last_message_at`),
                KEY `idx_fb_threads_status` (`status`),
                KEY `idx_fb_threads_admin_unread` (`admin_unread`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `sky_feedback_messages` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `thread_id` INT UNSIGNED NOT NULL,
                `sender_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `sender_role` VARCHAR(8) NOT NULL DEFAULT 'user',
                `body` VARCHAR(255) NOT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_fb_msgs_thread` (`thread_id`, `id`),
                KEY `idx_fb_msgs_read` (`thread_id`, `is_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($sql as $q) {
            $pdo->exec($q);
        }
    }

    $ready = true;
    @file_put_contents($marker, date('c'));
    return $pdo;
}

/* ───────────────────────── Helpers ───────────────────────── */

function sky_feedback_clean_text(string $raw): string
{
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw);
    if ($clean === null) {
        $clean = $raw;
    }
    return trim($clean);
}

/** @return array{ok:bool,text:string,error:?string} */
function sky_feedback_validate_message(string $raw): array
{
    $text = sky_feedback_clean_text($raw);
    if ($text === '') {
        return ['ok' => false, 'text' => '', 'error' => 'fb_err_empty'];
    }
    if (mb_strlen($text, 'UTF-8') > SKY_FEEDBACK_MAX_LEN) {
        return ['ok' => false, 'text' => '', 'error' => 'fb_err_long'];
    }
    return ['ok' => true, 'text' => $text, 'error' => null];
}

function sky_feedback_type_key(string $type): string
{
    return $type === 'complaint' ? 'fb_type_complaint' : 'fb_type_suggestion';
}

function sky_feedback_status_key(string $status): string
{
    if ($status === 'answered') {
        return 'fb_status_answered';
    }
    if ($status === 'closed') {
        return 'fb_status_closed';
    }
    return 'fb_status_open';
}

function sky_feedback_format_time(string $value): string
{
    $ts = strtotime($value);
    return $ts ? date('d.m.Y H:i', $ts) : $value;
}

function sky_feedback_home_url(?int $threadId = null): string
{
    $base = rtrim(SITE_URL, '/') . '/index.php';
    if ($threadId !== null && $threadId > 0) {
        return $base . '?fb_thread=' . $threadId . '#fb-thread';
    }
    return $base . '#feedback';
}

function sky_feedback_flash_set(string $type, string $key): void
{
    $_SESSION['sky_fb_flash'] = ['type' => $type, 'key' => $key];
}

/** @return array{type:string,key:string}|null */
function sky_feedback_flash_take(): ?array
{
    $flash = $_SESSION['sky_fb_flash'] ?? null;
    unset($_SESSION['sky_fb_flash']);
    if (is_array($flash) && !empty($flash['key'])) {
        return [
            'type' => (string) ($flash['type'] ?? 'success'),
            'key'  => (string) $flash['key'],
        ];
    }
    return null;
}

function sky_feedback_redirect(?int $threadId = null): void
{
    header('Location: ' . sky_feedback_home_url($threadId), true, 303);
    exit;
}

/* ───────────────────────── User operations ───────────────────────── */

function sky_feedback_user_exists(int $userId): bool
{
    if ($userId <= 0) {
        return false;
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
    $st->execute([$userId]);
    return (bool) $st->fetchColumn();
}

/** @return array{ok:bool,thread_id?:int,error?:string} */
function sky_feedback_create_thread(int $userId, string $type, string $rawBody): array
{
    if (!in_array($type, SKY_FEEDBACK_TYPES, true)) {
        return ['ok' => false, 'error' => 'fb_err_type'];
    }
    $check = sky_feedback_validate_message($rawBody);
    if (!$check['ok']) {
        return ['ok' => false, 'error' => (string) $check['error']];
    }

    $pdo = sky_feedback_ensure_schema();
    if (!sky_feedback_user_exists($userId)) {
        return ['ok' => false, 'error' => 'fb_err_login'];
    }

    $now = date('Y-m-d H:i:s');
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            "INSERT INTO sky_feedback_threads
                (user_id, type, status, user_unread, admin_unread, created_at, updated_at, last_message_at)
             VALUES (?, ?, 'open', 0, 1, ?, ?, ?)"
        );
        $st->execute([$userId, $type, $now, $now, $now]);
        $threadId = (int) $pdo->lastInsertId();

        $msg = $pdo->prepare(
            "INSERT INTO sky_feedback_messages
                (thread_id, sender_id, sender_role, body, is_read, created_at)
             VALUES (?, ?, 'user', ?, 0, ?)"
        );
        $msg->execute([$threadId, $userId, $check['text'], $now]);
        $pdo->commit();
        return ['ok' => true, 'thread_id' => $threadId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[feedback/create] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'fb_err_db'];
    }
}

/** @return array{ok:bool,error?:string} */
function sky_feedback_user_reply(int $userId, int $threadId, string $rawBody): array
{
    $check = sky_feedback_validate_message($rawBody);
    if (!$check['ok']) {
        return ['ok' => false, 'error' => (string) $check['error']];
    }

    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT id, status FROM sky_feedback_threads WHERE id = ? AND user_id = ? LIMIT 1');
    $st->execute([$threadId, $userId]);
    $thread = $st->fetch();
    if (!$thread) {
        return ['ok' => false, 'error' => 'fb_err_thread'];
    }
    if ((string) $thread['status'] === 'closed') {
        return ['ok' => false, 'error' => 'fb_err_closed'];
    }

    $now = date('Y-m-d H:i:s');
    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare(
            "INSERT INTO sky_feedback_messages
                (thread_id, sender_id, sender_role, body, is_read, created_at)
             VALUES (?, ?, 'user', ?, 0, ?)"
        );
        $ins->execute([$threadId, $userId, $check['text'], $now]);

        $upd = $pdo->prepare(
            "UPDATE sky_feedback_threads
             SET admin_unread = admin_unread + 1,
                 status = 'open',
                 updated_at = ?,
                 last_message_at = ?
             WHERE id = ? AND user_id = ?"
        );
        $upd->execute([$now, $now, $threadId, $userId]);
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[feedback/reply] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'fb_err_db'];
    }
}

function sky_feedback_user_threads(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare(
        "SELECT t.*,
                (SELECT m.body FROM sky_feedback_messages m
                  WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT m.sender_role FROM sky_feedback_messages m
                  WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_role
           FROM sky_feedback_threads t
          WHERE t.user_id = ?
          ORDER BY t.last_message_at DESC, t.id DESC"
    );
    $st->execute([$userId]);
    $rows = $st->fetchAll();
    return is_array($rows) ? $rows : [];
}

function sky_feedback_user_thread(int $userId, int $threadId, bool $markRead = true): ?array
{
    if ($userId <= 0 || $threadId <= 0) {
        return null;
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT * FROM sky_feedback_threads WHERE id = ? AND user_id = ? LIMIT 1');
    $st->execute([$threadId, $userId]);
    $thread = $st->fetch();
    if (!$thread) {
        return null;
    }

    if ($markRead) {
        $pdo->prepare("UPDATE sky_feedback_messages SET is_read = 1
                        WHERE thread_id = ? AND sender_role = 'admin' AND is_read = 0")
            ->execute([$threadId]);
        $pdo->prepare('UPDATE sky_feedback_threads SET user_unread = 0 WHERE id = ? AND user_id = ?')
            ->execute([$threadId, $userId]);
        $thread['user_unread'] = 0;
    }

    $msgs = $pdo->prepare(
        'SELECT * FROM sky_feedback_messages WHERE thread_id = ? ORDER BY created_at ASC, id ASC'
    );
    $msgs->execute([$threadId]);
    $thread['messages'] = $msgs->fetchAll() ?: [];
    return $thread;
}

function sky_feedback_user_unread_total(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }
    try {
        $pdo = sky_feedback_ensure_schema();
        $st = $pdo->prepare('SELECT COALESCE(SUM(user_unread), 0) FROM sky_feedback_threads WHERE user_id = ?');
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    } catch (Throwable $e) {
        error_log('[feedback/user_unread] ' . $e->getMessage());
        return 0;
    }
}

/* ───────────────────────── Admin operations ───────────────────────── */

function sky_feedback_admin_unread_total(): int
{
    try {
        $pdo = sky_feedback_ensure_schema();
        return (int) $pdo->query('SELECT COALESCE(SUM(admin_unread), 0) FROM sky_feedback_threads')->fetchColumn();
    } catch (Throwable $e) {
        error_log('[feedback/admin_unread] ' . $e->getMessage());
        return 0;
    }
}

function sky_feedback_admin_list(string $filter = 'all', string $q = ''): array
{
    $pdo = sky_feedback_ensure_schema();
    $where = [];
    $params = [];

    if ($filter === 'unread') {
        $where[] = 't.admin_unread > 0';
    } elseif (in_array($filter, SKY_FEEDBACK_STATUSES, true)) {
        $where[] = 't.status = ?';
        $params[] = $filter;
    } else {
        $filter = 'all';
    }

    $q = trim($q);
    if ($q !== '') {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $where[] = "(u.fullname LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'
                      OR EXISTS (SELECT 1 FROM sky_feedback_messages sm
                                  WHERE sm.thread_id = t.id AND sm.body LIKE ? ESCAPE '!'))";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = "SELECT t.*, u.fullname AS user_name, u.email AS user_email,
                   (SELECT m.body FROM sky_feedback_messages m
                     WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                   (SELECT m.sender_role FROM sky_feedback_messages m
                     WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_role
              FROM sky_feedback_threads t
              LEFT JOIN users u ON u.id = t.user_id";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY CASE WHEN t.admin_unread > 0 THEN 0 ELSE 1 END, t.last_message_at DESC, t.id DESC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();
    return is_array($rows) ? $rows : [];
}

function sky_feedback_admin_thread(int $threadId, bool $markRead = true): ?array
{
    if ($threadId <= 0) {
        return null;
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare(
        'SELECT t.*, u.fullname AS user_name, u.email AS user_email
           FROM sky_feedback_threads t
           LEFT JOIN users u ON u.id = t.user_id
          WHERE t.id = ? LIMIT 1'
    );
    $st->execute([$threadId]);
    $thread = $st->fetch();
    if (!$thread) {
        return null;
    }

    if ($markRead) {
        $pdo->prepare("UPDATE sky_feedback_messages SET is_read = 1
                        WHERE thread_id = ? AND sender_role = 'user' AND is_read = 0")
            ->execute([$threadId]);
        $pdo->prepare('UPDATE sky_feedback_threads SET admin_unread = 0 WHERE id = ?')
            ->execute([$threadId]);
        $thread['admin_unread'] = 0;
    }

    $msgs = $pdo->prepare(
        'SELECT * FROM sky_feedback_messages WHERE thread_id = ? ORDER BY created_at ASC, id ASC'
    );
    $msgs->execute([$threadId]);
    $thread['messages'] = $msgs->fetchAll() ?: [];
    return $thread;
}

/** @return array{ok:bool,error?:string} */
function sky_feedback_admin_reply(int $threadId, int $adminUserId, string $rawBody): array
{
    $check = sky_feedback_validate_message($rawBody);
    if (!$check['ok']) {
        return ['ok' => false, 'error' => (string) $check['error']];
    }

    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT id, status FROM sky_feedback_threads WHERE id = ? LIMIT 1');
    $st->execute([$threadId]);
    $thread = $st->fetch();
    if (!$thread) {
        return ['ok' => false, 'error' => 'fb_err_thread'];
    }
    if ((string) $thread['status'] === 'closed') {
        return ['ok' => false, 'error' => 'fb_err_closed'];
    }

    $now = date('Y-m-d H:i:s');
    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare(
            "INSERT INTO sky_feedback_messages
                (thread_id, sender_id, sender_role, body, is_read, created_at)
             VALUES (?, ?, 'admin', ?, 0, ?)"
        );
        $ins->execute([$threadId, max(0, $adminUserId), $check['text'], $now]);

        $upd = $pdo->prepare(
            "UPDATE sky_feedback_threads
             SET user_unread = user_unread + 1,
                 status = 'answered',
                 updated_at = ?,
                 last_message_at = ?
             WHERE id = ?"
        );
        $upd->execute([$now, $now, $threadId]);
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[feedback/admin_reply] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'fb_err_db'];
    }
}

/** @return array{ok:bool,error?:string} */
function sky_feedback_admin_set_status(int $threadId, string $status): array
{
    if (!in_array($status, SKY_FEEDBACK_STATUSES, true)) {
        return ['ok' => false, 'error' => 'fb_err_db'];
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT id FROM sky_feedback_threads WHERE id = ? LIMIT 1');
    $st->execute([$threadId]);
    if (!$st->fetchColumn()) {
        return ['ok' => false, 'error' => 'fb_err_thread'];
    }
    $upd = $pdo->prepare('UPDATE sky_feedback_threads SET status = ?, updated_at = ? WHERE id = ?');
    $upd->execute([$status, date('Y-m-d H:i:s'), $threadId]);
    return ['ok' => true];
}

/** @return array{ok:bool,error?:string} */
function sky_feedback_admin_mark_unread(int $threadId): array
{
    if ($threadId <= 0) {
        return ['ok' => false, 'error' => 'fb_err_thread'];
    }
    $pdo = sky_feedback_ensure_schema();
    $st = $pdo->prepare('SELECT id FROM sky_feedback_threads WHERE id = ? LIMIT 1');
    $st->execute([$threadId]);
    if (!$st->fetchColumn()) {
        return ['ok' => false, 'error' => 'fb_err_thread'];
    }
    $pdo->prepare('UPDATE sky_feedback_threads SET admin_unread = 1 WHERE id = ?')->execute([$threadId]);
    $pdo->prepare("UPDATE sky_feedback_messages SET is_read = 0
                    WHERE thread_id = ? AND sender_role = 'user'")->execute([$threadId]);
    return ['ok' => true];
}

/** @return array{ok:bool,error?:string} */
function sky_feedback_admin_delete(int $threadId): array
{
    $pdo = sky_feedback_ensure_schema();
    try {
        $pdo->beginTransaction();
        $check = $pdo->prepare('SELECT id FROM sky_feedback_threads WHERE id = ? LIMIT 1');
        $check->execute([$threadId]);
        if (!$check->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'fb_err_thread'];
        }
        $pdo->prepare('DELETE FROM sky_feedback_messages WHERE thread_id = ?')->execute([$threadId]);
        $pdo->prepare('DELETE FROM sky_feedback_threads WHERE id = ?')->execute([$threadId]);
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[feedback/admin_delete] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'fb_err_db'];
    }
}
