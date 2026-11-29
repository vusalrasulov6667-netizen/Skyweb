<?php
/**
 * SKYWEB.AZ — Shared file-based leaderboard store.
 * Used by riddles and adventure games so both stay byte-for-byte consistent.
 */
require_once __DIR__ . '/json-store.php';

if (!function_exists('sky_scores_default')) {
    function sky_scores_default(): array {
        return ['updated_at' => '', 'users' => []];
    }
}

if (!function_exists('sky_scores_load')) {
    function sky_scores_load(string $file): array {
        if (!is_file($file)) return sky_scores_default();
        $raw = @file_get_contents($file);
        if ($raw === false) return sky_scores_default();
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['users']) || !is_array($data['users'])) {
            return sky_scores_default();
        }
        if (!isset($data['updated_at'])) $data['updated_at'] = '';
        return $data;
    }
}

if (!function_exists('sky_scores_save')) {
    function sky_scores_save(string $file, array $data): bool {
        $data['updated_at'] = date('c');
        return sky_json_write($file, $data);
    }
}

if (!function_exists('sky_scores_clean_name')) {
    function sky_scores_clean_name($value): string {
        $name = trim(strip_tags((string) $value));
        $name = preg_replace('/\s+/u', ' ', $name) ?: '';
        if (function_exists('mb_substr')) return mb_substr($name, 0, 24, 'UTF-8');
        return substr($name, 0, 48);
    }
}

if (!function_exists('sky_scores_leaderboard')) {
    function sky_scores_leaderboard(array $data, int $viewerId = 0): array {
        $users = [];
        foreach (($data['users'] ?? []) as $id => $row) {
            if (!is_array($row)) continue;
            $users[] = [
                'user_id' => (int) $id,
                'name' => sky_scores_clean_name($row['name'] ?? ''),
                'score' => max(0, (int) ($row['score'] ?? 0)),
            ];
        }
        usort($users, static function (array $a, array $b): int {
            if ($a['score'] === $b['score']) return strcmp($a['name'], $b['name']);
            return $b['score'] <=> $a['score'];
        });

        $top = [];
        foreach (array_slice($users, 0, 10) as $i => $row) {
            $row['rank'] = $i + 1;
            $row['is_me'] = $viewerId > 0 && $row['user_id'] === $viewerId;
            $top[] = $row;
        }

        $me = null;
        if ($viewerId > 0) {
            foreach ($users as $i => $row) {
                if ($row['user_id'] === $viewerId) {
                    $me = $row;
                    $me['rank'] = $i + 1;
                    break;
                }
            }
        }
        return ['top' => $top, 'me' => $me];
    }
}
