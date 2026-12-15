<?php
/**
 * Sky EDU — sınaq imtahanları və reytinq anbarı.
 * Suallar serverdə saxlanılır, cavablar yalnız imtahan bitdikdən sonra qaytarılır.
 */

require_once __DIR__ . '/json-store.php';

if (!function_exists('sky_edu_exam_subjects')) {
    function sky_edu_exam_subjects(): array
    {
        return [
            'math' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'x² − 5x + 6 = 0 tənliyinin köklərini tapın.', 'options' => ['1 və 6', '2 və 3', '−2 və −3', '5 və 1'], 'answer' => 1, 'explain' => 'Tənliyi (x − 2)(x − 3) = 0 şəklində ayrılıqda yazmaq olar, buna görə köklər 2 və 3-dür.'],
                    ['q' => '2x + 7 = 19 tənliyindən x-in qiymətini tapın.', 'options' => ['5', '6', '7', '8'], 'answer' => 1, 'explain' => '2x = 19 − 7 = 12, deməli x = 12 : 2 = 6.'],
                    ['q' => 'Uzunluğu 10 sm, eni 6 sm olan düzbucaqlının sahəsi nə qədərdir?', 'options' => ['16 sm²', '32 sm²', '60 sm²', '30 sm²'], 'answer' => 2, 'explain' => 'Düzbucaqlının sahəsi S = a · b = 10 · 6 = 60 sm².'],
                    ['q' => '80 ədədinin 25%-i neçədir?', 'options' => ['15', '20', '25', '40'], 'answer' => 1, 'explain' => '80-in 25%-i 80 · 25 : 100 = 20-dir.'],
                    ['q' => '4, 7, 10, 13, ... ədədi silsiləsinin növbəti həddi hansıdır?', 'options' => ['14', '15', '16', '17'], 'answer' => 2, 'explain' => 'Hər hədd əvvəlkindən 3 vahid böyükdür, ona görə 13 + 3 = 16.'],
                ],
            ],
            'physics' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Beynəlxalq vahidlər sistemində (SI) qüvvənin vahidi hansıdır?', 'options' => ['Coul', 'Nyuton', 'Vatt', 'Paskal'], 'answer' => 1, 'explain' => 'Qüvvə nyutonla (N) ölçülür: 1 N = 1 kq·m/s².'],
                    ['q' => 'Bərabər sürətli hərəkətdə sürətin düsturu hansıdır?', 'options' => ['v = s · t', 'v = s / t', 'v = t / s', 'v = m · g'], 'answer' => 1, 'explain' => 'Sürət getdiyi yolu hərəkət vaxtına bölməklə tapılır: v = s / t.'],
                    ['q' => 'İşığın vakuumda yayılma sürəti təxminən nə qədərdir?', 'options' => ['3·10⁸ m/s', '3·10⁶ m/s', '340 m/s', '1·10⁸ m/s'], 'answer' => 0, 'explain' => 'İşığın vakuumdakı sürəti təxminən 300 000 km/s, yəni 3·10⁸ m/s-dir.'],
                    ['q' => 'Elektrik dövrəsində cərəyan şiddətini hansı cihaz ölçür?', 'options' => ['Voltmetr', 'Ampermetr', 'Ommetr', 'Manometr'], 'answer' => 1, 'explain' => 'Ampermetr dövrəyə ardıcıl qoşulur və cərəyan şiddətini amperlə ölçür.'],
                    ['q' => 'Müqaviməti 10 Ω olan naqildən 2 A cərəyan keçirsə, onun uclarındakı gərginlik neçə voltdur?', 'options' => ['5 V', '12 V', '20 V', '100 V'], 'answer' => 2, 'explain' => 'Om qanununa görə U = I · R = 2 · 10 = 20 V.'],
                ],
            ],
            'chemistry' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Suyun kimyəvi formulu hansıdır?', 'options' => ['H₂O', 'CO₂', 'H₂O₂', 'O₂'], 'answer' => 0, 'explain' => 'Su molekulu iki hidrogen və bir oksigen atomundan ibarətdir: H₂O.'],
                    ['q' => 'Dövri cədvəlin birinci elementinin adı nədir?', 'options' => ['Helium', 'Hidrogen', 'Litium', 'Karbon'], 'answer' => 1, 'explain' => 'Atom nömrəsi 1 olan element hidrogendir (H).'],
                    ['q' => 'H₂SO₄-də kükürdün oksidləşmə dərəcəsi neçədir?', 'options' => ['+2', '+4', '+6', '−2'], 'answer' => 2, 'explain' => '2·(+1) + x + 4·(−2) = 0, buradan x = +6 alınır.'],
                    ['q' => 'CO₂-nin molyar kütləsi nə qədərdir? (C = 12, O = 16)', 'options' => ['28 q/mol', '32 q/mol', '44 q/mol', '56 q/mol'], 'answer' => 2, 'explain' => 'M(CO₂) = 12 + 2·16 = 44 q/mol.'],
                    ['q' => 'Turşu məhlulunun pH göstəricisi hansı aralıqda olur?', 'options' => ['pH = 7', 'pH > 7', 'pH < 7', 'pH = 0'], 'answer' => 2, 'explain' => 'Neytral məhlulda pH = 7, turşu məhlulunda isə pH 7-dən kiçikdir.'],
                ],
            ],
            'biology' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Hüceyrənin əsas enerji "valyutası" hesab olunan maddə hansıdır?', 'options' => ['ATF', 'DNT', 'RNT', 'Qlükoza'], 'answer' => 0, 'explain' => 'ATF (adenozintrifosfat) hüceyrədə enerjinin saxlanması və ötürülməsində əsas rol oynayır.'],
                    ['q' => 'İnsan orqanizmində qanı ürəyə qaytaran damarlar necə adlanır?', 'options' => ['Arteriyalar', 'Venalar', 'Kapilyarlar', 'Aorta'], 'answer' => 1, 'explain' => 'Venalar qanı orqanlardan ürəyə daşıyır, arteriyalar isə ürəkdən orqanlara.'],
                    ['q' => 'Fotosintez zamanı bitkilər havadan hansı qazı udur?', 'options' => ['Oksigen', 'Azot', 'Karbon qazı', 'Hidrogen'], 'answer' => 2, 'explain' => 'Fotosintezdə bitkilər CO₂ (karbon qazı) və suyu işıq enerjisi ilə üzvi maddələrə çevirir.'],
                    ['q' => 'DNT-də adeninlə cütləşən azot əsası hansıdır?', 'options' => ['Quanin', 'Sitozin', 'Timin', 'Urasil'], 'answer' => 2, 'explain' => 'DNT-də adenin (A) timinlə (T), quanin (G) isə sitozinlə (C) cütləşir.'],
                    ['q' => 'İnsanın somatik hüceyrəsində xromosom sayı neçədir?', 'options' => ['23', '46', '44', '48'], 'answer' => 1, 'explain' => 'İnsan somatik hüceyrələrində 46 xromosom (23 cüt) olur.'],
                ],
            ],
            'az_lang' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => '"Kitablar" sözünün kökünü müəyyən edin.', 'options' => ['kitab', 'kitablar', 'kitabla', 'lar'], 'answer' => 0, 'explain' => '"-lar" cəm şəkilçisidir, sözün kökü "kitab"dır.'],
                    ['q' => 'Hansı söz isimdir?', 'options' => ['yazmaq', 'kitab', 'gözəl', 'tez'], 'answer' => 1, 'explain' => '"Kitab" predmet adını bildirir, buna görə isimdir.'],
                    ['q' => '"Müəllim uşaqlara tapşırıq verdi." cümləsində mübtəda hansı sözdür?', 'options' => ['Müəllim', 'uşaqlara', 'tapşırıq', 'verdi'], 'answer' => 0, 'explain' => 'Mübtəda cümlədə icraçını bildirir və "kim?" sualına cavab verir: Müəllim.'],
                    ['q' => 'Hansı söz düzgün yazılıb?', 'options' => ['proqam', 'proqram', 'probram', 'proqrem'], 'answer' => 1, 'explain' => 'Bu söz "proqram" şəklində yazılır.'],
                    ['q' => '"Yaxşı" sözünün antonimi (əks mənalısı) hansıdır?', 'options' => ['gözəl', 'pis', 'böyük', 'sürətli'], 'answer' => 1, 'explain' => 'Antonim əks məna bildirir: yaxşı — pis.'],
                ],
            ],
            'literature' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Nizami Gəncəvinin "Xəmsə"sinə daxil olan əsər hansıdır?', 'options' => ['Xosrov və Şirin', 'Ölülər', 'Vaqif', 'Sevil'], 'answer' => 0, 'explain' => '"Xosrov və Şirin" Nizami Gəncəvinin "Xəmsə"sinə daxil olan məsnəvidir.'],
                    ['q' => '"Ölülər" əsərinin müəllifi kimdir?', 'options' => ['Mirzə Fətəli Axundov', 'Cəlil Məmmədquluzadə', 'Cəfər Cabbarlı', 'Səməd Vurğun'], 'answer' => 1, 'explain' => '"Ölülər" satirik komediyasının müəllifi Cəlil Məmmədquluzadədir.'],
                    ['q' => '"Hacı Qara" komediyasının müəllifi kimdir?', 'options' => ['Mirzə Fətəli Axundov', 'Nizami Gəncəvi', 'Məhəmməd Füzuli', 'Hüseyn Cavid'], 'answer' => 0, 'explain' => '"Hacı Qara" Mirzə Fətəli Axundovun məşhur komediyasıdır.'],
                    ['q' => '"Kitabi-Dədə Qorqud" əsəri hansı janra aiddir?', 'options' => ['Roman', 'Dram', 'Dastan', 'Povest'], 'answer' => 2, 'explain' => '"Kitabi-Dədə Qorqud" qədim türk xalqlarının igidlik dastanıdır.'],
                    ['q' => 'Səməd Vurğunun əsəri hansıdır?', 'options' => ['Vaqif', 'Sevil', 'Ölülər', 'Molla Nəsrəddin'], 'answer' => 0, 'explain' => '"Vaqif" dramı Səməd Vurğunun məşhur əsəridir.'],
                ],
            ],
            'history' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Azərbaycan Xalq Cümhuriyyəti nə vaxt elan olunmuşdur?', 'options' => ['28 may 1918', '18 oktyabr 1991', '26 fevral 1992', '27 sentyabr 2020'], 'answer' => 0, 'explain' => 'Azərbaycan Xalq Cümhuriyyəti 1918-ci il mayın 28-də Tiflisdə elan olunmuşdur.'],
                    ['q' => 'Azərbaycan Respublikası müstəqilliyini nə vaxt bərpa etmişdir?', 'options' => ['28 may 1918', '18 oktyabr 1991', '20 yanvar 1990', '8 noyabr 2020'], 'answer' => 1, 'explain' => 'Ali Sovetin 18 oktyabr 1991-ci il tarixli qərarı ilə Azərbaycan müstəqilliyini bərpa etmişdir.'],
                    ['q' => 'Xocalı soyqırımı hansı tarixdə baş vermişdir?', 'options' => ['26 fevral 1992', '20 yanvar 1990', '27 sentyabr 2020', '8 noyabr 2020'], 'answer' => 0, 'explain' => 'Xocalı soyqırımı 1992-ci il fevralın 26-da Ermənistan silahlı qüvvələri tərəfindən törədilmişdir.'],
                    ['q' => 'Azərbaycan Xalq Cümhuriyyətinin ilk paytaxtı hansı şəhər olmuşdur?', 'options' => ['Bakı', 'Gəncə', 'Şamaxı', 'Naxçıvan'], 'answer' => 1, 'explain' => 'Cümhuriyyətin ilk paytaxtı Gəncə olmuş, sonradan Bakıya köçürülmüşdür.'],
                    ['q' => '44 günlük Vətən müharibəsi hansı tarixdə başlamışdır?', 'options' => ['27 sentyabr 2020', '8 noyabr 2020', '26 fevral 1992', '12 may 1994'], 'answer' => 0, 'explain' => 'Vətən müharibəsi 2020-ci il sentyabrın 27-də başlamış və 44 gün davam etmişdir.'],
                ],
            ],
            'english' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Choose the correct form: She ___ to school every day.', 'options' => ['go', 'goes', 'going', 'gone'], 'answer' => 1, 'explain' => 'In Present Simple with he/she/it we add -es to the verb: she goes.'],
                    ['q' => 'What is the past tense of "write"?', 'options' => ['writed', 'wrote', 'written', 'writing'], 'answer' => 1, 'explain' => '"Write" is an irregular verb; its past simple form is "wrote".'],
                    ['q' => 'Choose the synonym of "happy".', 'options' => ['sad', 'glad', 'angry', 'tired'], 'answer' => 1, 'explain' => '"Glad" means happy, so it is the synonym.'],
                    ['q' => 'There ___ two books on the table.', 'options' => ['is', 'are', 'be', 'was'], 'answer' => 1, 'explain' => 'The subject "two books" is plural, so we use "are".'],
                    ['q' => 'I have lived here ___ 2015.', 'options' => ['for', 'since', 'from', 'in'], 'answer' => 1, 'explain' => 'We use "since" with a point in time (since 2015), and "for" with a period.'],
                ],
            ],
            'russian' => [
                'minutes' => 5,
                'questions' => [
                    ['q' => 'Как по-русски «kitab»?', 'options' => ['книга', 'тетрадь', 'ручка', 'стол'], 'answer' => 0, 'explain' => '«Kitab» на русском языке — «книга».'],
                    ['q' => 'Выберите правильную форму: Я ___ в школе.', 'options' => ['учиться', 'учусь', 'учимся', 'учишься'], 'answer' => 1, 'explain' => 'С местоимением «я» глагол «учиться» имеет форму «учусь».'],
                    ['q' => 'Антоним слова «большой» — это...', 'options' => ['высокий', 'маленький', 'длинный', 'новый'], 'answer' => 1, 'explain' => '«Большой» (böyük) и «маленький» (kiçik) — антонимы.'],
                    ['q' => 'Сколько букв в русском алфавите?', 'options' => ['30', '31', '33', '36'], 'answer' => 2, 'explain' => 'В русском алфавите 33 буквы.'],
                    ['q' => 'Выберите вежливый ответ на «Спасибо».', 'options' => ['Пожалуйста', 'Привет', 'Пока', 'Хорошо'], 'answer' => 0, 'explain' => 'На «Спасибо» вежливо отвечают «Пожалуйста».'],
                ],
            ],
        ];
    }
}

if (!function_exists('sky_edu_exam_store_file')) {
    function sky_edu_exam_store_file(): string
    {
        return dirname(__DIR__) . '/data/education-exam.json';
    }
}

if (!function_exists('sky_edu_exam_clean_name')) {
    function sky_edu_exam_clean_name($value): string
    {
        $name = trim(strip_tags((string) $value));
        $name = preg_replace('/\s+/u', ' ', $name) ?: '';
        return function_exists('mb_substr') ? mb_substr($name, 0, 40, 'UTF-8') : substr($name, 0, 80);
    }
}

if (!function_exists('sky_edu_exam_clean_phone')) {
    function sky_edu_exam_clean_phone($value): string
    {
        $p = trim(strip_tags((string) $value));
        $p = preg_replace('/[^0-9+]/', '', $p) ?: '';
        return substr($p, 0, 24);
    }
}

if (!function_exists('sky_edu_exam_seed')) {
    function sky_edu_exam_seed(): array
    {
        return [
            ['name' => 'Aynur Məmmədova', 'subject' => 'math', 'score' => 5, 'total' => 5, 'at' => '2026-11-04T10:00:00+04:00'],
            ['name' => 'Tural Rzayev', 'subject' => 'physics', 'score' => 5, 'total' => 5, 'at' => '2026-11-06T14:20:00+04:00'],
            ['name' => 'Leyla Əliyeva', 'subject' => 'english', 'score' => 5, 'total' => 5, 'at' => '2026-11-08T09:30:00+04:00'],
            ['name' => 'Zeynəb Qasımova', 'subject' => 'biology', 'score' => 5, 'total' => 5, 'at' => '2026-11-10T16:45:00+04:00'],
            ['name' => 'Murad Hüseynov', 'subject' => 'az_lang', 'score' => 4, 'total' => 5, 'at' => '2026-11-03T11:10:00+04:00'],
            ['name' => 'Nərmin Əliyeva', 'subject' => 'russian', 'score' => 4, 'total' => 5, 'at' => '2026-11-05T18:00:00+04:00'],
            ['name' => 'Kamran Hüseynov', 'subject' => 'history', 'score' => 4, 'total' => 5, 'at' => '2026-11-07T12:40:00+04:00'],
            ['name' => 'Lalə Quliyeva', 'subject' => 'chemistry', 'score' => 4, 'total' => 5, 'at' => '2026-11-09T15:15:00+04:00'],
            ['name' => 'Elvin Cəfərov', 'subject' => 'literature', 'score' => 4, 'total' => 5, 'at' => '2026-11-11T10:05:00+04:00'],
            ['name' => 'Səbinə Nuriyeva', 'subject' => 'math', 'score' => 4, 'total' => 5, 'at' => '2026-11-12T13:35:00+04:00'],
        ];
    }
}

if (!function_exists('sky_edu_exam_all')) {
    function sky_edu_exam_all(): array
    {
        $file = sky_edu_exam_store_file();
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return [];
        }
        $j = json_decode($raw, true);
        return (is_array($j) && isset($j['results']) && is_array($j['results'])) ? $j['results'] : [];
    }
}

if (!function_exists('sky_edu_exam_save_result')) {
    function sky_edu_exam_save_result(array $result): bool
    {
        $all = sky_edu_exam_all();
        $all[] = $result;
        if (count($all) > 1000) {
            $all = array_slice($all, -1000);
        }
        return sky_json_write(sky_edu_exam_store_file(), ['results' => array_values($all)]);
    }
}

if (!function_exists('sky_edu_exam_leaderboard')) {
    function sky_edu_exam_leaderboard(): array
    {
        $rows = [];
        foreach (sky_edu_exam_seed() as $r) {
            $rows[] = [
                'id' => 'seed-' . substr(md5($r['name'] . $r['subject']), 0, 10),
                'name' => $r['name'],
                'subject' => $r['subject'],
                'score' => (int) $r['score'],
                'total' => (int) $r['total'],
                'percent' => (int) round(((int) $r['score'] / max(1, (int) $r['total'])) * 100),
                'at' => $r['at'],
            ];
        }
        foreach (sky_edu_exam_all() as $r) {
            if (!is_array($r)) continue;
            $total = max(1, (int) ($r['total'] ?? 5));
            $rows[] = [
                'id' => (string) ($r['id'] ?? ''),
                'name' => sky_edu_exam_clean_name($r['name'] ?? ''),
                'subject' => (string) ($r['subject'] ?? 'math'),
                'score' => (int) ($r['score'] ?? 0),
                'total' => $total,
                'percent' => (int) round(((int) ($r['score'] ?? 0) / $total) * 100),
                'at' => (string) ($r['at'] ?? ''),
            ];
        }
        usort($rows, static function (array $a, array $b): int {
            if ($a['percent'] !== $b['percent']) return $b['percent'] <=> $a['percent'];
            if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
            return strcmp($a['at'], $b['at']);
        });
        $rank = 0;
        $prevKey = null;
        $prevRank = 0;
        foreach ($rows as $i => &$row) {
            $key = $row['percent'] . '|' . $row['score'];
            $rank++;
            if ($key === $prevKey) {
                $row['rank'] = $prevRank;
            } else {
                $row['rank'] = $rank;
                $prevRank = $rank;
                $prevKey = $key;
            }
        }
        unset($row);
        return $rows;
    }
}
