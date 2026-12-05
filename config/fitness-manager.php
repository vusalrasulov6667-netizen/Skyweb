<?php
/**
 * Fitness Demo Management Logic
 */

function fit_load_data(string $file) {
    $path = __DIR__ . '/../data/' . $file . '.json';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    if (!file_exists($path)) return [];
    return json_decode((string)file_get_contents($path), true) ?: [];
}

function fit_save_data(string $file, array $data) {
    $path = __DIR__ . '/../data/' . $file . '.json';
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Üzv idarəetməsi
function fit_get_members() { return fit_load_data('fitness-members'); }
function fit_add_member(array $m) {
    $data = fit_get_members();
    $m['id'] = uniqid();
    $data[] = $m;
    fit_save_data('fitness-members', $data);
}

// Məhsul/Satış idarəetməsi
function fit_get_catalog() { return fit_load_data('fitness-catalog'); }
function fit_save_product(array $p) {
    $data = fit_get_catalog();
    if (empty($p['id'])) $p['id'] = uniqid();
    $data[$p['id']] = $p;
    fit_save_data('fitness-catalog', $data);
}
