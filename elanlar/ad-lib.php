<?php
/**
 * SkyWeb Satış Elanları — shared validation for creating / editing ads.
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function el_validate_ad_input(array $post, array $user): array
{
    $cats = el_categories();
    $cities = el_cities();
    $errors = [];

    $title = trim((string) ($post['title'] ?? ''));
    $description = trim((string) ($post['description'] ?? ''));
    $category = trim((string) ($post['category'] ?? ''));
    $subcategory = trim((string) ($post['subcategory'] ?? ''));
    $priceType = trim((string) ($post['price_type'] ?? 'fixed'));
    $currency = strtoupper(trim((string) ($post['currency'] ?? 'AZN')));
    $condition = trim((string) ($post['condition_type'] ?? 'used'));
    $city = trim((string) ($post['city'] ?? ''));
    $address = trim((string) ($post['address'] ?? ''));
    $contactName = trim((string) ($post['contact_name'] ?? ''));
    $contactPhone = trim((string) ($post['contact_phone'] ?? ''));
    $contactEmail = trim((string) ($post['contact_email'] ?? ''));
    $priceRaw = trim((string) ($post['price'] ?? ''));
    $showPhone = !empty($post['show_phone']) ? 1 : 0;
    $delivery = !empty($post['delivery']) ? 1 : 0;
    $asStore = !empty($post['as_store']) ? 1 : 0;

    if (mb_strlen($title) < 5) {
        $errors[] = 'Başlıq ən azı 5 simvol olmalıdır.';
    } elseif (mb_strlen($title) > 120) {
        $errors[] = 'Başlıq 120 simvoldan çox ola bilməz.';
    }
    if (mb_strlen($description) < 15) {
        $errors[] = 'Təsvir ən azı 15 simvol olmalıdır.';
    } elseif (mb_strlen($description) > 5000) {
        $errors[] = 'Təsvir 5000 simvoldan çox ola bilməz.';
    }
    if (!isset($cats[$category])) {
        $errors[] = 'Kateqoriya seçin.';
    } elseif ($subcategory === '' || !isset($cats[$category]['subs'][$subcategory])) {
        $errors[] = 'Alt kateqoriya seçin.';
    }
    if (!in_array($priceType, ['fixed', 'negotiable', 'free', 'exchange'], true)) {
        $priceType = 'fixed';
    }
    if (!in_array($currency, ['AZN', 'USD', 'EUR', 'TRY', 'RUB'], true)) {
        $currency = 'AZN';
    }
    if (!in_array($condition, ['new', 'used'], true)) {
        $condition = 'used';
    }
    if (!in_array($city, $cities, true)) {
        $errors[] = 'Şəhər seçin.';
    }
    if (mb_strlen($address) > 200) {
        $address = mb_substr($address, 0, 200, 'UTF-8');
    }

    $price = null;
    if ($priceType === 'fixed' || $priceType === 'negotiable') {
        if ($priceRaw !== '') {
            $priceClean = str_replace([' ', ','], ['', '.'], $priceRaw);
            if (!is_numeric($priceClean) || (float) $priceClean < 0) {
                $errors[] = 'Qiymət düzgün rəqəm olmalıdır.';
            } else {
                $price = round((float) $priceClean, 2);
                if ($price > 9999999999) {
                    $errors[] = 'Qiymət çox böyükdür.';
                    $price = null;
                }
            }
        } elseif ($priceType === 'fixed') {
            $errors[] = 'Qiymət daxil edin və ya “Razılaşma yolu ilə” seçin.';
        }
    }

    if (mb_strlen($contactName) > 120) {
        $contactName = mb_substr($contactName, 0, 120, 'UTF-8');
    }
    if ($contactName === '') {
        $contactName = (string) ($user['fullname'] ?? 'İstifadəçi');
    }
    if ($contactPhone === '') {
        $contactPhone = (string) ($user['phone'] ?? '');
    }
    $phoneVariants = sky_phone_variants($contactPhone);
    if (!$phoneVariants) {
        $errors[] = 'Düzgün əlaqə telefonu daxil edin (məs. +994 50 123 45 67).';
    } else {
        $contactPhone = trim($contactPhone);
        if (strlen($contactPhone) > 40) {
            $contactPhone = mb_substr($contactPhone, 0, 40, 'UTF-8');
        }
    }
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'E-poçt ünvanı düzgün deyil.';
    }
    if (mb_strlen($contactEmail) > 160) {
        $contactEmail = mb_substr($contactEmail, 0, 160, 'UTF-8');
    }

    if (function_exists('sky_check_profanity')) {
        $check = sky_check_profanity($title . ' ' . $description);
        if (empty($check['clean'])) {
            $errors[] = 'Elan mətnində qadağan olunmuş ifadələr var.';
        }
    }

    $storeId = null;
    if ($asStore) {
        $store = el_user_store((int) $user['id']);
        if ($store) {
            $storeId = (int) $store['id'];
        }
    }

    $data = [
        'title' => $title,
        'description' => $description,
        'category' => $category,
        'subcategory' => $subcategory,
        'price' => $price,
        'currency' => $currency,
        'price_type' => $priceType,
        'condition_type' => $condition,
        'city' => $city,
        'address' => $address,
        'contact_name' => $contactName,
        'contact_phone' => $contactPhone,
        'contact_email' => $contactEmail,
        'show_phone' => $showPhone,
        'delivery' => $delivery,
        'store_id' => $storeId,
    ];

    return [$data, $errors];
}

/**
 * Normalise $_FILES['images'] (multiple) for helper el_handle_image_uploads().
 */
function el_images_file_array(): array
{
    if (empty($_FILES['images']) || !is_array($_FILES['images']['name'] ?? null)) {
        return ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
    }
    return $_FILES['images'];
}
