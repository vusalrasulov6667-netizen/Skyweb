<?php
/**
 * SKYWEB.AZ — Canlı Viktorina Müsabiqəsi
 * ---------------------------------------------------------------
 * İkinci ekran modeli: yayın TikTok / YouTube / Instagram-da gedir,
 * oyun və müştəri bazası isə bizim saytda toplanır.
 *
 * Bu fayl saf biznes qatıdır (session yoxdur) — həm HTTP API, həm də
 * CLI testləri eyni funksiyaları çağırır.
 */
require_once __DIR__ . '/phone.php';

if (!defined('SKY_LIVE_FILE')) {
    define('SKY_LIVE_FILE', dirname(__DIR__) . '/data/live-quiz.json');
}
if (!defined('SKY_LIVE_MAX_PARTICIPANTS')) {
    define('SKY_LIVE_MAX_PARTICIPANTS', 300);
}

/** @return array{updated_at:string,rooms:array} */
function sky_live_default(): array {
    return ['updated_at' => '', 'rooms' => []];
}

function sky_live_load(): array {
    if (!is_file(SKY_LIVE_FILE)) return sky_live_default();
    $raw = @file_get_contents(SKY_LIVE_FILE);
    if ($raw === false || $raw === '') return sky_live_default();
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['rooms']) || !is_array($data['rooms'])) {
        return sky_live_default();
    }
    if (!isset($data['updated_at'])) $data['updated_at'] = '';
    return $data;
}

function sky_live_save(array $data): bool {
    $dir = dirname(SKY_LIVE_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) return false;
    $data['updated_at'] = date('c');
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;

    $fp = @fopen(SKY_LIVE_FILE, 'c');
    if ($fp === false) return false;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return false; }
    rewind($fp);
    $ok = fwrite($fp, $json);
    ftruncate($fp, strlen($json)); // köhnə, uzun məzmun qalmasın
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $ok !== false;
}

function sky_live_clean($value, int $max = 60): string {
    $s = trim(strip_tags((string) $value));
    $s = preg_replace('/\s+/u', ' ', $s) ?: '';
    if (function_exists('mb_substr')) return mb_substr($s, 0, $max, 'UTF-8');
    return substr($s, 0, $max * 2);
}

/** Yalnız icazə verilən platforma domenləri — javascript: və s. keçmir. */
function sky_live_platform_url($raw): string {
    $s = trim((string) $raw);
    if ($s === '') return '';
    if (strlen($s) > 300) return '';
    $parts = parse_url($s);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) return '';
    if (!in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) return '';
    $host = strtolower((string) $parts['host']);
    $allowed = [
        'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be',
        'instagram.com', 'www.instagram.com',
        'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com',
    ];
    return in_array($host, $allowed, true) ? $s : '';
}

/** 25 sual — mövcud Brend Viktorinası ilə eyni mənbə (5 mövzu × 5 sual). */
function sky_live_questions(): array {
    return [
        ['topic' => 'Azərbaycan coğrafiyası', 'q' => 'Azərbaycanın ərazisi neçə kvadrat kilometrdir?', 'options' => ['86,600 km²', '186,600 km²', '56,600 km²', '126,600 km²'], 'answer' => 0],
        ['topic' => 'Azərbaycan coğrafiyası', 'q' => 'Ərazisinə görə Azərbaycanın ən böyük şəhəri hansıdır?', 'options' => ['Bakı', 'Sumqayıt', 'Gəncə', 'Naxçıvan'], 'answer' => 0],
        ['topic' => 'Azərbaycan coğrafiyası', 'q' => 'Əhalisinin sayına görə Azərbaycanda üçüncü ən böyük şəhər hansıdır?', 'options' => ['Gəncə', 'Sumqayıt', 'Xırdalan', 'Mingəçevir'], 'answer' => 0],
        ['topic' => 'Azərbaycan coğrafiyası', 'q' => 'Azərbaycanın ən yüksək dağ zirvəsi hansıdır?', 'options' => ['Bazardüzü', 'Şahdağ', 'Tufandağ', 'Qapıcıq'], 'answer' => 0],
        ['topic' => 'Azərbaycan coğrafiyası', 'q' => 'Azərbaycanın quru sərhədinin olduğu ölkələr hansılardır?', 'options' => ['Rusiya, Gürcüstan, Ermənistan, İran və Türkiyə', 'Rusiya, Ukrayna, İran və Türkiyə', 'Gürcüstan, Ermənistan, İraq və İran', 'İran, Türkiyə, Suriya və Rusiya'], 'answer' => 0],

        ['topic' => 'Azərbaycan tarixi', 'q' => 'İkinci Qarabağ müharibəsinin Zəfər Günü hansı tarixdir?', 'options' => ['8 noyabr 2020', '10 noyabr 2020', '27 sentyabr 2020', '9 may 1945'], 'answer' => 0],
        ['topic' => 'Azərbaycan tarixi', 'q' => 'Vətən müharibəsi neçə gün davam etdi?', 'options' => ['44 gün', '28 gün', '100 gün', '30 gün'], 'answer' => 0],
        ['topic' => 'Azərbaycan tarixi', 'q' => 'Zəfər Günündə azad edilən şəhər hansı oldu?', 'options' => ['Şuşa', 'Gəncə', 'Bərdə', 'Tərtər'], 'answer' => 0],
        ['topic' => 'Azərbaycan tarixi', 'q' => 'Azərbaycan müstəqilliyini nə vaxt bərpa etdi?', 'options' => ['18 oktyabr 1991', '28 may 1918', '2 mart 1992', '10 noyabr 2020'], 'answer' => 0],
        ['topic' => 'Azərbaycan tarixi', 'q' => 'Atəşkəs haqqında üçtərəfli bəyanat hansı tarixdə imzalandı?', 'options' => ['10 noyabr 2020', '8 noyabr 2020', '27 sentyabr 2020', '1 dekabr 2020'], 'answer' => 0],

        ['topic' => 'Azərbaycan idmanı', 'q' => '1966-cı il Dünya Kuboku finalında qol qərarı ilə tanınan azərbaycanlı hakim kimdir?', 'options' => ['Tofiq Bəhramov', 'Rəfael Ağayev', 'Elnur Məmmədli', 'Vüqar Həşimov'], 'answer' => 0],
        ['topic' => 'Azərbaycan idmanı', 'q' => '2008 Pekin Olimpiadasında cüdoda qızıl medal qazanan idmançı kimdir?', 'options' => ['Elnur Məmmədli', 'Rəfael Ağayev', 'Mariya Stadnik', 'Şəhriyar Məmmədyarov'], 'answer' => 0],
        ['topic' => 'Azərbaycan idmanı', 'q' => 'Dünya karate çempionatlarında beş dəfə çempion olan idmançı kimdir?', 'options' => ['Rəfael Ağayev', 'Tofiq Bəhramov', 'Elnur Məmmədli', 'Vüqar Həşimov'], 'answer' => 0],
        ['topic' => 'Azərbaycan idmanı', 'q' => '2009-cu ildə dünya reytinqində 6-cı yerə qədər yüksələn şahmatçı kimdir?', 'options' => ['Vüqar Həşimov', 'Şəhriyar Məmmədyarov', 'Tofiq Bəhramov', 'Rəfael Ağayev'], 'answer' => 0],
        ['topic' => 'Azərbaycan idmanı', 'q' => '2012 London Olimpiadasında güləş üzrə qızıl medal qazanan idmançı kimdir?', 'options' => ['Toğrul Əsgərov', 'Mariya Stadnik', 'Rövşən Bayramov', 'Emin Əhmədov'], 'answer' => 0],

        ['topic' => 'Azərbaycan incəsənəti', 'q' => 'Azərbaycanda ilk operanı — "Leyli və Məcnun"u kim yazdı?', 'options' => ['Üzeyir Hacıbəyov', 'Qara Qarayev', 'Müslüm Maqomayev', 'Səttar Bəhlulzadə'], 'answer' => 0],
        ['topic' => 'Azərbaycan incəsənəti', 'q' => '"Yeddi gözəl" baletinin bəstəkarı kimdir?', 'options' => ['Qara Qarayev', 'Üzeyir Hacıbəyov', 'Soltan Hacıbəyov', 'Müslüm Maqomayev'], 'answer' => 0],
        ['topic' => 'Azərbaycan incəsənəti', 'q' => 'Rəssam Səttar Bəhlulzadə hansı mövzuda əsərləri ilə tanınır?', 'options' => ['Qarabağ təbiəti', 'Dəniz limanları', 'Şəhər küçələri', 'Zavodlar'], 'answer' => 0],
        ['topic' => 'Azərbaycan incəsənəti', 'q' => '1962-ci ildə Kreml Sarayında çıxışı ilə şöhrət qazanan müğənni kimdir?', 'options' => ['Müslüm Maqomayev', 'Üzeyir Hacıbəyov', 'Qara Qarayev', 'Səttar Bəhlulzadə'], 'answer' => 0],
        ['topic' => 'Azərbaycan incəsənəti', 'q' => 'Şuşada yaşayıb yaradan məşhur azərbaycanlı şairə kimdir?', 'options' => ['Xurşidbanu Natəvan', 'Səttar Bəhlulzadə', 'Müslüm Maqomayev', 'Qara Qarayev'], 'answer' => 0],

        ['topic' => 'Azərbaycan təbiəti', 'q' => 'Hirkan meşələrində və Zəngəzurda rast gəlinən nadir iri pişik hansıdır?', 'options' => ['Fars bəbiri', 'Qəhvəyi ayı', 'Qızıl tülkü', 'Vaşaq'], 'answer' => 0],
        ['topic' => 'Azərbaycan təbiəti', 'q' => 'Kürü üçün ən dəyərli Xəzər balıqlarından biri hansıdır?', 'options' => ['Ağ nərə (beluga)', 'Kütüm', 'Qızılbalıq', 'Sardina'], 'answer' => 0],
        ['topic' => 'Azərbaycan təbiəti', 'q' => 'Azərbaycanın dağlıq ərazilərində yaşayan və markalarda təsvir edilən yırtıcı quş hansıdır?', 'options' => ['Qızıl qartal', 'Flaminqo', 'Leylək', 'Qara quzğun'], 'answer' => 0],
        ['topic' => 'Azərbaycan təbiəti', 'q' => 'Şirvan Milli Parkı hansı heyvanın əsas yaşayış yeridir?', 'options' => ['Ceyranın', 'Qızıl qartalın', 'Fars bəbiri', 'Ağ nərənin'], 'answer' => 0],
        ['topic' => 'Azərbaycan təbiəti', 'q' => 'Naxçıvanda yaşayan yabanı dağ qoçu növü hansıdır?', 'options' => ['Muflon', 'Maral', 'Dağ keçisi', 'Qaban'], 'answer' => 0],
    ];
}

/** Sifarişçinin otağına əlavə etdiyi suallar da oyun dəstəsinə daxil olur. */
function sky_live_all_questions(array $room = []): array {
    $all = sky_live_questions();
    $custom = $room['custom_questions'] ?? [];
    if (!is_array($custom)) return $all;
    foreach ($custom as $c) {
        if (!is_array($c)) continue;
        $q = sky_live_clean($c['q'] ?? '', 240);
        $rawOptions = $c['options'] ?? [];
        if ($q === '' || !is_array($rawOptions) || count($rawOptions) !== 4) continue;
        $options = [];
        foreach ($rawOptions as $option) {
            $option = sky_live_clean($option, 120);
            if ($option === '') { $options = []; break; }
            $options[] = $option;
        }
        if (count($options) !== 4) continue;
        $answer = (int) ($c['answer'] ?? 0);
        if ($answer < 0 || $answer > 3) $answer = 0;
        $all[] = [
            'topic' => 'Öz sualın',
            'q' => $q,
            'options' => $options,
            'answer' => $answer,
            'custom' => true,
        ];
    }
    return $all;
}

function sky_live_question_count(array $room = []): int {
    return count(sky_live_all_questions($room));
}

/** Ekranda göstərilən 4 variant — daxili suallarda indeksə görə fırlanır. */
function sky_live_question(int $index, array $room = []): ?array {
    $all = sky_live_all_questions($room);
    if ($index < 0 || $index >= count($all)) return null;
    $item = $all[$index];
    if (!empty($item['custom'])) {
        return [
            'index' => $index,
            'total' => count($all),
            'topic' => 'Öz sualın',
            'q' => $item['q'],
            'options' => $item['options'],
            'correct' => (int) $item['answer'],
        ];
    }
    $shift = $index % 4;
    $options = [];
    foreach ($item['options'] as $j => $option) {
        $options[($j - $shift + 4) % 4] = $option;
    }
    ksort($options);
    return [
        'index' => $index,
        'total' => count($all),
        'topic' => $item['topic'],
        'q' => $item['q'],
        'options' => array_values($options),
        'correct' => ((int) $item['answer'] - $shift + 4) % 4,
    ];
}

function sky_live_new_code(array $data): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    } while (isset($data['rooms'][$code]));
    return $code;
}

function sky_live_room(array &$data, string $code): ?array {
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9]{6}$/', $code)) return null;
    return isset($data['rooms'][$code]) && is_array($data['rooms'][$code]) ? $data['rooms'][$code] : null;
}

/** @return array{top:array,me:array|null} */
function sky_live_board(array $room, string $token = ''): array {
    $rows = [];
    foreach ($room['participants'] ?? [] as $key => $p) {
        if (!is_array($p)) continue;
        $rows[] = [
            'token' => (string) $key,
            'name' => sky_live_clean($p['name'] ?? 'Oyunçu', 24),
            'score' => max(0, (int) ($p['score'] ?? 0)),
            'correct' => max(0, (int) ($p['correct'] ?? 0)),
        ];
    }
    usort($rows, static function (array $a, array $b): int {
        if ($a['score'] === $b['score']) {
            if ($a['correct'] === $b['correct']) return strcmp($a['name'], $b['name']);
            return $b['correct'] <=> $a['correct'];
        }
        return $b['score'] <=> $a['score'];
    });

    $top = [];
    foreach (array_slice($rows, 0, 10) as $i => $row) {
        unset($row['token']);
        $row['rank'] = $i + 1;
        $row['is_me'] = $token !== '' && hash_equals((string) ($rows[$i]['token'] ?? ''), $token);
        $top[] = $row;
    }

    $me = null;
    if ($token !== '') {
        foreach ($rows as $i => $row) {
            if (hash_equals($row['token'], $token)) {
                unset($row['token']);
                $row['rank'] = $i + 1;
                $me = $row;
                break;
            }
        }
    }
    return ['top' => $top, 'me' => $me];
}

/** Ziyarətçiyə göndərilən vəziyyət — şəxsi məlumatlar və düz cavab yoxdur. */
function sky_live_public(array $room, string $token = ''): array {
    $status = (string) ($room['status'] ?? 'idle');
    $index = max(0, (int) ($room['index'] ?? 0));
    $question = null;
    if ($status === 'live') {
        $q = sky_live_question($index, $room);
        if ($q !== null) unset($q['correct']);
        $question = $q;
    }
    $mine = ($token !== '' && isset($room['participants'][$token]) && is_array($room['participants'][$token]))
        ? $room['participants'][$token] : null;

    return [
        'code' => (string) ($room['code'] ?? ''),
        'title' => sky_live_clean($room['title'] ?? 'Canlı Viktorina', 60),
        'status' => $status,
        'index' => $index,
        'total' => sky_live_question_count($room),
        'question' => $question,
        'platforms' => $room['platforms'] ?? ['instagram' => '', 'youtube' => '', 'tiktok' => ''],
        'promo' => $status === 'finished' ? sky_live_clean($room['promo'] ?? '', 24) : '',
        'count' => count($room['participants'] ?? []),
        'answers' => isset($room['participants']) && is_array($room['participants'])
            ? array_sum(array_map(static function ($p): int {
                return is_array($p) ? count($p['answers'] ?? []) : 0;
            }, $room['participants'])) : 0,
        'me' => $mine === null ? null : [
            'name' => sky_live_clean($mine['name'] ?? '', 24),
            'score' => max(0, (int) ($mine['score'] ?? 0)),
            'correct' => max(0, (int) ($mine['correct'] ?? 0)),
            'answered' => is_array($mine['answers'] ?? null) && array_key_exists($index, $mine['answers']),
            'contact_saved' => !empty($mine['contact_at']),
        ],
        'board' => sky_live_board($room, $token),
        'updated_at' => (string) ($room['updated_at'] ?? ''),
    ];
}

function sky_live_err(int $status, string $error): array {
    return [$status, ['ok' => false, 'error' => $error]];
}

/**
 * Biznes qatının yeganə giriş nöqtəsi.
 * $ctx: post (bool), host_id (int), csrf_ok (bool), base_url (string)
 * @return array{0:int,1:array}
 */
function sky_live_handle(string $action, array $body, array $ctx): array {
    $post = !empty($ctx['post']);
    $hostId = (int) ($ctx['host_id'] ?? 0);
    $base = rtrim((string) ($ctx['base_url'] ?? ''), '/');
    $code = strtoupper(trim((string) ($body['room'] ?? '')));
    $token = (string) ($body['token'] ?? '');

    if ($action === 'state') {
        $data = sky_live_load();
        $room = sky_live_room($data, $code);
        if ($room === null) return sky_live_err(404, 'room_not_found');
        return [200, ['ok' => true, 'room' => sky_live_public($room, $token)]];
    }

    if ($action === 'list') {
        if (!$hostId) return sky_live_err(401, 'login_required');
        $data = sky_live_load();
        $rooms = [];
        foreach ($data['rooms'] as $row) {
            if (!is_array($row) || (int) ($row['owner_id'] ?? 0) !== $hostId) continue;
            $rooms[] = [
                'code' => (string) $row['code'],
                'title' => sky_live_clean($row['title'] ?? '', 60),
                'status' => (string) ($row['status'] ?? 'idle'),
                'count' => count($row['participants'] ?? []),
                'created_at' => (string) ($row['created_at'] ?? ''),
            ];
        }
        usort($rooms, static fn(array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
        return [200, ['ok' => true, 'rooms' => array_slice($rooms, 0, 20)]];
    }

    if ($action === 'create') {
        if (!$post) return sky_live_err(405, 'method');
        if (!$hostId) return sky_live_err(401, 'login_required');
        if (empty($ctx['csrf_ok'])) return sky_live_err(403, 'csrf');

        $title = sky_live_clean($body['title'] ?? '', 60);
        if ($title === '') $title = 'Canlı Viktorina';
        $data = sky_live_load();
        $code = sky_live_new_code($data);
        $room = [
            'code' => $code,
            'owner_id' => $hostId,
            'title' => $title,
            'platforms' => [
                'instagram' => sky_live_platform_url($body['instagram'] ?? ''),
                'youtube' => sky_live_platform_url($body['youtube'] ?? ''),
                'tiktok' => sky_live_platform_url($body['tiktok'] ?? ''),
            ],
            'promo' => sky_live_clean($body['promo'] ?? '', 24),
            'status' => 'idle',
            'index' => 0,
            'participants' => [],
            'custom_questions' => [],
            'created_at' => date('c'),
            'started_at' => '',
            'updated_at' => date('c'),
        ];
        $data['rooms'][$code] = $room;
        if (!sky_live_save($data)) return sky_live_err(500, 'storage');
        return [200, [
            'ok' => true,
            'code' => $code,
            'join_url' => $base . '/modules/games/live.php?room=' . $code,
            'host_url' => $base . '/modules/games/live.php?room=' . $code . '&host=1',
            'room' => sky_live_public($room),
        ]];
    }

    $data = sky_live_load();
    $room = sky_live_room($data, $code);
    if ($room === null) return sky_live_err(404, 'room_not_found');

    if ($action === 'join') {
        if (!$post) return sky_live_err(405, 'method');
        $name = sky_live_clean($body['name'] ?? '', 24);
        if (mb_strlen($name, 'UTF-8') < 2) return sky_live_err(422, 'name_required');
        $phone = sky_phone_normalize(trim((string) ($body['phone'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return sky_live_err(422, 'email_invalid');
        $consent = !empty($body['consent']);
        if (($phone !== '' || $email !== '') && !$consent) return sky_live_err(422, 'consent_required');

        $token = bin2hex(random_bytes(16));
        if (!is_array($room['participants'] ?? null)) $room['participants'] = [];
        if (count($room['participants']) >= SKY_LIVE_MAX_PARTICIPANTS) return sky_live_err(429, 'room_full');
        $room['participants'][$token] = [
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'consent' => $consent,
            'score' => 0,
            'correct' => 0,
            'answers' => [],
            'joined_at' => date('c'),
        ];
        $room['updated_at'] = date('c');
        $data['rooms'][$code] = $room;
        if (!sky_live_save($data)) return sky_live_err(500, 'storage');
        return [200, ['ok' => true, 'token' => $token, 'room' => sky_live_public($room, $token)]];
    }

    if ($action === 'answer') {
        if (!$post) return sky_live_err(405, 'method');
        if ($token === '' || !isset($room['participants'][$token]) || !is_array($room['participants'][$token])) {
            return sky_live_err(401, 'join_required');
        }
        if (($room['status'] ?? '') !== 'live') return sky_live_err(409, 'not_live');
        $index = (int) ($body['index'] ?? -1);
        $choice = (int) ($body['choice'] ?? -1);
        if ($index !== (int) ($room['index'] ?? 0)) return sky_live_err(409, 'wrong_question');
        if ($choice < 0 || $choice > 3) return sky_live_err(422, 'choice_invalid');
        $answers = $room['participants'][$token]['answers'] ?? [];
        if (!is_array($answers)) $answers = [];
        if (isset($answers[$index])) return sky_live_err(409, 'already_answered');

        $q = sky_live_question($index, $room);
        if ($q === null) return sky_live_err(409, 'not_live');
        $correct = $choice === (int) $q['correct'];
        $answers[$index] = $choice;
        $room['participants'][$token]['answers'] = $answers;
        if ($correct) {
            $room['participants'][$token]['score'] = (int) ($room['participants'][$token]['score'] ?? 0) + 4;
            $room['participants'][$token]['correct'] = (int) ($room['participants'][$token]['correct'] ?? 0) + 1;
        }
        $room['updated_at'] = date('c');
        $data['rooms'][$code] = $room;
        if (!sky_live_save($data)) return sky_live_err(500, 'storage');
        return [200, [
            'ok' => true,
            'correct' => $correct,
            'answer' => $q['options'][(int) $q['correct']],
            'room' => sky_live_public($room, $token),
        ]];
    }

    // Qalib hədiyyəsini almaq üçün əlaqə — yalnız oyun bitdikdən sonra.
    if ($action === 'contact') {
        if (!$post) return sky_live_err(405, 'method');
        if ($token === '' || !isset($room['participants'][$token]) || !is_array($room['participants'][$token])) {
            return sky_live_err(401, 'join_required');
        }
        if (($room['status'] ?? '') !== 'finished') return sky_live_err(409, 'not_finished');
        $phone = sky_phone_normalize(trim((string) ($body['phone'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        if ($phone === '' && $email === '') return sky_live_err(422, 'contact_required');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return sky_live_err(422, 'email_invalid');
        if (empty($body['consent'])) return sky_live_err(422, 'consent_required');
        $room['participants'][$token]['phone'] = $phone;
        $room['participants'][$token]['email'] = $email;
        $room['participants'][$token]['consent'] = true;
        $room['participants'][$token]['contact_at'] = date('c');
        $room['updated_at'] = date('c');
        $data['rooms'][$code] = $room;
        if (!sky_live_save($data)) return sky_live_err(500, 'storage');
        return [200, ['ok' => true, 'room' => sky_live_public($room, $token)]];
    }

    // Aparıcı əməliyyatları: giriş + CSRF + otaq sahibi
    if (in_array($action, ['start', 'next', 'finish', 'questions', 'add-question'], true)) {
        if (!$post) return sky_live_err(405, 'method');
        if (!$hostId) return sky_live_err(401, 'login_required');
        if (empty($ctx['csrf_ok'])) return sky_live_err(403, 'csrf');
        if ((int) ($room['owner_id'] ?? 0) !== $hostId) return sky_live_err(403, 'not_owner');

        if ($action === 'questions') {
            $custom = [];
            foreach (($room['custom_questions'] ?? []) as $c) {
                if (!is_array($c)) continue;
                $custom[] = [
                    'q' => sky_live_clean($c['q'] ?? '', 240),
                    'options' => array_values(array_map(static function ($o): string {
                        return sky_live_clean($o, 120);
                    }, is_array($c['options'] ?? null) ? $c['options'] : [])),
                    'answer' => (int) ($c['answer'] ?? 0),
                ];
            }
            return [200, ['ok' => true, 'custom' => $custom, 'total' => sky_live_question_count($room)]];
        }

        if ($action === 'add-question') {
            if (($room['status'] ?? '') === 'live') return sky_live_err(409, 'game_running');
            if (!is_array($room['custom_questions'] ?? null)) $room['custom_questions'] = [];
            if (count($room['custom_questions']) >= 50) return sky_live_err(429, 'too_many_questions');
            $q = sky_live_clean($body['question'] ?? '', 240);
            $options = [];
            for ($i = 1; $i <= 4; $i++) {
                $options[] = sky_live_clean($body['option' . $i] ?? '', 120);
            }
            $answer = (int) ($body['answer'] ?? 0);
            if ($q === '' || count(array_filter($options, 'strlen')) !== 4) return sky_live_err(422, 'question_invalid');
            if ($answer < 0 || $answer > 3) return sky_live_err(422, 'answer_invalid');
            $room['custom_questions'][] = [
                'q' => $q,
                'options' => $options,
                'answer' => $answer,
            ];
            $room['updated_at'] = date('c');
            $data['rooms'][$code] = $room;
            if (!sky_live_save($data)) return sky_live_err(500, 'storage');
            return [200, ['ok' => true, 'total' => sky_live_question_count($room)]];
        }

        if ($action === 'start') {
            if (($room['status'] ?? '') === 'live') return [200, ['ok' => true, 'room' => sky_live_public($room)]];
            $room['status'] = 'live';
            $room['index'] = 0;
            $room['started_at'] = date('c');
            foreach ($room['participants'] as &$p) {
                if (!is_array($p)) continue;
                $p['score'] = 0;
                $p['correct'] = 0;
                $p['answers'] = [];
            }
            unset($p);
        } elseif ($action === 'next') {
            if (($room['status'] ?? '') !== 'live') return sky_live_err(409, 'not_live');
            $room['index'] = (int) ($room['index'] ?? 0) + 1;
            if ($room['index'] >= sky_live_question_count($room)) {
                $room['index'] = sky_live_question_count($room) - 1;
                $room['status'] = 'finished';
            }
        } else { // finish
            $room['status'] = 'finished';
        }

        $room['updated_at'] = date('c');
        $data['rooms'][$code] = $room;
        if (!sky_live_save($data)) return sky_live_err(500, 'storage');
        return [200, ['ok' => true, 'room' => sky_live_public($room, $token)]];
    }

    return sky_live_err(400, 'unknown_action');
}
