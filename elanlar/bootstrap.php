<?php
/**
 * SkyWeb Satış Elanları — shared bootstrap
 * Reuses the main SkyWeb config, database, session and authentication.
 */
declare(strict_types=1);

if (!defined('SKY_ELANLAR')) {
    define('SKY_ELANLAR', true);
}

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/phone.php';
require_once __DIR__ . '/i18n.php';

/* -------------------------------------------------------------------------
 * Database schema (created automatically on first request)
 * ---------------------------------------------------------------------- */
function el_ensure_schema(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    $isSqlite = ($driver === 'sqlite');

    if ($isSqlite) {
        $sql = [
            "CREATE TABLE IF NOT EXISTS sky_stores (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(170) NOT NULL UNIQUE,
                category VARCHAR(64) NOT NULL DEFAULT 'diger',
                city VARCHAR(80) NOT NULL DEFAULT 'Bakı',
                address VARCHAR(200) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                email VARCHAR(160) NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS sky_ads (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                store_id INTEGER NULL,
                category VARCHAR(64) NOT NULL,
                subcategory VARCHAR(96) NOT NULL DEFAULT '',
                title VARCHAR(180) NOT NULL,
                description TEXT NOT NULL,
                price REAL NULL,
                currency VARCHAR(8) NOT NULL DEFAULT 'AZN',
                price_type VARCHAR(16) NOT NULL DEFAULT 'fixed',
                condition_type VARCHAR(16) NOT NULL DEFAULT 'used',
                city VARCHAR(80) NOT NULL DEFAULT 'Bakı',
                address VARCHAR(200) NOT NULL DEFAULT '',
                contact_name VARCHAR(120) NOT NULL DEFAULT '',
                contact_phone VARCHAR(40) NOT NULL DEFAULT '',
                contact_email VARCHAR(160) NOT NULL DEFAULT '',
                show_phone INTEGER NOT NULL DEFAULT 1,
                delivery INTEGER NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                is_featured INTEGER NOT NULL DEFAULT 0,
                views INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                sold_at TEXT NULL,
                expires_at TEXT NULL
            )",
            "CREATE INDEX IF NOT EXISTS idx_sky_ads_cat ON sky_ads (category, subcategory)",
            "CREATE INDEX IF NOT EXISTS idx_sky_ads_status ON sky_ads (status, created_at)",
            "CREATE INDEX IF NOT EXISTS idx_sky_ads_user ON sky_ads (user_id)",
            "CREATE INDEX IF NOT EXISTS idx_sky_ads_city ON sky_ads (city)",
            "CREATE INDEX IF NOT EXISTS idx_sky_ads_store ON sky_ads (store_id)",
            "CREATE TABLE IF NOT EXISTS sky_ad_images (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ad_id INTEGER NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS idx_sky_ad_images_ad ON sky_ad_images (ad_id, sort_order)",
            "CREATE TABLE IF NOT EXISTS sky_favorites (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                ad_id INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (user_id, ad_id)
            )",
            "CREATE TABLE IF NOT EXISTS sky_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ad_id INTEGER NOT NULL,
                sender_id INTEGER NOT NULL,
                receiver_id INTEGER NOT NULL,
                body TEXT NOT NULL,
                is_read INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS idx_sky_messages_recv ON sky_messages (receiver_id, is_read)",
            "CREATE INDEX IF NOT EXISTS idx_sky_messages_ad ON sky_messages (ad_id, sender_id, receiver_id)",
        ];
        foreach ($sql as $q) {
            $pdo->exec($q);
        }
    } else {
        $sql = [
            "CREATE TABLE IF NOT EXISTS sky_stores (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(170) NOT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'diger',
                city VARCHAR(80) NOT NULL DEFAULT 'Bakı',
                address VARCHAR(200) NOT NULL DEFAULT '',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                email VARCHAR(160) NOT NULL DEFAULT '',
                description TEXT NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sky_stores_slug (slug),
                UNIQUE KEY uq_sky_stores_user (user_id),
                KEY idx_sky_stores_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS sky_ads (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                store_id INT UNSIGNED NULL DEFAULT NULL,
                category VARCHAR(64) NOT NULL,
                subcategory VARCHAR(96) NOT NULL DEFAULT '',
                title VARCHAR(180) NOT NULL,
                description TEXT NOT NULL,
                price DECIMAL(12,2) NULL DEFAULT NULL,
                currency VARCHAR(8) NOT NULL DEFAULT 'AZN',
                price_type VARCHAR(16) NOT NULL DEFAULT 'fixed',
                condition_type VARCHAR(16) NOT NULL DEFAULT 'used',
                city VARCHAR(80) NOT NULL DEFAULT 'Bakı',
                address VARCHAR(200) NOT NULL DEFAULT '',
                contact_name VARCHAR(120) NOT NULL DEFAULT '',
                contact_phone VARCHAR(40) NOT NULL DEFAULT '',
                contact_email VARCHAR(160) NOT NULL DEFAULT '',
                show_phone TINYINT(1) NOT NULL DEFAULT 1,
                delivery TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                views INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                sold_at DATETIME NULL DEFAULT NULL,
                expires_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_sky_ads_cat (category, subcategory),
                KEY idx_sky_ads_status (status, created_at),
                KEY idx_sky_ads_user (user_id),
                KEY idx_sky_ads_city (city),
                KEY idx_sky_ads_store (store_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS sky_ad_images (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ad_id INT UNSIGNED NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sky_ad_images_ad (ad_id, sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS sky_favorites (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                ad_id INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sky_fav (user_id, ad_id),
                KEY idx_sky_fav_ad (ad_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS sky_messages (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ad_id INT UNSIGNED NOT NULL,
                sender_id INT UNSIGNED NOT NULL,
                receiver_id INT UNSIGNED NOT NULL,
                body TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sky_messages_recv (receiver_id, is_read),
                KEY idx_sky_messages_ad (ad_id, sender_id, receiver_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($sql as $q) {
            $pdo->exec($q);
        }
    }
    // Lightweight column upgrades for tables created by earlier versions.
    try {
        $pdo->query('SELECT email FROM sky_stores LIMIT 1');
    } catch (Throwable $e) {
        try {
            $pdo->exec("ALTER TABLE sky_stores ADD COLUMN email VARCHAR(160) NOT NULL DEFAULT ''");
        } catch (Throwable $e2) {
            error_log('[elanlar] sky_stores.email migration failed: ' . $e2->getMessage());
        }
    }

    $done = true;
}

function el_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = db();
        el_ensure_schema($pdo);
    }
    return $pdo;
}

/* -------------------------------------------------------------------------
 * URLs & small helpers
 * ---------------------------------------------------------------------- */
function el_url(string $path = ''): string
{
    return rtrim(SITE_URL, '/') . '/elanlar/' . ltrim($path, '/');
}

function el_asset(string $path): string
{
    $rel = 'elanlar/' . ltrim($path, '/');
    return rtrim(SITE_URL, '/') . '/' . $rel . '?v=' . sky_asset_ver($rel);
}

function el_upload_url(string $relPath): string
{
    return rtrim(SITE_URL, '/') . '/' . ltrim($relPath, '/');
}

function el_redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : el_url($path)));
    exit;
}

function el_current_url(): string
{
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return el_url($script) . ($qs !== '' ? '?' . $qs : '');
}

function el_login_url(?string $return = null): string
{
    $url = rtrim(SITE_URL, '/') . '/auth/login.php';
    $return = $return ?? el_current_url();
    return $url . '?return=' . rawurlencode($return);
}

function el_register_url(?string $return = null): string
{
    $url = rtrim(SITE_URL, '/') . '/auth/register.php';
    $return = $return ?? el_current_url();
    return $url . '?return=' . rawurlencode($return);
}

function el_user(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    $u = currentUser();
    return is_array($u) ? $u : null;
}

function el_is_admin(?array $user = null): bool
{
    $user = $user ?? el_user();
    return $user !== null && (($user['role'] ?? '') === 'admin');
}

function el_require_login(): array
{
    $u = el_user();
    if (!$u) {
        el_redirect(el_login_url(el_current_url()));
    }
    return $u;
}

function el_flash(string $type, string $message): void
{
    $_SESSION['el_flash'] = ['type' => $type, 'message' => $message];
}

function el_flash_get(): ?array
{
    if (!empty($_SESSION['el_flash']) && is_array($_SESSION['el_flash'])) {
        $f = $_SESSION['el_flash'];
        unset($_SESSION['el_flash']);
        return $f;
    }
    return null;
}

/* -------------------------------------------------------------------------
 * Categories, cities, icons
 * ---------------------------------------------------------------------- */
function el_categories(): array
{
    static $cats = null;
    if ($cats !== null) {
        return $cats;
    }
    $cats = [
        'dasinmaz-emlak' => [
            'name' => 'Daşınmaz əmlak',
            'desc' => 'Mənzil, ev, torpaq və kommersiya obyektləri',
            'subs' => [
                'menziller' => 'Mənzillər',
                'heyet-evleri' => 'Həyət evləri və villalar',
                'torpaq' => 'Torpaq sahələri',
                'ofisler' => 'Ofislər',
                'magaza-obyektleri' => 'Mağaza və obyektlər',
                'qarajlar' => 'Qarajlar',
                'tikililer' => 'Tikililər',
                'xarici-emlak' => 'Xarici əmlak',
            ],
        ],
        'xidmetler-biznes' => [
            'name' => 'Xidmətlər və biznes',
            'desc' => 'Təmir, nəqliyyat, hüquq, təhsil və digər xidmətlər',
            'subs' => [
                'temir-tikinti' => 'Təmir və tikinti',
                'neqliyyat-dasima' => 'Nəqliyyat və daşıma',
                'huquq-maliyye' => 'Hüquq və maliyyə',
                'reklam-dizayn' => 'Reklam və dizayn',
                'tedbir-toy' => 'Tədbir və toy xidmətləri',
                'tehsil-kurslar' => 'Təhsil və kurslar',
                'tibb-estetik' => 'Tibb və estetik',
                'diger-xidmetler' => 'Digər xidmətlər',
            ],
        ],
        'sexsi-esyalar' => [
            'name' => 'Şəxsi əşyalar',
            'desc' => 'Geyim, ayaqqabı, aksesuar və digər şəxsi əşyalar',
            'subs' => [
                'geyim' => 'Geyim',
                'ayaqqabi' => 'Ayaqqabı',
                'aksesuarlar' => 'Aksesuarlar və çantalar',
                'saatlar' => 'Saatlar',
                'kosmetika' => 'Kosmetika və ətir',
                'idman-esyasi' => 'İdman əşyaları',
                'diger' => 'Digər',
            ],
        ],
        'telefonlar' => [
            'name' => 'Telefonlar',
            'desc' => 'Smartfonlar, planşetlər, smart saatlar və aksesuarlar',
            'subs' => [
                'smartfonlar' => 'Smartfonlar',
                'plansetler' => 'Planşetlər',
                'aksesuarlar' => 'Aksesuarlar və qapaqlar',
                'smart-saatlar' => 'Smart saatlar',
                'ehtiyat-hisseler' => 'Ehtiyat hissələri',
                'nomreler' => 'Nömrələr və SIM',
            ],
        ],
        'meiset-texnikasi' => [
            'name' => 'Məişət texnikası',
            'desc' => 'Soyuducu, paltaryuyan, televizor və mətbəx texnikası',
            'subs' => [
                'soyuducular' => 'Soyuducular',
                'paltaryuyanlar' => 'Paltaryuyan maşınlar',
                'televizorlar' => 'Televizorlar',
                'kondisionerler' => 'Kondisioner və isitmə',
                'mutfak-texnikasi' => 'Mətbəx texnikası',
                'temizlik-texnikasi' => 'Tozsoran və təmizlik',
                'diger' => 'Digər',
            ],
        ],
        'hobbi-asude' => [
            'name' => 'Hobbi və asudə',
            'desc' => 'Kitablar, musiqi alətləri, oyunlar və kolleksiyalar',
            'subs' => [
                'kitablar' => 'Kitablar və jurnallar',
                'musiqi-aletleri' => 'Musiqi alətləri',
                'oyunlar-konsollar' => 'Oyunlar və konsollar',
                'velosipedler' => 'Velosipedlər və skuterlər',
                'foto-video' => 'Foto və video',
                'baliq-ov' => 'Balıqçılıq və ov',
                'kolleksiya' => 'Kolleksiya və antikvar',
            ],
        ],
        'biznes-avadanliq' => [
            'name' => 'Biznes üçün avadanlıq',
            'desc' => 'Kompüterlər, printerlər, ticarət və tibb avadanlığı',
            'subs' => [
                'komputerler' => 'Kompüterlər və noutbuklar',
                'printerler' => 'Printer və skanerlər',
                'ticaret-avadanligi' => 'Ticarət avadanlığı',
                'kafe-restoran' => 'Kafe və restoran avadanlığı',
                'tibb-avadanligi' => 'Tibb avadanlığı',
                'anbar-logistika' => 'Anbar və logistika',
                'diger' => 'Digər',
            ],
        ],
        'usaq-alemi' => [
            'name' => 'Uşaq aləmi',
            'desc' => 'Uşaq geyimi, arabaları, oyuncaqlar və mebel',
            'subs' => [
                'usaq-geyimi' => 'Uşaq geyimi',
                'usaq-arabalari' => 'Uşaq arabaları',
                'oyuncaqlar' => 'Oyuncaqlar',
                'usaq-mebeli' => 'Uşaq mebeli',
                'usaq-qidasi' => 'Uşaq qidası',
                'diger' => 'Digər',
            ],
        ],
        'sinler-diskler' => [
            'name' => 'Şinlər, disklər və təkərlər',
            'desc' => 'Avtomobil şinləri, disklər, təkərlər və aksesuarlar',
            'subs' => [
                'sinler' => 'Şinlər',
                'diskler' => 'Disklər',
                'tekerler' => 'Təkərlər',
                'aksesuarlar' => 'Aksesuarlar',
            ],
        ],
        'heyvanlar' => [
            'name' => 'Heyvanlar',
            'desc' => 'İtlər, pişiklər, quşlar, balıqlar və kənd heyvanları',
            'subs' => [
                'itler' => 'İtlər',
                'pisikler' => 'Pişiklər',
                'quslar' => 'Quşlar',
                'baliqlar' => 'Balıqlar və akvariumlar',
                'kend-heyvanlari' => 'Kənd heyvanları',
                'aksesuarlar-yem' => 'Aksesuarlar və yem',
            ],
        ],
        'is-elanlari' => [
            'name' => 'İş elanları',
            'desc' => 'Vakansiyalar və iş təklifləri',
            'subs' => [
                'satis-marketinq' => 'Satış və marketinq',
                'ofis-inzibati' => 'Ofis və inzibati',
                'it-reqemsal' => 'IT və rəqəmsal',
                'tikinti-istehsal' => 'Tikinti və istehsal',
                'xidmet-sferasi' => 'Xidmət sferası',
                'tehsil' => 'Təhsil',
                'diger' => 'Digər',
            ],
        ],
        'magazalar' => [
            'name' => 'Mağazalar',
            'desc' => 'Onlayn və fiziki mağazalar, satıcı vitrinləri',
            'subs' => [
                'geyim' => 'Geyim mağazaları',
                'elektronika' => 'Elektronika mağazaları',
                'mebel' => 'Mebel mağazaları',
                'erzaq' => 'Ərzaq mağazaları',
                'kosmetika' => 'Kosmetika mağazaları',
                'diger' => 'Digər mağazalar',
            ],
        ],
    ];
    return $cats;
}

function el_cities(): array
{
    return [
        'Bakı', 'Sumqayıt', 'Gəncə', 'Naxçıvan', 'Xırdalan', 'Lənkəran',
        'Mingəçevir', 'Şəki', 'Quba', 'Qəbələ', 'Şamaxı', 'Şirvan',
        'Yevlax', 'Masallı', 'Zaqatala', 'Xaçmaz', 'Ağdam',
        'Abşeron', 'Ağcabədi', 'Ağdaş', 'Ağstafa', 'Ağsu', 'Astara', 'Babək',
        'Balakən', 'Bərdə', 'Cəbrayıl', 'Cəlilabad', 'Culfa', 'Daşkəsən',
        'Füzuli', 'Gədəbəy', 'Göyçay', 'Hacıqabul', 'Kəlbəcər', 'Kəngərli', 'Kürdəmir',
        'Laçın', 'Lerik', 'Naftalan', 'Neftçala', 'Oğuz', 'Ordubad', 'Qobustan',
        'Sabirabad', 'Salyan', 'Sədərək', 'Şahbuz', 'Şuşa', 'Ucar', 'Xankəndi',
        'Zəngilan', 'Zərdab',
        'Digər',
    ];
}

function el_cat(string $slug): ?array
{
    $cats = el_categories();
    return $cats[$slug] ?? null;
}

function el_cat_name(string $slug): string
{
    $c = el_cat($slug);
    return $c ? el_t((string) $c['name']) : $slug;
}

function el_sub_name(string $catSlug, string $subSlug): string
{
    $c = el_cat($catSlug);
    if ($c && $subSlug !== '' && isset($c['subs'][$subSlug])) {
        return el_t((string) $c['subs'][$subSlug]);
    }
    return $subSlug;
}

/**
 * Categories with display names/descriptions translated for the current
 * language (slugs and saved values stay untouched). Used for JS data.
 */
function el_categories_localized(): array
{
    $out = [];
    foreach (el_categories() as $slug => $cat) {
        $subs = [];
        foreach (($cat['subs'] ?? []) as $ss => $sn) {
            $subs[$ss] = el_t((string) $sn);
        }
        $out[$slug] = [
            'name' => el_t((string) $cat['name']),
            'desc' => el_t((string) ($cat['desc'] ?? '')),
            'subs' => $subs,
        ];
    }
    return $out;
}

function el_cat_icon(string $slug, string $class = ''): string
{
    $icons = [
        'dasinmaz-emlak' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'xidmetler-biznes' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.3 2.3-2-2 2.3-2.3z"/>',
        'sexsi-esyalar' => '<path d="M6 3h12l2 5-4 2v11H8V10L4 8z"/><path d="M9 3a3 3 0 0 0 6 0"/>',
        'telefonlar' => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18.5h2"/><path d="M9.5 5h5"/>',
        'meiset-texnikasi' => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4"/><path d="M8 7h.01M11 7h.01"/>',
        'hobbi-asude' => '<path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M6 19h13"/><path d="M9 7h6M9 11h4"/>',
        'biznes-avadanliq' => '<rect x="2.5" y="4" width="19" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'usaq-alemi' => '<circle cx="12" cy="8" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/><path d="M9 5.5 8 3M15 5.5 16 3"/>',
        'sinler-diskler' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M12 3v5M12 16v5M3 12h5M16 12h5"/>',
        'heyvanlar' => '<circle cx="7" cy="9" r="2"/><circle cx="12" cy="6" r="2"/><circle cx="17" cy="9" r="2"/><path d="M12 11c-3 0-5.5 2.2-5.5 5 0 1.8 1.4 3 3.2 3h4.6c1.8 0 3.2-1.2 3.2-3 0-2.8-2.5-5-5.5-5z"/>',
        'is-elanlari' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/><path d="M10 12v2h4v-2"/>',
        'magazalar' => '<path d="M3 9 5 3h14l2 6"/><path d="M4 9v11h16V9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M9 20v-5h6v5"/>',
    ];
    $body = $icons[$slug] ?? '<circle cx="12" cy="12" r="9"/>';
    return '<svg class="el-icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

/* -------------------------------------------------------------------------
 * Formatting helpers
 * ---------------------------------------------------------------------- */
function el_currency_symbol(string $currency): string
{
    $map = ['AZN' => '₼', 'USD' => '$', 'EUR' => '€', 'TRY' => '₺', 'RUB' => '₽'];
    return $map[strtoupper($currency)] ?? $currency;
}

function el_format_price(array $ad): string
{
    $type = (string) ($ad['price_type'] ?? 'fixed');
    if ($type === 'free') {
        return el_t('Pulsuz');
    }
    if ($type === 'exchange') {
        return el_t('Dəyişdirilir');
    }
    $price = $ad['price'] ?? null;
    if ($price === null || $price === '' || (float) $price <= 0) {
        if ($type === 'negotiable') {
            return el_t('Razılaşma yolu ilə');
        }
        return el_t('Qiymət göstərilməyib');
    }
    $num = (float) $price;
    $decimals = (abs($num - round($num)) > 0.001) ? 2 : 0;
    $formatted = number_format($num, $decimals, '.', ' ');
    $symbol = el_currency_symbol((string) ($ad['currency'] ?? 'AZN'));
    if ($symbol === '$' || $symbol === '€') {
        return $symbol . $formatted;
    }
    $out = $formatted . ' ' . $symbol;
    if ($type === 'negotiable') {
        $out .= ' <span class="el-price-note">' . e(el_t('razılaşma ilə')) . '</span>';
    }
    return $out;
}

function el_price_plain(array $ad): string
{
    return trim(strip_tags(el_format_price($ad)));
}

function el_time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return (string) $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return el_t('indi');
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . ' ' . el_t('dəq əvvəl');
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . ' ' . el_t('saat əvvəl');
    }
    if ($diff < 172800) {
        return el_t('dünən');
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . ' ' . el_t('gün əvvəl');
    }
    return date('d.m.Y', $ts);
}

function el_date(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d.m.Y H:i', $ts) : (string) $datetime;
}

function el_condition_label(string $c): string
{
    return el_t($c === 'new' ? 'Yeni' : 'İşlənmiş');
}

function el_price_type_label(string $t): string
{
    $map = [
        'fixed' => 'Sabit qiymət',
        'negotiable' => 'Razılaşma yolu ilə',
        'free' => 'Pulsuz',
        'exchange' => 'Dəyişdirilir',
    ];
    return el_t($map[$t] ?? 'Sabit qiymət');
}

function el_status_label(string $s): string
{
    $map = [
        'active' => 'Aktiv',
        'pending' => 'Yoxlanılır',
        'sold' => 'Satıldı',
        'archived' => 'Arxivdə',
        'rejected' => 'Rədd edildi',
        'deleted' => 'Silindi',
    ];
    return el_t($map[$s] ?? $s);
}

function el_initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'SW';
    }
    return mb_strtoupper(mb_substr($name, 0, 2, 'UTF-8'), 'UTF-8');
}

/* -------------------------------------------------------------------------
 * Ad / store data helpers
 * ---------------------------------------------------------------------- */
function el_ad_images(int $adId): array
{
    $stmt = el_db()->prepare('SELECT * FROM sky_ad_images WHERE ad_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$adId]);
    return $stmt->fetchAll();
}

function &el_ad_main_image_cache(): array
{
    static $cache = [];
    return $cache;
}

/**
 * Batch-load main image paths for a list of ads (one query instead of N).
 */
function el_preload_ad_images(array $ads): void
{
    $cache = &el_ad_main_image_cache();
    $missing = [];
    foreach ($ads as $ad) {
        $id = (int) ($ad['id'] ?? 0);
        if ($id > 0 && !array_key_exists($id, $cache)) {
            $missing[$id] = $id;
        }
    }
    if (!$missing) {
        return;
    }
    foreach ($missing as $id) {
        $cache[$id] = null;
    }
    try {
        $in = implode(',', array_fill(0, count($missing), '?'));
        $stmt = el_db()->prepare("SELECT ad_id, file_path FROM sky_ad_images WHERE ad_id IN ($in) ORDER BY ad_id ASC, sort_order ASC, id ASC");
        $stmt->execute(array_values($missing));
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['ad_id'];
            if ($id > 0 && $cache[$id] === null) {
                $cache[$id] = (string) $row['file_path'];
            }
        }
    } catch (Throwable $e) {
        // Keep null placeholders; cards fall back to the category placeholder.
    }
}

function el_ad_main_image(array $ad): ?string
{
    $cache = &el_ad_main_image_cache();
    $id = (int) ($ad['id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $imgs = el_ad_images($id);
        $cache[$id] = $imgs ? (string) $imgs[0]['file_path'] : null;
    }
    return $cache[$id];
}

function el_ad_url(array $ad): string
{
    return el_url('elan.php?id=' . (int) $ad['id']);
}

function el_store_url(array $store): string
{
    return el_url('magaza.php?slug=' . rawurlencode((string) $store['slug']));
}

function el_user_store(int $userId): ?array
{
    $stmt = el_db()->prepare('SELECT * FROM sky_stores WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function &el_favorite_cache(): array
{
    static $cache = [];
    return $cache;
}

/**
 * Batch-load favorite flags for a list of ads (one query instead of N).
 */
function el_preload_favorites(array $ads, ?int $userId): void
{
    if (!$userId) {
        return;
    }
    $cache = &el_favorite_cache();
    $missing = [];
    foreach ($ads as $ad) {
        $id = (int) ($ad['id'] ?? 0);
        if ($id > 0 && !array_key_exists($userId . ':' . $id, $cache)) {
            $missing[$id] = $id;
        }
    }
    if (!$missing) {
        return;
    }
    foreach ($missing as $id) {
        $cache[$userId . ':' . $id] = false;
    }
    try {
        $in = implode(',', array_fill(0, count($missing), '?'));
        $stmt = el_db()->prepare("SELECT ad_id FROM sky_favorites WHERE user_id = ? AND ad_id IN ($in)");
        $stmt->execute(array_merge([$userId], array_values($missing)));
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $adId) {
            $cache[$userId . ':' . (int) $adId] = true;
        }
    } catch (Throwable $e) {
        // Keep false placeholders on query failure.
    }
}

function el_is_favorite(int $adId, ?int $userId): bool
{
    if (!$userId || $adId <= 0) {
        return false;
    }
    $cache = &el_favorite_cache();
    $key = $userId . ':' . $adId;
    if (!array_key_exists($key, $cache)) {
        $stmt = el_db()->prepare('SELECT 1 FROM sky_favorites WHERE user_id = ? AND ad_id = ? LIMIT 1');
        $stmt->execute([$userId, $adId]);
        $cache[$key] = (bool) $stmt->fetchColumn();
    }
    return $cache[$key];
}

function el_favorite_count(int $adId): int
{
    $stmt = el_db()->prepare('SELECT COUNT(*) FROM sky_favorites WHERE ad_id = ?');
    $stmt->execute([$adId]);
    return (int) $stmt->fetchColumn();
}

function el_unread_messages(int $userId): int
{
    $stmt = el_db()->prepare('SELECT COUNT(*) FROM sky_messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function el_slugify(string $text): string
{
    $map = [
        'ə' => 'e', 'ö' => 'o', 'ü' => 'u', 'ı' => 'i', 'ğ' => 'g', 'ş' => 's', 'ç' => 'c',
        'Ə' => 'e', 'Ö' => 'o', 'Ü' => 'u', 'I' => 'i', 'Ğ' => 'g', 'Ş' => 's', 'Ç' => 'c',
    ];
    $text = strtr($text, $map);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'magaza';
}

function el_unique_store_slug(string $name, int $ignoreId = 0): string
{
    $base = el_slugify($name);
    $slug = $base;
    $i = 2;
    while (true) {
        $stmt = el_db()->prepare('SELECT id FROM sky_stores WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

function el_user_name(int $userId): string
{
    $stmt = el_db()->prepare('SELECT fullname FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $n = $stmt->fetchColumn();
    return $n ? (string) $n : el_t('İstifadəçi');
}

/* -------------------------------------------------------------------------
 * Image uploads
 * ---------------------------------------------------------------------- */
function el_upload_dir(): string
{
    $dir = dirname(__DIR__) . '/uploads/classifieds';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function el_handle_image_uploads(int $adId, array $files, int $startOrder = 0, int $maxImages = 10): array
{
    $result = ['saved' => 0, 'errors' => []];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $result;
    }
    $adDir = el_upload_dir() . '/' . $adId;
    if (!is_dir($adDir) && !@mkdir($adDir, 0775, true) && !is_dir($adDir)) {
        $result['errors'][] = 'Şəkillər üçün qovluq yaradıla bilmədi.';
        return $result;
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $count = count($files['name']);
    $existing = 0;
    try {
        $st = el_db()->prepare('SELECT COUNT(*) FROM sky_ad_images WHERE ad_id = ?');
        $st->execute([$adId]);
        $existing = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $existing = 0;
    }
    $order = $startOrder;
    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($existing + $result['saved'] >= $maxImages) {
            $result['errors'][] = el_t('Maksimum {n} şəkil yükləmək olar.', ['n' => (string) $maxImages]);
            break;
        }
        if (($files['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $result['errors'][] = 'Şəkil yüklənərkən xəta baş verdi.';
            continue;
        }
        $size = (int) ($files['size'][$i] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            $result['errors'][] = 'Hər şəkil maksimum 5 MB olmalıdır.';
            continue;
        }
        $tmp = (string) ($files['tmp_name'][$i] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            $result['errors'][] = 'Yüklənən fayl etibarlı deyil.';
            continue;
        }
        $mime = '';
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) finfo_file($fi, $tmp);
                finfo_close($fi);
            }
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = (string) mime_content_type($tmp);
        }
        $info = @getimagesize($tmp);
        if (!isset($allowed[$mime]) || $info === false) {
            $result['errors'][] = 'Yalnız JPG, PNG, WEBP və GIF şəkilləri qəbul olunur.';
            continue;
        }
        $ext = $allowed[$mime];
        $fileName = bin2hex(random_bytes(10)) . '.' . $ext;
        $dest = $adDir . '/' . $fileName;
        if (!@move_uploaded_file($tmp, $dest)) {
            $result['errors'][] = 'Şəkli saxlamaq mümkün olmadı.';
            continue;
        }
        $rel = 'uploads/classifieds/' . $adId . '/' . $fileName;
        $st = el_db()->prepare('INSERT INTO sky_ad_images (ad_id, file_path, sort_order, created_at) VALUES (?, ?, ?, ?)');
        $st->execute([$adId, $rel, $order, date('Y-m-d H:i:s')]);
        $order++;
        $result['saved']++;
    }
    return $result;
}

function el_delete_ad_image(array $img): void
{
    $abs = dirname(__DIR__) . '/' . ltrim((string) $img['file_path'], '/');
    if (str_starts_with(str_replace('\\', '/', $abs), str_replace('\\', '/', dirname(__DIR__) . '/uploads/classifieds/')) && is_file($abs)) {
        @unlink($abs);
    }
    $st = el_db()->prepare('DELETE FROM sky_ad_images WHERE id = ?');
    $st->execute([(int) $img['id']]);
}

/* -------------------------------------------------------------------------
 * Header / footer
 * ---------------------------------------------------------------------- */
function el_header(string $title, string $active = '', array $opts = []): void
{
    el_output_start();
    $user = el_user();
    $q = trim((string) ($_GET['q'] ?? ''));
    $siteTitle = el_t('SkyWeb Satış Elanları');
    $titleText = !empty($opts['raw_title']) ? $title : el_t($title);
    $fullTitle = $title !== '' ? $titleText . ' — ' . $siteTitle : $siteTitle;
    $bodyClass = (string) ($opts['body_class'] ?? '');
    $cats = el_categories();
    $unread = $user ? el_unread_messages((int) $user['id']) : 0;
    $favActive = $active === 'favorites';
    $metaDesc = (string) ($opts['description'] ?? 'SkyWeb Satış Elanları — Azərbaycanda pulsuz elanlar platforması: daşınmaz əmlak, telefonlar, məişət texnikası, iş elanları və daha çoxu.');
    $metaDescText = !empty($opts['raw_description']) ? $metaDesc : el_t($metaDesc);
    ?>
<!DOCTYPE html>
<html lang="<?= e(CURRENT_LANG) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($fullTitle) ?></title>
  <meta name="description" content="<?= e($metaDescText) ?>">
  <link rel="icon" href="<?= e(rtrim(SITE_URL, '/') . '/icon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(el_asset('assets/classifieds.css')) ?>">
  <?= render_i18n_script() ?>
</head>
<body class="el-body <?= e($bodyClass) ?>">
<header class="el-header">
  <div class="el-topbar">
    <div class="el-container el-topbar-inner">
      <span class="el-topbar-note">SkyWeb ekosisteminin elan platforması</span>
      <a class="el-backlink" href="<?= e(rtrim(SITE_URL, '/') . '/') ?>">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        SkyWeb.az əsas saytına qayıt
      </a>
    </div>
  </div>

  <div class="el-mainhead">
    <div class="el-container el-mainhead-inner">
      <a href="<?= e(el_url('index.php')) ?>" class="el-logo" aria-label="SkyWeb Satış Elanları ana səhifə">
        <div class="logo-icon" aria-hidden="true">
          <svg class="sky-logo-svg" viewBox="0 0 142 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="skySGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#38bdf8" />
                <stop offset="100%" stop-color="#0284c7" />
              </linearGradient>
              <filter id="skyLogoGlow" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="3" result="blur" />
                <feMerge>
                  <feMergeNode in="blur" />
                  <feMergeNode in="SourceGraphic" />
                </feMerge>
              </filter>
            </defs>
            <path d="M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z" fill="url(#skySGrad)" />
            <g filter="url(#skyLogoGlow)">
              <path d="M48,20 Q64,13 80,13 L110,13" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="13" r="2.2" fill="var(--neon-cyan)" />
              <path d="M54,32 Q70,30 84,30 L110,30" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="30" r="2.2" fill="var(--neon-cyan)" />
              <path d="M60,48 L110,48" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="48" r="2.2" fill="var(--neon-cyan)" />
              <path d="M54,64 Q70,66 84,66 L110,66" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="66" r="2.2" fill="var(--neon-cyan)" />
              <path d="M48,76 Q64,83 80,83 L110,83" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="83" r="2.2" fill="var(--neon-cyan)" />
              <g transform="translate(122, 5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M2.5,12 h10 a2.5,2.5 0 0,0 2.2,-3.7 a3.5,3.5 0 0,0 -6.2,-2.3 a3,3 0,0,0 -5.3,1.5 a2,2 0 0,0 -0.7,4.5 z" />
              </g>
              <g transform="translate(122, 22)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <rect x="1" y="2" width="13" height="4.5" rx="1" />
                <rect x="1" y="8.5" width="13" height="4.5" rx="1" />
                <circle cx="3.5" cy="4.25" r="0.5" fill="var(--neon-cyan)" />
                <circle cx="3.5" cy="10.75" r="0.5" fill="var(--neon-cyan)" />
              </g>
              <g transform="translate(122, 40)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M1,2 L7.5,0.5 L14,2 L14,6 C14,10 11,12.5 7.5,14.5 C4,12.5 1,10 1,6 Z" />
                <path d="M4.5,7.5 L6.5,9.5 L10.5,5.5" />
              </g>
              <g transform="translate(122, 58.5)" stroke="var(--neon-cyan)" stroke-width="1.5" fill="none">
                <circle cx="7.5" cy="7.5" r="7" />
                <ellipse cx="7.5" cy="7.5" rx="2.5" ry="7" />
                <line x1="0.5" y1="7.5" x2="14.5" y2="7.5" stroke-linecap="round" stroke-linejoin="round" />
              </g>
              <g transform="translate(122, 75.5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M 7.5,0 L 14,3.5 L 14,11.5 L 7.5,15 L 1,11.5 L 1,3.5 Z" />
                <path d="M 1,3.5 L 7.5,7.5 L 14,3.5" />
                <path d="M 7.5,7.5 L 7.5,15" />
              </g>
            </g>
          </svg>
        </div>
        <span class="logo-text"><span class="logo-sky">sky</span><span class="logo-web">web</span><span class="dot-az">.az</span></span>
      </a>

      <form class="el-headsearch" action="<?= e(el_url('elanlar.php')) ?>" method="get" role="search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nə axtarırınız? Məsələn: iPhone 15, mənzil, velosiped" aria-label="Elanlarda axtarış">
        <button type="submit" aria-label="Axtar">
          <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <span>Axtar</span>
        </button>
      </form>

      <div class="el-headactions">
        <a class="el-btn el-btn-primary el-btn-post" href="<?= e(el_url('yerlesdir.php')) ?>">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          <span>Elan yerləşdir</span>
        </a>
        <a class="el-iconbtn<?= $favActive ? ' is-active' : '' ?>" href="<?= e(el_url('hesabim.php?tab=favorites')) ?>" title="<?= e(el_t('Seçilmişlər')) ?>" aria-label="<?= e(el_t('Seçilmiş elanlar')) ?>">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
        </a>
        <?= render_language_switcher('el-lang-switch', true) ?>
        <?php if ($user): ?>
          <details class="el-usermenu">
            <summary>
              <span class="el-avatar" data-sky-no-translate><?= e(el_initials((string) ($user['fullname'] ?? 'User'))) ?></span>
              <span class="el-usermenu-name" data-sky-no-translate><?= e((string) ($user['fullname'] ?? '')) ?></span>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="el-usermenu-pop">
              <div class="el-usermenu-head" data-sky-no-translate>
                <strong><?= e((string) ($user['fullname'] ?? '')) ?></strong>
                <span><?= e((string) ($user['email'] ?? '')) ?></span>
              </div>
              <a href="<?= e(el_url('hesabim.php')) ?>">Hesabım</a>
              <a href="<?= e(el_url('hesabim.php?tab=ads')) ?>">Elanlarım</a>
              <a href="<?= e(el_url('hesabim.php?tab=favorites')) ?>">Seçilmişlər</a>
              <a href="<?= e(el_url('mesajlar.php')) ?>">Mesajlar<?php if ($unread > 0): ?> <span class="el-badge"><?= (int) $unread ?></span><?php endif; ?></a>
              <a href="<?= e(el_url('hesabim.php?tab=store')) ?>">Mağazam</a>
              <?php if (el_is_admin($user)): ?>
                <a href="<?= e(el_url('admin.php')) ?>">Elan idarəetməsi</a>
              <?php endif; ?>
              <a class="el-usermenu-out" href="<?= e(rtrim(SITE_URL, '/') . '/auth/logout.php') ?>">Çıxış</a>
            </div>
          </details>
        <?php else: ?>
          <a class="el-loginlink" href="<?= e(el_login_url()) ?>">Daxil ol</a>
          <a class="el-reglink" href="<?= e(el_register_url()) ?>">Qeydiyyat</a>
        <?php endif; ?>
      </div>
      <button type="button" class="el-burger" id="elBurger" aria-label="Menyunu aç" aria-expanded="false" aria-controls="elMobileNav">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>

  <nav class="el-catnav" aria-label="Kateqoriyalar">
    <div class="el-container el-catnav-inner">
      <a class="el-catnav-all<?= $active === 'listings' ? ' is-active' : '' ?>" href="<?= e(el_url('elanlar.php')) ?>">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        Bütün elanlar
      </a>
      <div class="el-catnav-links">
        <?php foreach ($cats as $slug => $cat): ?>
          <a href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>" class="<?= $active === 'cat:' . $slug ? 'is-active' : '' ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(el_url('magazalar.php')) ?>" class="<?= $active === 'stores' ? 'is-active' : '' ?>">Mağazalar</a>
      </div>
    </div>
  </nav>

  <div class="el-mobilenav" id="elMobileNav" hidden>
    <div class="el-container">
      <form class="el-mobilesearch" action="<?= e(el_url('elanlar.php')) ?>" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Elanlarda axtar...">
        <button type="submit">Axtar</button>
      </form>
      <div class="el-mobilenav-links">
        <a href="<?= e(el_url('elanlar.php')) ?>">Bütün elanlar</a>
        <a href="<?= e(el_url('magazalar.php')) ?>">Mağazalar</a>
        <?php foreach ($cats as $slug => $cat): ?>
          <a href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(rtrim(SITE_URL, '/') . '/') ?>">← SkyWeb.az əsas sayt</a>
      </div>
      <div class="el-mobilelang"><?= render_mobile_language_selector(true) ?></div>
    </div>
  </div>
</header>

<?php
    $flash = el_flash_get();
    if ($flash):
?>
<div class="el-container">
  <div class="el-alert el-alert-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
    <span><?= e((string) ($flash['message'] ?? '')) ?></span>
    <button type="button" onclick="this.parentElement.remove()" aria-label="Bağla">×</button>
  </div>
</div>
<?php endif; ?>
<main class="el-main">
<?php
}

function el_footer(): void
{
    $cats = el_categories();
    ?>
</main>
<footer class="el-footer">
  <div class="el-container el-footer-grid">
    <div class="el-footer-about">
      <a href="<?= e(el_url('index.php')) ?>" class="el-footer-logo logo" aria-label="SkyWeb Satış Elanları ana səhifə">
        <div class="logo-icon" aria-hidden="true" style="height:36px;">
          <svg class="sky-logo-svg" viewBox="0 0 142 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="skyLogoGradFooter" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="100%" stop-color="var(--neon-cyan)" />
              </linearGradient>
              <linearGradient id="skySGradFooter" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#38bdf8" />
                <stop offset="100%" stop-color="#0284c7" />
              </linearGradient>
              <filter id="skyLogoGlowFooter" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="3" result="blur" />
                <feMerge>
                  <feMergeNode in="blur" />
                  <feMergeNode in="SourceGraphic" />
                </feMerge>
              </filter>
            </defs>
            <path d="M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z" fill="url(#skySGradFooter)" />
            <g filter="url(#skyLogoGlowFooter)">
              <path d="M48,20 Q64,13 80,13 L110,13" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="13" r="2.2" fill="var(--neon-cyan)" />
              <path d="M54,32 Q70,30 84,30 L110,30" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="30" r="2.2" fill="var(--neon-cyan)" />
              <path d="M60,48 L110,48" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="48" r="2.2" fill="var(--neon-cyan)" />
              <path d="M54,64 Q70,66 84,66 L110,66" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="66" r="2.2" fill="var(--neon-cyan)" />
              <path d="M48,76 Q64,83 80,83 L110,83" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
              <circle cx="110" cy="83" r="2.2" fill="var(--neon-cyan)" />
              <g transform="translate(122, 5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M2.5,12 h10 a2.5,2.5 0 0,0 2.2,-3.7 a3.5,3.5 0 0,0 -6.2,-2.3 a3,3 0 0,0 -5.3,1.5 a2,2 0 0,0 -0.7,4.5 z" />
              </g>
              <g transform="translate(122, 22)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <rect x="1" y="2" width="13" height="4.5" rx="1" />
                <rect x="1" y="8.5" width="13" height="4.5" rx="1" />
                <circle cx="3.5" cy="4.25" r="0.5" fill="var(--neon-cyan)" />
                <circle cx="3.5" cy="10.75" r="0.5" fill="var(--neon-cyan)" />
              </g>
              <g transform="translate(122, 40)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M1,2 L7.5,0.5 L14,2 L14,6 C14,10 11,12.5 7.5,14.5 C4,12.5 1,10 1,6 Z" />
                <path d="M4.5,7.5 L6.5,9.5 L10.5,5.5" />
              </g>
              <g transform="translate(122, 58.5)" stroke="var(--neon-cyan)" stroke-width="1.5" fill="none">
                <circle cx="7.5" cy="7.5" r="7" />
                <ellipse cx="7.5" cy="7.5" rx="2.5" ry="7" />
                <line x1="0.5" y1="7.5" x2="14.5" y2="7.5" stroke-linecap="round" stroke-linejoin="round" />
              </g>
              <g transform="translate(122, 75.5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                <path d="M 7.5,0 L 14,3.5 L 14,11.5 L 7.5,15 L 1,11.5 L 1,3.5 Z" />
                <path d="M 1,3.5 L 7.5,7.5 L 14,3.5" />
                <path d="M 7.5,7.5 L 7.5,15" />
              </g>
            </g>
          </svg>
        </div>
        <span class="logo-text" style="font-size:1.2rem;"><span class="logo-sky">sky</span><span class="logo-web">web</span><span class="dot-az">.az</span></span>
      </a>
      <p>SkyWeb Satış Elanları — alqı-satqı üçün müasir, sürətli və pulsuz elan platforması. Elan yerləşdirmək üçün SkyWeb hesabınızla daxil olun.</p>
    </div>
    <div>
      <h4>Populyar kateqoriyalar</h4>
      <ul>
        <?php $i = 0; foreach ($cats as $slug => $cat): if ($i++ >= 6) break; ?>
          <li><a href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>"><?= e($cat['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Digər kateqoriyalar</h4>
      <ul>
        <?php $i = 0; foreach ($cats as $slug => $cat): if ($i++ < 6) continue; ?>
          <li><a href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>"><?= e($cat['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Platforma</h4>
      <ul>
        <li><a href="<?= e(el_url('yerlesdir.php')) ?>">Elan yerləşdir</a></li>
        <li><a href="<?= e(el_url('elanlar.php')) ?>">Bütün elanlar</a></li>
        <li><a href="<?= e(el_url('magazalar.php')) ?>">Mağazalar</a></li>
        <li><a href="<?= e(el_url('hesabim.php')) ?>">Hesabım</a></li>
        <li><a href="<?= e(el_url('mesajlar.php')) ?>">Mesajlar</a></li>
      </ul>
    </div>
  </div>
  <div class="el-container el-footer-bottom">
    <span>© <?= date('Y') ?> SkyWeb.az — Satış Elanları</span>
    <span>Alqı-satqı zamanı ehtiyatlı olun və məhsulu şəxsən yoxlayın.</span>
  </div>
</footer>
<div class="el-toast" id="elToast" role="status" aria-live="polite"></div>
<script>
  window.EL_CSRF = <?= json_encode(csrf_token()) ?>;
  window.EL_AJAX = <?= json_encode(el_url('ajax.php')) ?>;
</script>
<script defer src="<?= e(rtrim(SITE_URL, '/') . '/assets/js/sky-i18n.js?v=' . sky_asset_ver('assets/js/sky-i18n.js')) ?>" data-sync-url="<?= e(rtrim(SITE_URL, '/') . '/api/set-lang.php') ?>"></script>
<script src="<?= e(el_asset('assets/classifieds.js')) ?>" defer></script>
</body>
</html>
<?php
    el_output_end();
}

/* -------------------------------------------------------------------------
 * Ad card component
 * ---------------------------------------------------------------------- */
function el_render_ad_card(array $ad, array $opts = []): void
{
    $user = el_user();
    $img = el_ad_main_image($ad);
    $isFav = $user ? el_is_favorite((int) $ad['id'], (int) $user['id']) : false;
    $catSlug = (string) ($ad['category'] ?? '');
    $title = (string) ($ad['title'] ?? '');
    $priceHtml = el_format_price($ad);
    $status = (string) ($ad['status'] ?? 'active');
    $compact = !empty($opts['compact']);
    ?>
<article class="el-card el-card-cat-<?= e($catSlug) ?><?= $compact ? ' el-card-compact' : '' ?><?= $status === 'sold' ? ' is-sold' : '' ?>" data-ad-id="<?= (int) $ad['id'] ?>">
  <a class="el-card-media" href="<?= e(el_ad_url($ad)) ?>" aria-label="<?= e($title) ?>" data-sky-notr-attrs="aria-label">
    <?php if ($img): ?>
      <img src="<?= e(el_upload_url($img)) ?>" alt="<?= e($title) ?>" loading="lazy" data-sky-notr-attrs="alt">
    <?php else: ?>
      <span class="el-card-placeholder el-ph-<?= e($catSlug) ?>">
        <?= el_cat_icon($catSlug) ?>
        <span><?= e(el_cat_name($catSlug)) ?></span>
      </span>
    <?php endif; ?>
    <?php if ($status === 'sold'): ?><span class="el-ribbon el-ribbon-sold">Satıldı</span><?php endif; ?>
    <?php if (!empty($ad['is_featured']) && $status === 'active'): ?><span class="el-ribbon el-ribbon-vip">Seçilmiş</span><?php endif; ?>
    <?php if (!empty($ad['image_count']) && (int) $ad['image_count'] > 1): ?>
      <span class="el-photo-count"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="m21 15-5-4-6 5-2-2-5 4"/></svg><?= (int) $ad['image_count'] ?></span>
    <?php endif; ?>
  </a>
  <div class="el-card-body">
    <div class="el-card-top">
      <a class="el-card-title" href="<?= e(el_ad_url($ad)) ?>" data-sky-no-translate><?= e($title) ?></a>
      <?php if ($user): ?>
        <button type="button" class="el-fav<?= $isFav ? ' is-active' : '' ?>" data-fav-ad="<?= (int) $ad['id'] ?>" aria-label="<?= $isFav ? 'Seçilmişlərdən çıxar' : 'Seçilmişlərə əlavə et' ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="<?= $isFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
        </button>
      <?php endif; ?>
    </div>
    <div class="el-card-price"><?= $priceHtml ?></div>
    <?php if (!$compact): ?>
      <div class="el-card-meta">
        <span class="el-card-cat"><?= e(el_cat_name($catSlug)) ?></span>
        <?php if (!empty($ad['subcategory'])): ?><span>· <?= e(el_sub_name($catSlug, (string) $ad['subcategory'])) ?></span><?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="el-card-foot">
      <span class="el-card-city">
        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
        <?= e((string) ($ad['city'] ?? '')) ?>
      </span>
      <span class="el-card-date"><?= e(el_time_ago((string) ($ad['created_at'] ?? ''))) ?></span>
    </div>
  </div>
</article>
<?php
}

/* -------------------------------------------------------------------------
 * Ad query helper used by listings, store page, favorites etc.
 * ---------------------------------------------------------------------- */
function el_fetch_ads(string $where = "a.status = 'active'", array $params = [], string $order = 'a.is_featured DESC, a.created_at DESC', int $limit = 0, int $offset = 0): array
{
    $sql = "SELECT a.*, u.fullname AS seller_name, u.avatar_url AS seller_avatar,
                   s.name AS store_name, s.slug AS store_slug,
                   (SELECT COUNT(*) FROM sky_ad_images i WHERE i.ad_id = a.id) AS image_count
            FROM sky_ads a
            LEFT JOIN users u ON u.id = a.user_id
            LEFT JOIN sky_stores s ON s.id = a.store_id
            WHERE " . $where . "
            ORDER BY " . $order;
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    }
    $stmt = el_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function el_count_ads(string $where = "a.status = 'active'", array $params = []): int
{
    $stmt = el_db()->prepare('SELECT COUNT(*) FROM sky_ads a WHERE ' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// Ensure tables exist as early as possible.
try {
    el_db();
} catch (Throwable $e) {
    error_log('[elanlar] schema ensure failed: ' . $e->getMessage());
}
