<?php
/**
 * SkyGym — şəxsi nəticə jurnalı.
 * Qeydlər yalnız sahibinə görünür: məşqçi, admin və digər istifadəçilər görə bilməz.
 */

require_once __DIR__ . '/json-store.php';

function fp_store_file(): string
{
    return dirname(__DIR__) . '/data/fitness-progress.json';
}

function fp_photo_dir(): string
{
    return dirname(__DIR__) . '/data/fitness-progress-photos';
}

function fp_key(string $raw): string
{
    return substr(hash('sha256', 'skygym-progress|' . $raw), 0, 32);
}

/**
 * Cari istifadəçinin şəxsi açarı.
 * Üstünlük: SkyGym üzv kodu (cookie) → sayt hesabı → qonaq (boş).
 */
function fp_identity(): array
{
    $code = (string) ($_COOKIE['skygym_member'] ?? '');
    if ($code !== '' && preg_match('/^SG-[A-Z0-9]{3,16}$/', $code)) {
        return ['key' => fp_key('member:' . $code), 'code' => $code, 'type' => 'member'];
    }
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $uid = (string) ($_SESSION['user_id'] ?? '');
        if ($uid !== '' && $uid !== '0') {
            return ['key' => fp_key('user:' . $uid), 'code' => '', 'type' => 'user'];
        }
    }
    return ['key' => '', 'code' => '', 'type' => 'guest'];
}

function fp_all(): array
{
    $raw = @file_get_contents(fp_store_file());
    if ($raw === false || $raw === '') {
        return [];
    }
    $j = json_decode($raw, true);
    return (is_array($j) && isset($j['entries']) && is_array($j['entries'])) ? $j['entries'] : [];
}

function fp_save_all(array $entries): bool
{
    return sky_json_write(fp_store_file(), ['entries' => array_values($entries)]);
}

/** Sahibin qeydləri — tarixə görə artan sıra (köhnə → yeni). */
function fp_entries(string $key): array
{
    if ($key === '') {
        return [];
    }
    $out = [];
    foreach (fp_all() as $e) {
        if (($e['owner'] ?? '') === $key) {
            $out[] = $e;
        }
    }
    usort($out, static function ($a, $b) {
        return strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''))
            ?: strcmp((string) ($a['at'] ?? ''), (string) ($b['at'] ?? ''));
    });
    return $out;
}

/* ───────────── Şəkil emalı ───────────── */

function fp_data_url_to_bin(string $dataUrl): ?array
{
    if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $dataUrl, $m)) {
        return null;
    }
    $comma = strpos($dataUrl, ',');
    if ($comma === false) {
        return null;
    }
    $bin = base64_decode(substr($dataUrl, $comma + 1), true);
    if ($bin === false || strlen($bin) < 200) {
        return null;
    }
    if (strlen($bin) > 12 * 1024 * 1024) {
        return null;
    }
    $mime = strtolower($m[1]) === 'jpg' ? 'image/jpeg' : 'image/' . strtolower($m[1]);
    return ['bin' => $bin, 'mime' => $mime];
}

/** Şəkli kiçildir, EXIF-i silir və JPEG kimi saxlayır. */
function fp_store_image(array $image): ?array
{
    $dir = fp_photo_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }
    $img = @imagecreatefromstring($image['bin']);
    if (!$img) {
        return null;
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $maxW = 1000;
    $maxH = 1400;
    $scale = min(1, $maxW / max(1, $w), $maxH / max(1, $h));

    if ($scale < 1) {
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }

    $file = bin2hex(random_bytes(10)) . '.jpg';
    $ok = imagejpeg($img, $dir . '/' . $file, 84);
    imagedestroy($img);

    if (!$ok) {
        return null;
    }
    return ['file' => $file, 'mime' => 'image/jpeg'];
}

/* ───────────── Qeyd əlavə et / sil ───────────── */

function fp_add_entry(string $key, array $in, ?array $image): array
{
    $weight = (float) str_replace(',', '.', (string) ($in['weight'] ?? ''));
    $height = (float) str_replace(',', '.', (string) ($in['height'] ?? ''));
    $age    = (int) ($in['age'] ?? 0);
    $date   = (string) ($in['date'] ?? date('Y-m-d'));
    $note   = mb_substr(trim((string) ($in['note'] ?? '')), 0, 160);

    if ($weight < 25 || $weight > 350 || $height < 90 || $height > 250 || $age < 10 || $age > 100) {
        return ['error' => 'fields'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d');
    }
    if ($date > date('Y-m-d')) {
        $date = date('Y-m-d');
    }
    if ($image === null) {
        return ['error' => 'image'];
    }
    $stored = fp_store_image($image);
    if ($stored === null) {
        return ['error' => 'image'];
    }

    $entry = [
        'id'     => bin2hex(random_bytes(6)),
        'owner'  => $key,
        'at'     => date('c'),
        'date'   => $date,
        'weight' => round($weight, 1),
        'height' => (int) round($height),
        'age'    => $age,
        'note'   => $note,
        'file'   => $stored['file'],
        'mime'   => $stored['mime'],
    ];

    $all = fp_all();
    $all[] = $entry;
    if (!fp_save_all($all)) {
        @unlink(fp_photo_dir() . '/' . $stored['file']);
        return ['error' => 'save'];
    }
    return ['entry' => $entry];
}

function fp_delete_entry(string $key, string $id): bool
{
    $all = fp_all();
    $keep = [];
    $removed = null;
    foreach ($all as $e) {
        if (($e['id'] ?? '') === $id && ($e['owner'] ?? '') === $key) {
            $removed = $e;
            continue;
        }
        $keep[] = $e;
    }
    if ($removed === null) {
        return false;
    }
    if (!fp_save_all($keep)) {
        return false;
    }
    $file = (string) ($removed['file'] ?? '');
    if ($file !== '' && preg_match('/^[a-f0-9]{8,}\.jpg$/', $file)) {
        @unlink(fp_photo_dir() . '/' . $file);
    }
    return true;
}

function fp_find_entry(string $file): ?array
{
    foreach (fp_all() as $e) {
        if (($e['file'] ?? '') === $file) {
            return $e;
        }
    }
    return null;
}

/* ───────────── Dil mətnləri ───────────── */

function fp_text(string $lang): array
{
    $months = [
        'az' => [1 => 'Yanvar', 'Fevral', 'Mart', 'Aprel', 'May', 'İyun', 'İyul', 'Avqust', 'Sentyabr', 'Oktyabr', 'Noyabr', 'Dekabr'],
        'en' => [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'ru' => [1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
        'tr' => [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
    ];

    $t = [
        'az' => [
            'title'      => 'Nəticəni izlə',
            'sub'        => 'Şəklini çək, çəkini qeyd et və ay-ay nəticəni izlə. Bütün qeydlər yalnız sənə görünür.',
            'privacy'    => 'Bu jurnal şəxsidir — şəkillərini yalnız sən görürsən. Məşqçi və digər istifadəçilər bu qeydlərə çıxış edə bilmir.',
            'guest_title'=> 'Şəxsi nəticə jurnalı',
            'guest_note' => 'Nəticələrini görmək üçün əvvəlcə üzv qeydiyyatından keç. Qeydlər yalnız sənə görünəcək.',
            'join_btn'   => 'Üzv ol',
            'login_btn'  => 'Hesaba daxil ol',
            'form_title' => 'Yeni qeyd',
            'cam_open'   => 'Kameranı aç',
            'cam_shot'   => 'Şəkil çək',
            'cam_stop'   => 'Kameranı bağla',
            'file_pick'  => 'Qalereyadan seç',
            'cam_hint'   => 'Kamera açılmırsa, qalereyadan şəkil seçə bilərsən.',
            'photo_lbl'  => 'Şəkil',
            'f_weight'   => 'Çəki (kq)',
            'f_height'   => 'Boy (sm)',
            'f_age'      => 'Yaş',
            'f_date'     => 'Tarix',
            'f_note'     => 'Qeyd (istəyə bağlı)',
            'save'       => 'Yadda saxla',
            'saved'      => 'Yadda saxlanıldı',
            'saving'     => 'Yadda saxlanılır…',
            'photo_req'  => 'Əvvəlcə şəkil əlavə et.',
            'empty'      => 'Hələ qeyd yoxdur. İlk şəklini çək və başla!',
            'st_start'   => 'Başlanğıc',
            'st_now'     => 'İndi',
            'st_total'   => 'Dəyişim',
            'entries'    => 'qeyd',
            'all'        => 'Hamısı',
            'ai_title'   => 'AI məşqçi məsləhəti',
            'ai_disclaim'=> 'Avtomatik hesablanmış məsləhətdir — tibbi diaqnoz deyil.',
            'del'        => 'Sil',
            'del_confirm'=> 'Bu qeydi silmək istəyirsən?',
            'kg'         => 'kq',
            'cm'         => 'sm',
            'years'      => 'yaş',
            'bmi'        => 'BMI',
            'err_image'  => 'Şəkil qəbul edilmədi. Yenidən cəhd et.',
            'err_fields' => 'Çəki, boy və yaş düzgün deyil.',
            'err_save'   => 'Yadda saxlamaq alınmadı. Yenidən cəhd et.',
            'err_auth'   => 'Bu bölmə üçün üzv qeydiyyatı lazımdır.',
            'err_csrf'   => 'Səhifəni yenilə və yenidən cəhd et.',
            'cam_err'    => 'Kameraya giriş alınmadı — qalereyadan istifadə et.',
            'months'     => $months['az'],
            'adv' => [
                'low'     => 'BMI {bmi} — çəkin normadan aşağıdır. Hədəf: təxminən {diff} kq artırmaq.',
                'normal'  => 'BMI {bmi} — sağlam aralıqdasan. İndi məqsəd əzələni qoruyub yağ faizini azaltmaqdır.',
                'over'    => 'BMI {bmi} — artıq çəki var. Sağlam həddə çatmaq üçün təxminən {diff} kq azaltmaq lazımdır.',
                'high'    => 'BMI {bmi} — yüksək göstəricidir. İdmana başlamazdan əvvəl həkim müayinəsi məsləhətdir.',
                'first'   => 'Bu ilk qeydindir: başlanğıc çəki {w} kq. Növbəti ölçməni 7–10 gün sonra et.',
                'down_ok' => 'Son qeyddən bəri −{d} kq ({per} kq/həftə). Bu təhlükəsiz tempdir — belə davam et.',
                'down_fast'=> 'Son qeyddən bəri −{d} kq ({per} kq/həftə). Bu çox sürətlidir — kalori kəsirini azalt və əzələni qoru.',
                'up_ok'   => 'Son qeyddən bəri +{d} kq ({per} kq/həftə). Əzələ artımı üçün normal tempdir.',
                'up_fast' => 'Son qeyddən bəri +{d} kq ({per} kq/həftə). Sürətli artımdır — porsiyaları və şəkərli içkiləri nəzərdən keçir.',
                'same'    => 'Çəki demək olar ki, dəyişməyib. 10–14 gündən sonra təkrar ölç.',
                'step1'   => 'Zülal: gündə təxminən {p} q (1.6 q/kq)',
                'step2'   => 'Su: gündə təxminən {water} l',
                'step3'   => 'Aktivlik: 7 000–9 000 addım + həftədə 3 güc məşqi',
            ],
        ],
        'en' => [
            'title'      => 'Track your results',
            'sub'        => 'Take a photo, log your weight and follow your progress month by month. Every entry is visible only to you.',
            'privacy'    => 'This journal is private — only you can see your photos. The coach and other users cannot access these entries.',
            'guest_title'=> 'Private progress journal',
            'guest_note' => 'Register as a member to see your results. Entries will be visible only to you.',
            'join_btn'   => 'Become a member',
            'login_btn'  => 'Log in',
            'form_title' => 'New entry',
            'cam_open'   => 'Open camera',
            'cam_shot'   => 'Take photo',
            'cam_stop'   => 'Close camera',
            'file_pick'  => 'Choose from gallery',
            'cam_hint'   => 'If the camera does not open, pick a photo from the gallery.',
            'photo_lbl'  => 'Photo',
            'f_weight'   => 'Weight (kg)',
            'f_height'   => 'Height (cm)',
            'f_age'      => 'Age',
            'f_date'     => 'Date',
            'f_note'     => 'Note (optional)',
            'save'       => 'Save',
            'saved'      => 'Saved',
            'saving'     => 'Saving…',
            'photo_req'  => 'Add a photo first.',
            'empty'      => 'No entries yet. Take your first photo and start!',
            'st_start'   => 'Start',
            'st_now'     => 'Now',
            'st_total'   => 'Change',
            'entries'    => 'entries',
            'all'        => 'All',
            'ai_title'   => 'AI coach advice',
            'ai_disclaim'=> 'Automatically calculated advice — not a medical diagnosis.',
            'del'        => 'Delete',
            'del_confirm'=> 'Delete this entry?',
            'kg'         => 'kg',
            'cm'         => 'cm',
            'years'      => 'years',
            'bmi'        => 'BMI',
            'err_image'  => 'The photo was not accepted. Try again.',
            'err_fields' => 'Weight, height or age is invalid.',
            'err_save'   => 'Could not save. Try again.',
            'err_auth'   => 'Membership is required for this section.',
            'err_csrf'   => 'Refresh the page and try again.',
            'cam_err'    => 'Camera access failed — use the gallery instead.',
            'months'     => $months['en'],
            'adv' => [
                'low'     => 'BMI {bmi} — your weight is below the normal range. Goal: gain about {diff} kg.',
                'normal'  => 'BMI {bmi} — you are in the healthy range. Focus on keeping muscle and lowering body fat.',
                'over'    => 'BMI {bmi} — overweight. Losing about {diff} kg would bring you into the healthy range.',
                'high'    => 'BMI {bmi} is high. A medical check-up is recommended before intense training.',
                'first'   => 'This is your first entry: starting weight {w} kg. Take the next measurement in 7–10 days.',
                'down_ok' => '−{d} kg since the last entry ({per} kg/week). That is a safe pace — keep it up.',
                'down_fast'=> '−{d} kg since the last entry ({per} kg/week). That is too fast — reduce the calorie deficit and protect muscle.',
                'up_ok'   => '+{d} kg since the last entry ({per} kg/week). A normal pace for muscle gain.',
                'up_fast' => '+{d} kg since the last entry ({per} kg/week). That is fast — review portions and sugary drinks.',
                'same'    => 'Your weight barely changed. Measure again in 10–14 days.',
                'step1'   => 'Protein: about {p} g per day (1.6 g/kg)',
                'step2'   => 'Water: about {water} l per day',
                'step3'   => 'Activity: 7,000–9,000 steps + 3 strength sessions per week',
            ],
        ],
        'ru' => [
            'title'      => 'Следи за результатом',
            'sub'        => 'Сделайте фото, запишите вес и следите за прогрессом по месяцам. Все записи видите только вы.',
            'privacy'    => 'Этот журнал приватный — фотографии видите только вы. Тренер и другие пользователи не имеют доступа.',
            'guest_title'=> 'Приватный журнал прогресса',
            'guest_note' => 'Чтобы видеть результаты, сначала зарегистрируйтесь как участник. Записи будут видны только вам.',
            'join_btn'   => 'Стать участником',
            'login_btn'  => 'Войти',
            'form_title' => 'Новая запись',
            'cam_open'   => 'Включить камеру',
            'cam_shot'   => 'Сделать фото',
            'cam_stop'   => 'Закрыть камеру',
            'file_pick'  => 'Выбрать из галереи',
            'cam_hint'   => 'Если камера не открывается, выберите фото из галереи.',
            'photo_lbl'  => 'Фото',
            'f_weight'   => 'Вес (кг)',
            'f_height'   => 'Рост (см)',
            'f_age'      => 'Возраст',
            'f_date'     => 'Дата',
            'f_note'     => 'Заметка (необязательно)',
            'save'       => 'Сохранить',
            'saved'      => 'Сохранено',
            'saving'     => 'Сохранение…',
            'photo_req'  => 'Сначала добавьте фото.',
            'empty'      => 'Записей пока нет. Сделайте первое фото!',
            'st_start'   => 'Старт',
            'st_now'     => 'Сейчас',
            'st_total'   => 'Изменение',
            'entries'    => 'записей',
            'all'        => 'Все',
            'ai_title'   => 'Совет AI-тренера',
            'ai_disclaim'=> 'Совет рассчитан автоматически — это не медицинский диагноз.',
            'del'        => 'Удалить',
            'del_confirm'=> 'Удалить эту запись?',
            'kg'         => 'кг',
            'cm'         => 'см',
            'years'      => 'лет',
            'bmi'        => 'ИМТ',
            'err_image'  => 'Фото не принято. Попробуйте снова.',
            'err_fields' => 'Вес, рост или возраст указаны неверно.',
            'err_save'   => 'Не удалось сохранить. Попробуйте снова.',
            'err_auth'   => 'Для этого раздела нужна регистрация участника.',
            'err_csrf'   => 'Обновите страницу и попробуйте снова.',
            'cam_err'    => 'Нет доступа к камере — используйте галерею.',
            'months'     => $months['ru'],
            'adv' => [
                'low'     => 'ИМТ {bmi} — вес ниже нормы. Цель: набрать около {diff} кг.',
                'normal'  => 'ИМТ {bmi} — вы в здоровом диапазоне. Сохраняйте мышцы и снижайте процент жира.',
                'over'    => 'ИМТ {bmi} — есть лишний вес. Чтобы войти в норму, нужно сбросить около {diff} кг.',
                'high'    => 'ИМТ {bmi} высокий. Перед интенсивными тренировками рекомендуем обследование у врача.',
                'first'   => 'Это первая запись: стартовый вес {w} кг. Повторите измерение через 7–10 дней.',
                'down_ok' => '−{d} кг с прошлой записи ({per} кг/нед). Это безопасный темп — продолжайте.',
                'down_fast'=> '−{d} кг с прошлой записи ({per} кг/нед). Слишком быстро — уменьшите дефицит калорий и сохраните мышцы.',
                'up_ok'   => '+{d} кг с прошлой записи ({per} кг/нед). Нормальный темп для роста мышц.',
                'up_fast' => '+{d} кг с прошлой записи ({per} кг/нед). Быстрый рост — проверьте порции и сладкие напитки.',
                'same'    => 'Вес почти не изменился. Измерьте снова через 10–14 дней.',
                'step1'   => 'Белок: около {p} г в день (1.6 г/кг)',
                'step2'   => 'Вода: около {water} л в день',
                'step3'   => 'Активность: 7 000–9 000 шагов + 3 силовые тренировки в неделю',
            ],
        ],
        'tr' => [
            'title'      => 'Sonucunu izle',
            'sub'        => 'Fotoğraf çek, kilonu kaydet ve ay ay sonucunu izle. Tüm kayıtlar yalnızca sana görünür.',
            'privacy'    => 'Bu günlük kişiseldir — fotoğraflarını yalnızca sen görürsün. Antrenör ve diğer kullanıcılar bu kayıtlara erişemez.',
            'guest_title'=> 'Kişisel sonuç günlüğü',
            'guest_note' => 'Sonuçlarını görmek için önce üye kaydı yap. Kayıtlar yalnızca sana görünecek.',
            'join_btn'   => 'Üye ol',
            'login_btn'  => 'Hesaba giriş yap',
            'form_title' => 'Yeni kayıt',
            'cam_open'   => 'Kamerayı aç',
            'cam_shot'   => 'Fotoğraf çek',
            'cam_stop'   => 'Kamerayı kapat',
            'file_pick'  => 'Galeriden seç',
            'cam_hint'   => 'Kamera açılmazsa galeriden fotoğraf seçebilirsin.',
            'photo_lbl'  => 'Fotoğraf',
            'f_weight'   => 'Kilo (kg)',
            'f_height'   => 'Boy (cm)',
            'f_age'      => 'Yaş',
            'f_date'     => 'Tarih',
            'f_note'     => 'Not (isteğe bağlı)',
            'save'       => 'Kaydet',
            'saved'      => 'Kaydedildi',
            'saving'     => 'Kaydediliyor…',
            'photo_req'  => 'Önce fotoğraf ekle.',
            'empty'      => 'Henüz kayıt yok. İlk fotoğrafını çek ve başla!',
            'st_start'   => 'Başlangıç',
            'st_now'     => 'Şimdi',
            'st_total'   => 'Değişim',
            'entries'    => 'kayıt',
            'all'        => 'Hepsi',
            'ai_title'   => 'AI antrenör tavsiyesi',
            'ai_disclaim'=> 'Otomatik hesaplanmış tavsiyedir — tıbbi teşhis değildir.',
            'del'        => 'Sil',
            'del_confirm'=> 'Bu kayıt silinsin mi?',
            'kg'         => 'kg',
            'cm'         => 'cm',
            'years'      => 'yaş',
            'bmi'        => 'BMI',
            'err_image'  => 'Fotoğraf kabul edilmedi. Tekrar dene.',
            'err_fields' => 'Kilo, boy veya yaş geçersiz.',
            'err_save'   => 'Kaydedilemedi. Tekrar dene.',
            'err_auth'   => 'Bu bölüm için üye kaydı gerekiyor.',
            'err_csrf'   => 'Sayfayı yenile ve tekrar dene.',
            'cam_err'    => 'Kameraya erişilemedi — galeriyi kullan.',
            'months'     => $months['tr'],
            'adv' => [
                'low'     => 'BMI {bmi} — kilon normal aralığın altında. Hedef: yaklaşık {diff} kg almak.',
                'normal'  => 'BMI {bmi} — sağlıklı aralıktasın. Şimdi hedef kası koruyup yağ oranını azaltmak.',
                'over'    => 'BMI {bmi} — fazla kilo var. Sağlıklı aralığa girmek için yaklaşık {diff} kg vermelisin.',
                'high'    => 'BMI {bmi} yüksek. Yoğun antrenmandan önce doktor kontrolü önerilir.',
                'first'   => 'Bu ilk kaydın: başlangıç kilosu {w} kg. Sonraki ölçümü 7–10 gün sonra yap.',
                'down_ok' => 'Son kayıttan beri −{d} kg ({per} kg/hafta). Bu güvenli bir hız — devam et.',
                'down_fast'=> 'Son kayıttan beri −{d} kg ({per} kg/hafta). Çok hızlı — kalori açığını azalt ve kası koru.',
                'up_ok'   => 'Son kayıttan beri +{d} kg ({per} kg/hafta). Kas artışı için normal hız.',
                'up_fast' => 'Son kayıttan beri +{d} kg ({per} kg/hafta). Hızlı artış — porsiyonları ve şekerli içecekleri gözden geçir.',
                'same'    => 'Kilo neredeyse değişmedi. 10–14 gün sonra tekrar ölç.',
                'step1'   => 'Protein: günde yaklaşık {p} g (1.6 g/kg)',
                'step2'   => 'Su: günde yaklaşık {water} l',
                'step3'   => 'Aktivite: 7.000–9.000 adım + haftada 3 güç antrenmanı',
            ],
        ],
    ];

    return $t[$lang] ?? $t['az'];
}

/* ───────────── AI məsləhəti ───────────── */

function fp_bmi(float $weight, int $height): float
{
    $m = max(0.5, $height / 100);
    return $weight / ($m * $m);
}

function fp_advice(array $entry, ?array $prev, string $lang): array
{
    $t = fp_text($lang);
    $a = $t['adv'];
    $w = (float) ($entry['weight'] ?? 0);
    $h = (int) ($entry['height'] ?? 0);
    $bmi = fp_bmi($w, $h);
    $bmiS = number_format($bmi, 1, '.', '');

    $status = '';
    $diff = 0.0;
    if ($bmi < 18.5) {
        $diff = max(0.0, round(18.5 * pow($h / 100, 2) - $w, 1));
        $status = str_replace(['{bmi}', '{diff}'], [$bmiS, number_format($diff, 1, '.', '')], $a['low']);
    } elseif ($bmi < 25) {
        $status = str_replace('{bmi}', $bmiS, $a['normal']);
    } elseif ($bmi < 30) {
        $diff = max(0.0, round($w - 24.9 * pow($h / 100, 2), 1));
        $status = str_replace(['{bmi}', '{diff}'], [$bmiS, number_format($diff, 1, '.', '')], $a['over']);
    } else {
        $status = str_replace('{bmi}', $bmiS, $a['high']);
    }

    if ($prev === null) {
        $progress = str_replace('{w}', number_format($w, 1, '.', ''), $a['first']);
    } else {
        $days = max(1, (int) floor((strtotime((string) $entry['date']) - strtotime((string) ($prev['date'] ?? $entry['date']))) / 86400));
        $d = $w - (float) ($prev['weight'] ?? $w);
        $per = $d / $days * 7.0;
        $dS = number_format(abs($d), 1, '.', '');
        $perS = number_format(abs($per), 1, '.', '');

        if (abs($d) < 0.15) {
            $progress = $a['same'];
        } elseif ($d < 0) {
            $template = abs($per) > 1.0 ? $a['down_fast'] : $a['down_ok'];
            $progress = str_replace(['{d}', '{per}'], [$dS, $perS], $template);
        } else {
            $template = abs($per) > 0.75 ? $a['up_fast'] : $a['up_ok'];
            $progress = str_replace(['{d}', '{per}'], [$dS, $perS], $template);
        }
    }

    $protein = (int) round($w * 1.6);
    $water = number_format($w * 0.03, 1, '.', '');
    $steps = [
        str_replace('{p}', (string) $protein, $a['step1']),
        str_replace('{water}', $water, $a['step2']),
        $a['step3'],
    ];

    return [
        'status'     => $status,
        'progress'   => $progress,
        'steps'      => $steps,
        'disclaimer' => $t['ai_disclaim'],
        'bmi'        => $bmi,
    ];
}

/* ───────────── HTML ───────────── */

function fp_date_label(string $date, array $t): string
{
    $ts = strtotime($date . ' 12:00:00');
    if ($ts === false) {
        return $date;
    }
    $m = (int) date('n', $ts);
    return date('j', $ts) . ' ' . ($t['months'][$m] ?? date('m', $ts)) . ' ' . date('Y', $ts);
}

function fp_card_html(array $e, ?array $prev, string $lang): string
{
    $t = fp_text($lang);
    $adv = fp_advice($e, $prev, $lang);
    $id = (string) ($e['id'] ?? '');
    $month = substr((string) ($e['date'] ?? date('Y-m-d')), 0, 7);
    $photo = 'fitness-progress-photo.php?id=' . rawurlencode($id);
    $wS = number_format((float) ($e['weight'] ?? 0), 1, '.', '');
    $bmiS = number_format($adv['bmi'], 1, '.', '');

    $html = '<article class="fp-card" data-month="' . e($month) . '" data-id="' . e($id) . '">';
    $html .= '<a class="fp-shot" href="' . e($photo) . '" target="_blank" rel="noopener">';
    $html .= '<img src="' . e($photo) . '" alt="' . e(fp_date_label((string) ($e['date'] ?? ''), $t)) . '" loading="lazy">';
    $html .= '</a>';
    $html .= '<div class="fp-card-in">';
    $html .= '<div class="fp-card-head"><time datetime="' . e((string) ($e['date'] ?? '')) . '">'
        . e(fp_date_label((string) ($e['date'] ?? ''), $t)) . '</time>'
        . '<span class="fp-weight">' . e($wS . ' ' . $t['kg']) . '</span></div>';
    $html .= '<div class="fp-chiprow">'
        . '<span class="fp-chip">' . e($t['f_height'] . ': ' . (int) ($e['height'] ?? 0) . ' ' . $t['cm']) . '</span>'
        . '<span class="fp-chip">' . e($t['f_age'] . ': ' . (int) ($e['age'] ?? 0)) . '</span>'
        . '<span class="fp-chip">' . e($t['bmi'] . ': ' . $bmiS) . '</span>'
        . '</div>';
    if (($e['note'] ?? '') !== '') {
        $html .= '<p class="fp-note">' . e((string) $e['note']) . '</p>';
    }
    $html .= '<div class="fp-ai">';
    $html .= '<div class="fp-ai-title"><span aria-hidden="true">🤖</span> ' . e($t['ai_title']) . '</div>';
    $html .= '<p class="fp-ai-status">' . e($adv['status']) . '</p>';
    $html .= '<p class="fp-ai-progress">' . e($adv['progress']) . '</p>';
    $html .= '<ul class="fp-ai-steps">';
    foreach ($adv['steps'] as $step) {
        $html .= '<li>' . e($step) . '</li>';
    }
    $html .= '</ul>';
    $html .= '<p class="fp-ai-note">' . e($adv['disclaimer']) . '</p>';
    $html .= '</div>';
    $html .= '<button type="button" class="fp-del" data-id="' . e($id) . '" data-confirm="' . e($t['del_confirm']) . '">'
        . e($t['del']) . '</button>';
    $html .= '</div></article>';

    return $html;
}

function fp_cards_html(array $entries, string $lang): string
{
    if (empty($entries)) {
        return '';
    }
    $prevMap = [];
    $prev = null;
    foreach ($entries as $e) {
        $prevMap[(string) ($e['id'] ?? '')] = $prev;
        $prev = $e;
    }
    $out = '';
    foreach (array_reverse($entries) as $e) {
        $out .= fp_card_html($e, $prevMap[(string) ($e['id'] ?? '')] ?? null, $lang);
    }
    return $out;
}

function fp_stats_html(array $entries, string $lang): string
{
    $t = fp_text($lang);
    if (empty($entries)) {
        return '';
    }
    $first = $entries[0];
    $last = $entries[count($entries) - 1];
    $start = (float) ($first['weight'] ?? 0);
    $now = (float) ($last['weight'] ?? 0);
    $delta = $now - $start;
    $sign = $delta > 0 ? '+' : ($delta < 0 ? '−' : '');
    $class = $delta < 0 ? 'down' : ($delta > 0 ? 'up' : 'flat');

    $out = '<div class="fp-stat"><span>' . e($t['st_start']) . '</span><strong>'
        . e(number_format($start, 1, '.', '') . ' ' . $t['kg']) . '</strong></div>';
    $out .= '<div class="fp-stat"><span>' . e($t['st_now']) . '</span><strong>'
        . e(number_format($now, 1, '.', '') . ' ' . $t['kg']) . '</strong></div>';
    $out .= '<div class="fp-stat ' . $class . '"><span>' . e($t['st_total']) . '</span><strong>'
        . e($sign . number_format(abs($delta), 1, '.', '') . ' ' . $t['kg']) . '</strong></div>';
    $out .= '<div class="fp-stat"><span>' . e($t['entries']) . '</span><strong>' . count($entries) . '</strong></div>';

    return $out;
}

function fp_months_html(array $entries, string $lang): string
{
    $t = fp_text($lang);
    if (empty($entries)) {
        return '';
    }

    $byMonth = [];
    foreach ($entries as $e) {
        $m = substr((string) ($e['date'] ?? ''), 0, 7);
        $byMonth[$m][] = $e;
    }
    krsort($byMonth);

    $out = '<button type="button" class="fp-month active" data-month="all">' . e($t['all']) . '</button>';
    foreach ($byMonth as $m => $list) {
        $from = (float) ($list[0]['weight'] ?? 0);
        $to = (float) ($list[count($list) - 1]['weight'] ?? 0);
        $d = $to - $from;
        $sign = $d > 0 ? '+' : ($d < 0 ? '−' : '');
        $cls = $d < 0 ? 'down' : ($d > 0 ? 'up' : 'flat');
        $name = $t['months'][(int) substr($m, 5, 2)] ?? $m;
        $label = $name . ' ' . substr($m, 0, 4);

        $out .= '<button type="button" class="fp-month" data-month="' . e($m) . '">'
            . '<b>' . e($label) . '</b>'
            . '<span>' . count($list) . ' ' . e($t['entries']) . '</span>'
            . '<i class="' . $cls . '">' . e($sign . number_format(abs($d), 1, '.', '')) . ' ' . e($t['kg']) . '</i>'
            . '</button>';
    }
    return $out;
}
