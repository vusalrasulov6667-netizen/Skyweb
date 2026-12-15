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
            'dev' => [
                'minutes' => 10,
                'questions' => [
                    ['q' => 'JavaScript-də hansı açar sözlə elan olunmuş dəyişənin dəyərini sonradan dəyişmək olmaz?', 'options' => ['var', 'let', 'const', 'function'], 'answer' => 2, 'explain' => 'const ilə elan olunan dəyişənə yeni dəyər mənimsətmək mümkün deyil.'],
                    ['q' => 'JavaScript-də typeof null ifadəsi nə qaytarır?', 'options' => ['null', '"null"', '"object"', '"undefined"'], 'answer' => 2, 'explain' => 'Bu JavaScript-in məşhur xüsusiyyətidir — typeof null "object" qaytarır.'],
                    ['q' => 'React-də komponentin state-ni yeniləmək üçün hansı hook istifadə olunur?', 'options' => ['useEffect', 'useState', 'useRef', 'useMemo'], 'answer' => 1, 'explain' => 'useState cari state dəyərini və onu yeniləyən funksiyanı qaytarır.'],
                    ['q' => 'JavaScript-də === operatoru nə edir?', 'options' => ['Yalnız dəyəri müqayisə edir', 'Dəyəri və tipi birlikdə müqayisə edir', 'Mənimsətmə edir', 'Tipi dəyişdirir'], 'answer' => 1, 'explain' => '=== strict bərabərlikdir: həm dəyər, həm də tip eyni olmalıdır.'],
                    ['q' => 'Promise nəticəsini emal etmək üçün hansı metod istifadə olunur?', 'options' => ['then()', 'push()', 'map()', 'bind()'], 'answer' => 0, 'explain' => 'then() Promise uğurla tamamlandıqda callback işlədir.'],
                    ['q' => 'Node.js layihələrində paketləri quraşdırmaq və idarə etmək üçün nə istifadə olunur?', 'options' => ['npm', 'git', 'docker', 'curl'], 'answer' => 0, 'explain' => 'npm Node.js-in standart paket meneceridir.'],
                    ['q' => 'JavaScript massivinin sonuna element əlavə etmək üçün hansı metod istifadə olunur?', 'options' => ['shift()', 'unshift()', 'push()', 'pop()'], 'answer' => 2, 'explain' => 'push() massivin sonuna bir və ya bir neçə element əlavə edir.'],
                    ['q' => 'React-də yan təsirləri (məsələn, məlumat yükləməni) yerinə yetirmək üçün hansı hook istifadə olunur?', 'options' => ['useState', 'useEffect', 'useContext', 'useCallback'], 'answer' => 1, 'explain' => 'useEffect render-dən sonra yan təsirləri icra edir.'],
                    ['q' => 'HTTP status kodu 404 nə deməkdir?', 'options' => ['Server xətası', 'Uğurlu cavab', 'Resurs tapılmadı', 'İcazə verilmir'], 'answer' => 2, 'explain' => '404 Not Found — tələb olunan resurs serverdə tapılmadı.'],
                    ['q' => 'REST API-də yeni resurs yaratmaq üçün hansı HTTP metodu istifadə olunur?', 'options' => ['GET', 'POST', 'DELETE', 'HEAD'], 'answer' => 1, 'explain' => 'POST metodu serverə yeni resurs yaratmaq üçün məlumat göndərir.'],
                ],
            ],
            'design' => [
                'minutes' => 10,
                'questions' => [
                    ['q' => 'Figma-da təkrar istifadə olunan UI elementləri üçün hansı funksiyadan istifadə edilir?', 'options' => ['Frame', 'Component', 'Slice', 'Pen'], 'answer' => 1, 'explain' => 'Component yaradılıb dəfələrlə istifadə oluna və mərkəzi şəkildə yenilənə bilər.'],
                    ['q' => 'İstifadəçi müsahibələrinin əsas məqsədi nədir?', 'options' => ['Dizaynı bəyəndirmək', 'İstifadəçi ehtiyac və problemlərini anlamaq', 'Rəqibləri kopyalamaq', 'Rəng seçmək'], 'answer' => 1, 'explain' => 'Müsahibələr istifadəçinin real ehtiyac, motivasiya və problemlərini üzə çıxarır.'],
                    ['q' => 'Wireframe nədir?', 'options' => ['Yüksək dəqiqəlikli vizual dizayn', 'Səhifənin aşağı dəqiqəlikli struktur eskizi', 'Animasiya prototipi', 'Brend kitabçası'], 'answer' => 1, 'explain' => 'Wireframe məzmun və funksionallığın sadə struktur sxemidir.'],
                    ['q' => 'Prototipləmə nə üçün istifadə olunur?', 'options' => ['İstifadəçi axınını və qarşılıqlı təsiri yoxlamaq', 'Faylları sıxmaq', 'Kodu avtomatik yazmaq', 'Reklam büdcəsini hesablamaq'], 'answer' => 0, 'explain' => 'Prototip real istifadədən əvvəl axını və qarşılıqlı təsiri test etməyə imkan verir.'],
                    ['q' => 'Design System nəyi birləşdirir?', 'options' => ['Yalnız rəng palitrasını', 'Komponentləri, stilləri və istifadə qaydalarını', 'Yalnız şriftləri', 'Yalnız ikonları'], 'answer' => 1, 'explain' => 'Design System təkrar istifadə olunan komponentlər, tokenlər və qaydalar toplusudur.'],
                    ['q' => 'Mətn və fon arasında kifayət qədər kontrastın olması hansı prinsipə aiddir?', 'options' => ['Əlçatanlıq (Accessibility)', 'SEO', 'Proqramlaşdırma', 'Marketinq'], 'answer' => 0, 'explain' => 'Kontrast əlçatanlıq standartlarının (WCAG) əsas tələblərindən biridir.'],
                    ['q' => 'User flow nədir?', 'options' => ['İstifadəçinin məqsədə çatmaq üçün keçdiyi addımlar ardıcıllığı', 'Səhifənin rəng sxemi', 'Şrift ölçüləri cədvəli', 'Server arxitekturası'], 'answer' => 0, 'explain' => 'User flow istifadəçinin bir məqsədə çatmaq üçün izlədiyi yolu təsvir edir.'],
                    ['q' => 'Mobil dizaynda toxunma hədəfinin (tap target) tövsiyə olunan minimum ölçüsü nədir?', 'options' => ['16×16 px', '24×24 px', '44×44 px', '100×100 px'], 'answer' => 2, 'explain' => 'Əksər qaydalar rahat toxunma üçün ən azı 44×44 px ölçüsünü tövsiyə edir.'],
                    ['q' => 'UX dizaynında persona nədir?', 'options' => ['Hədəf istifadəçi qrupunu təmsil edən uydurma profil', 'Marketinq sloganı', 'İkon seti', 'Rəng kodlaşdırması'], 'answer' => 0, 'explain' => 'Persona hədəf auditoriyanın tipik xüsusiyyətlərini təsvir edən uydurma istifadəçi profilidir.'],
                    ['q' => 'A/B testi nəyi müqayisə edir?', 'options' => ['İki fərqli dizayn variantının effektivliyini', 'İki fərqli şrift faylını', 'İki serverin sürətini', 'İki komandanın büdcəsini'], 'answer' => 0, 'explain' => 'A/B testi iki variantı real auditoriyada sınaqdan keçirib daha effektivini müəyyən edir.'],
                ],
            ],
            'data' => [
                'minutes' => 10,
                'questions' => [
                    ['q' => 'Python-da sıralı dəyişən kolleksiya hansıdır?', 'options' => ['list', 'dict', 'set', 'int'], 'answer' => 0, 'explain' => 'list elementlərin sırasını saxlayır və dəyişdirilə biləndir.'],
                    ['q' => 'Pandas kitabxanasında cədvəl məlumatlarını təmsil edən əsas struktur hansıdır?', 'options' => ['Series', 'DataFrame', 'ndarray', 'Matrix'], 'answer' => 1, 'explain' => 'DataFrame sətir və sütunlardan ibarət ikiölçülü cədvəl strukturu qaytarır.'],
                    ['q' => 'Supervised learning (nəzarətli öyrənmə) modeli öyrətmək üçün data necə olmalıdır?', 'options' => ['Etiketli (labeled)', 'Etiketsiz', 'Yalnız mətn', 'Yalnız şəkil'], 'answer' => 0, 'explain' => 'Nəzarətli öyrənmədə girişlərlə yanaşı düzgün çıxış etiketləri də verilir.'],
                    ['q' => 'Overfitting (həddindən artıq uyğunlaşma) nə deməkdir?', 'options' => ['Model train datasını yaxşı yadda saxlayır, yeni datada pis nəticə verir', 'Model heç öyrənmir', 'Data çatışmır', 'Model çox sürətlidir'], 'answer' => 0, 'explain' => 'Overfitting zamanı model təlim datasındakı səs-küyü də öyrənir və ümumiləşdirmə qabiliyyəti azalır.'],
                    ['q' => 'Neyron şəbəkəsində aktivasiya funksiyasının rolu nədir?', 'options' => ['Şəbəkəyə qeyri-xəttilik əlavə etmək', 'Faylı yaddaşa yazmaq', 'Databazanı birləşdirmək', 'Şəkilləri sıxmaq'], 'answer' => 0, 'explain' => 'Aktivasiya funksiyaları modelə mürəkkəb qeyri-xətti əlaqələri öyrənməyə imkan verir.'],
                    ['q' => 'LLM abbreviaturası nəyi bildirir?', 'options' => ['Large Language Model', 'Low Level Machine', 'Linear Learning Method', 'Local Logic Module'], 'answer' => 0, 'explain' => 'LLM — böyük həcmli mətn datası üzərində öyrədilmiş Large Language Model deməkdir.'],
                    ['q' => 'NumPy kitabxanasının əsas çoxölçülü massiv obyekti hansıdır?', 'options' => ['ndarray', 'DataFrame', 'TensorFlow', 'Series'], 'answer' => 0, 'explain' => 'ndarray NumPy-un sürətli, tipləşdirilmiş çoxölçülü massiv sinfidir.'],
                    ['q' => 'Precision göstəricisi nəyi ölçür?', 'options' => ['Müsbət proqnozların nə qədərinin həqiqətən müsbət olduğunu', 'Modelin yaddaş istifadəsini', 'Öyrənmə sürətini', 'Datasının ölçüsünü'], 'answer' => 0, 'explain' => 'Precision = TP / (TP + FP), yəni müsbət deyilənlərin düzgünlük payıdır.'],
                    ['q' => 'Gradient descent alqoritmi nə etməyə çalışır?', 'options' => ['İtki (loss) funksiyasını minimuma endirmək', 'Databazanı genişləndirmək', 'Şəbəkəni söndürmək', 'Məlumatı təmizləmək'], 'answer' => 0, 'explain' => 'Gradient descent parametrləri iterativ olaraq dəyişərək loss dəyərini azaldır.'],
                    ['q' => 'Train/test split niyə edilir?', 'options' => ['Modeli görmədiyi datada qiymətləndirmək üçün', 'Databazanı silmək üçün', 'Şəbəkəni sürətləndirmək üçün', 'Faylları sıxmaq üçün'], 'answer' => 0, 'explain' => 'Ayrılmış test datası modelin real ümumiləşdirmə qabiliyyətini ölçür.'],
                ],
            ],
            'marketing' => [
                'minutes' => 10,
                'questions' => [
                    ['q' => 'SEO nə ilə məşğul olur?', 'options' => ['Axtarış sistemlərində saytın görünürlüyünü artırmaqla', 'Vebsaytın kodunu yazmaqla', 'Video montajı ilə', 'Hüquqi müqavilələrlə'], 'answer' => 0, 'explain' => 'SEO — Search Engine Optimization, orqanik axtarış nəticələrində görünürlüyü yaxşılaşdırır.'],
                    ['q' => 'CTR göstəricisi nədir?', 'options' => ['Kliklərin göstərilmələrə nisbəti', 'Reklamın ümumi büdcəsi', 'Saytın yüklənmə sürəti', 'İstifadəçi sayı'], 'answer' => 0, 'explain' => 'CTR (Click-Through Rate) = kliklər / göstərilmələr × 100%.'],
                    ['q' => 'Meta Ads reklamları hansı platformalarda yerləşdirilir?', 'options' => ['Facebook və Instagram', 'Yalnız Google Axtarış', 'Yalnız LinkedIn', 'Yalnız TikTok'], 'answer' => 0, 'explain' => 'Meta Ads Facebook, Instagram, Messenger və Audience Network platformalarını əhatə edir.'],
                    ['q' => 'Konversiya (conversion) nədir?', 'options' => ['İstifadəçinin hədəf hərəkəti tamamlaması', 'Saytın dizaynının dəyişdirilməsi', 'Reklamın dayandırılması', 'Şirkətin loqosunun yenilənməsi'], 'answer' => 0, 'explain' => 'Konversiya udma, qeydiyyat, sifariş və s. hədəf hərəkətin tamamlanmasıdır.'],
                    ['q' => 'UTM parametrləri nə üçün istifadə olunur?', 'options' => ['Trafik mənbəyini və kampaniyanı izləmək üçün', 'Saytın sürətini artırmaq üçün', 'Şəkilləri optimallaşdırmaq üçün', 'Şifrəni dəyişmək üçün'], 'answer' => 0, 'explain' => 'UTM parametrləri analitikada kampaniya, mənbə və kanalı ayırd etməyə kömək edir.'],
                    ['q' => 'Kontent marketinqinin əsas məqsədi nədir?', 'options' => ['Faydalı kontentlə hədəf auditoriyanı cəlb etmək və etimad qazanmaq', 'Yalnız satış zəngləri etmək', 'Saytı bağlamaq', 'Rəqibləri şikayət etmək'], 'answer' => 0, 'explain' => 'Kontent marketinqi dəyərli materiallar vasitəsilə auditoriya ilə uzunmüddətli əlaqə qurur.'],
                    ['q' => 'Google Ads-də CPC nəyi göstərir?', 'options' => ['Bir klik üçün orta ödənişi', 'Göstərilmə sayını', 'Konversiya faizini', 'Ümumi büdcəni'], 'answer' => 0, 'explain' => 'CPC (Cost Per Click) hər klik üçün ödənilən orta məbləğdir.'],
                    ['q' => 'Hədəf auditoriya (target audience) nədir?', 'options' => ['Reklamın yönəldildiyi istifadəçi qrupu', 'Saytın bütün ziyarətçiləri', 'Rəqib şirkətlər', 'Reklam platformasının işçiləri'], 'answer' => 0, 'explain' => 'Hədəf auditoriya yaş, maraq, davranış və s. üzrə seçilmiş potensial müştəri qrupudur.'],
                    ['q' => 'Landing page (eniş səhifəsi) nədir?', 'options' => ['Tək məqsədə yönəlmiş xüsusi kampaniya səhifəsi', 'Şirkətin əsas bloqu', 'Onlayn mağazanın kataloqu', 'Admin paneli'], 'answer' => 0, 'explain' => 'Landing page ziyarətçini bir konkret hərəkətə (qeydiyyat, sifariş) yönəltmək üçün qurulur.'],
                    ['q' => 'Retargeting (remarketing) nədir?', 'options' => ['Saytı əvvəl ziyarət etmiş istifadəçilərə yenidən reklam göstərmək', 'Yeni sayt yaratmaq', 'Müştəriləri silmək', 'SEO xidmətləri satmaq'], 'answer' => 0, 'explain' => 'Retargeting artıq maraq göstərmiş istifadəçiləri yenidən cəlb etməyə kömək edir.'],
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
            ['name' => 'Aynur Məmmədova', 'subject' => 'dev', 'score' => 10, 'total' => 10, 'at' => '2026-11-04T10:00:00+04:00'],
            ['name' => 'Nərmin Əliyeva', 'subject' => 'design', 'score' => 10, 'total' => 10, 'at' => '2026-11-06T14:20:00+04:00'],
            ['name' => 'Tural Rzayev', 'subject' => 'data', 'score' => 10, 'total' => 10, 'at' => '2026-11-08T09:30:00+04:00'],
            ['name' => 'Aysel Rəhimova', 'subject' => 'marketing', 'score' => 10, 'total' => 10, 'at' => '2026-11-10T16:45:00+04:00'],
            ['name' => 'Murad Kazımzadə', 'subject' => 'design', 'score' => 9, 'total' => 10, 'at' => '2026-11-03T11:10:00+04:00'],
            ['name' => 'Orxan Səfərov', 'subject' => 'dev', 'score' => 9, 'total' => 10, 'at' => '2026-11-05T18:00:00+04:00'],
            ['name' => 'Kamran Hüseynov', 'subject' => 'data', 'score' => 9, 'total' => 10, 'at' => '2026-11-07T12:40:00+04:00'],
            ['name' => 'Lalə Quliyeva', 'subject' => 'marketing', 'score' => 9, 'total' => 10, 'at' => '2026-11-09T15:15:00+04:00'],
            ['name' => 'Elvin Cəfərov', 'subject' => 'dev', 'score' => 8, 'total' => 10, 'at' => '2026-11-11T10:05:00+04:00'],
            ['name' => 'Səbinə Nuriyeva', 'subject' => 'data', 'score' => 8, 'total' => 10, 'at' => '2026-11-12T13:35:00+04:00'],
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
            $total = max(1, (int) ($r['total'] ?? 10));
            $rows[] = [
                'id' => (string) ($r['id'] ?? ''),
                'name' => sky_edu_exam_clean_name($r['name'] ?? ''),
                'subject' => (string) ($r['subject'] ?? 'dev'),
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
