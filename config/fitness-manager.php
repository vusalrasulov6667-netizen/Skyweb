<?php
/**
 * Fitness (SkyGym) demo — data layer.
 * Members, supplement catalog, recipes, orders and the coach chat.
 */

require_once __DIR__ . '/json-store.php';

function fit_data_path(string $file): string {
    return __DIR__ . '/../data/' . $file . '.json';
}

function fit_load_data(string $file): array {
    $path = fit_data_path($file);
    if (!file_exists($path)) return [];
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function fit_save_data(string $file, array $data): bool {
    return sky_json_write(fit_data_path($file), $data);
}

/* ——— Members ——— */
function fit_get_members(): array { return fit_load_data('fitness-members'); }

function fit_member_code(): string {
    return 'SG-' . strtoupper(bin2hex(random_bytes(2)));
}

function fit_add_member(array $m): array {
    $data = fit_get_members();
    if (empty($m['id'])) $m['id'] = uniqid('', true);
    if (empty($m['code'])) $m['code'] = fit_member_code();
    $m['created_at'] = $m['created_at'] ?? date('c');
    $data[] = $m;
    fit_save_data('fitness-members', $data);
    return $m;
}

/** Delete expired members? No — keep history, the demo shows everything. */
function fit_member_by_code(string $code): ?array {
    if ($code === '') return null;
    foreach (fit_get_members() as $m) {
        if (($m['code'] ?? '') === $code) return $m;
    }
    return null;
}

/* ——— Products ——— */
function fit_get_catalog(): array { return fit_load_data('fitness-catalog'); }

function fit_save_product(array $p): void {
    $data = fit_get_catalog();
    if (empty($p['id'])) $p['id'] = uniqid('', true);
    $data[$p['id']] = $p;
    fit_save_data('fitness-catalog', $data);
}

/* ——— Recipes (coach publishes, everyone reads) ——— */
function fit_get_recipes(): array { return fit_load_data('fitness-recipes'); }

function fit_add_recipe(array $r): void {
    $data = fit_get_recipes();
    $r['id'] = $r['id'] ?? uniqid('', true);
    $r['created_at'] = date('c');
    $data[] = $r;
    fit_save_data('fitness-recipes', $data);
}

/* ——— Supplement orders ——— */
function fit_get_orders(): array {
    $data = fit_load_data('fitness-orders');
    usort($data, static fn($a, $b) => strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? '')));
    return $data;
}

function fit_add_order(array $o): void {
    $data = fit_load_data('fitness-orders');
    $o['id'] = $o['id'] ?? uniqid('', true);
    $o['status'] = $o['status'] ?? 'new';
    $o['at'] = date('c');
    $data[] = $o;
    // keep the file from growing forever
    if (count($data) > 300) $data = array_slice($data, -300);
    fit_save_data('fitness-orders', $data);
}

/* ——— Coach chat: one thread per browser token ——— */
function fit_get_messages(): array {
    $data = fit_load_data('fitness-messages');
    usort($data, static fn($a, $b) => strcmp((string) ($a['at'] ?? ''), (string) ($b['at'] ?? '')));
    return $data;
}

function fit_thread_messages(string $thread): array {
    if ($thread === '') return [];
    return array_values(array_filter(fit_get_messages(), static fn($m) => ($m['thread'] ?? '') === $thread));
}

function fit_add_message(array $m): void {
    $data = fit_load_data('fitness-messages');
    $m['id'] = $m['id'] ?? uniqid('', true);
    $m['at'] = date('c');
    $data[] = $m;
    if (count($data) > 800) $data = array_slice($data, -800);
    fit_save_data('fitness-messages', $data);
}

/** Threads grouped for the coach view: newest first. */
function fit_chat_threads(): array {
    $threads = [];
    foreach (fit_get_messages() as $m) {
        $key = (string) ($m['thread'] ?? '');
        if ($key === '') continue;
        if (!isset($threads[$key])) {
            $threads[$key] = ['thread' => $key, 'name' => '', 'phone' => '', 'messages' => [], 'last_at' => ''];
        }
        if (($m['role'] ?? 'client') === 'client') {
            if (!empty($m['name'])) $threads[$key]['name'] = (string) $m['name'];
            if (!empty($m['phone'])) $threads[$key]['phone'] = (string) $m['phone'];
        }
        $threads[$key]['messages'][] = $m;
        $threads[$key]['last_at'] = (string) ($m['at'] ?? '');
    }
    uasort($threads, static fn($a, $b) => strcmp((string) $b['last_at'], (string) $a['last_at']));
    return array_values($threads);
}
