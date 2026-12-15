<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/education-exam.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });

// e() is provided once by config/lang.php.

$demo_texts = [
    'az' => [
        'banner_text' => 'Bu nümunə saytdır — Skyweb tərəfindən hazırlanmışdır',
        'back_to_sky' => 'Skyweb-ə Qayıt',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Müasir Texnologiya & Karyera Akademiyası',
        'nav_courses' => 'Kurslar',
        'nav_mentors' => 'Təlimçilər',
        'nav_pricing' => 'Qiymətlər',
        'nav_reviews' => 'Rəylər',
        'nav_enroll' => 'Dərsə Başla',
        'hero_badge' => '2026-CI İLİN ƏN ÇOX TƏLƏB OLUNAN İT İXTİSASLARI',
        'hero_title_1' => 'Gələcəyin Bacarıqlarını',
        'hero_title_2' => 'Bu Gün Mənimsəyin',
        'hero_desc' => 'Təcrübəli sənaye mütəxəssislərindən real layihələr üzərində öyrənin. Beynəlxalq sertifikat və karyera zəmanəti.',
        'hero_cta' => 'Bütün Kursları Kəşf Et',
        'hero_trial' => 'Ödənişsiz Sınaq Dərsi',
        'stat_students' => '4,500+ Məzun',
        'stat_rating' => '4.9/5 Tələbə Reytinqi',
        'stat_hired' => '88% Karyera Uğuru',
        'cat_all' => 'Hamısı',
        'cat_dev' => 'Proqramlaşdırma',
        'cat_design' => 'UI/UX Dizayn',
        'cat_data' => 'Süni İntellekt & Data',
        'cat_marketing' => 'Rəqəmsal Marketinq',
        'courses_title' => 'Populyar Tədris Proqramları',
        'courses_sub' => 'Sıfırdan junior və middle səviyyəsinə qədər praktiki dərslər.',
        'lessons_count' => 'Dərs',
        'hours_count' => 'Saat',
        'level_all' => 'Sıfırdan Başlayanlar',
        'btn_preview' => 'Video İcmal',
        'btn_enroll' => 'Qeydiyyatdan Keç',
        'mentors_title' => 'Təcrübəli Təlimçilərimiz',
        'mentors_sub' => 'Aparıcı texnologiya şirkətlərində çalışan aparıcı mentorlar.',
        'pricing_title' => 'Tədris Paketləri',
        'pricing_sub' => 'Hədəflərinizə uyğun təhsil formatını seçin.',
        'plan_standard' => 'Standart Kurs',
        'plan_bootcamp' => 'Karyera Bootcamp',
        'plan_vip' => '1-on-1 Mentorluq',
        'plan_best' => 'ƏN POPULYAR',
        'plan_choose' => 'Müraciət Et',
        'reviews_title' => 'Tələbələrimizin Uğur Hekayələri',
        'reviews_sub' => 'Məzunlarımız hazırda harada çalışırlar?',
        'form_title' => 'Təhsil Məsləhətçisi ilə Əlaqə',
        'form_sub' => 'Hansı sahənin sizə uyğun olduğunu bilmirsiniz? Məlumatlarınızı yazın, pulsuz istiqamətləndirək.',
        'form_name' => 'Adınız və Soyadınız',
        'form_phone' => 'Telefon Nömrəniz',
        'form_course' => 'Maraqlandığınız Sahə',
        'form_submit' => 'Pulsuz Konsultasiya Al',
        'form_success' => 'Müraciətiniz qəbul olundu! Təhsil koordinatorumuz 15 dəqiqəyə zəng edəcək.',
        'modal_title' => 'Kursun Video İcmalı',
        'modal_syllabus' => 'Proqram Silabusu:',
        'modal_close' => 'Bağla',
        'modal_join' => 'Bu Kursa Qeydiyyat',
        'wa_consult' => 'WhatsApp Məsləhət',
        'plan_feat_mentor' => 'Canlı mentor sessiyaları və tapşırıq analizi',
        'plan_feat_portfolio' => 'Portfelio üçün 4 real kommersiya layihəsi',
        'plan_feat_intern' => 'Aparıcı İT şirkətlərində təcrübə zəmanəti',
        'plan_feat_cv' => 'CV və LinkedIn profil optimizasiyası',
        'plan_feat_vip_hours' => 'Fərdi təlimçi ilə 24 saat canlı dərs',
        'plan_feat_vip_feedback' => 'Sürətli kod yoxlanışı və gündəlik feedback',
        'plan_feat_vip_rec' => 'Xarici şirkətlərə birbaşa tövsiyə məktubu',
        'rev_1_text' => '"React və Node.js kursundan sonra 3 ay ərzində junior developer olaraq bank sektorunda ilk işimi tapdım. Mentorların dəstəyi inanılmaz idi!"',
        'rev_2_text' => '"UI/UX kursu təkcə dizayn alətlərini deyil, həm də biznes düşüncəsini və istifadəçi psixologiyasını öyrətdi. Hazırda Upwork-də uğurla fəaliyyət göstərirəm."',
        'rev_3_text' => '"Python və Data Science proqramı sayəsində sıfırdan maşın öyrənməsi modelləri qurmağı öyrəndim. Müasir AI kitabxanaları ilə işləmək böyük üstünlükdür."',
        'stat_lbl_graduates' => 'Məzunlar',
        'stat_lbl_satisfaction' => 'Məmnuniyyət',
        'stat_lbl_employed' => 'İşə Qəbul',
        'footer_desc' => 'Bu veb-sayt onlayn təhsil platformaları, kurslar və təlim mərkəzləri üçün Skyweb tərəfindən hazırlanmış nümunədir.',
        'all_rights' => 'Bütün hüquqlar qorunur.',
    ],
    'en' => [
        'banner_text' => 'This is a demo website — Created by Skyweb',
        'back_to_sky' => 'Back to Skyweb',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Next-Gen Tech & Career Academy',
        'nav_courses' => 'Courses',
        'nav_mentors' => 'Mentors',
        'nav_pricing' => 'Pricing',
        'nav_reviews' => 'Stories',
        'nav_enroll' => 'Get Started',
        'hero_badge' => 'MOST IN-DEMAND TECH SKILLS OF 2026',
        'hero_title_1' => 'Master Future Skills.',
        'hero_title_2' => 'Accelerate Career.',
        'hero_desc' => 'Learn from leading industry practitioners through real-world hands-on projects. Recognized certificates & career support.',
        'hero_cta' => 'Explore All Courses',
        'hero_trial' => 'Free Trial Lesson',
        'stat_students' => '4,500+ Graduates',
        'stat_rating' => '4.9/5 Student Rating',
        'stat_hired' => '88% Hiring Rate',
        'cat_all' => 'All Programs',
        'cat_dev' => 'Development',
        'cat_design' => 'UI/UX Design',
        'cat_data' => 'AI & Data Science',
        'cat_marketing' => 'Digital Marketing',
        'courses_title' => 'Top Career Programs',
        'courses_sub' => 'Hands-on curriculum engineered from novice to industry-ready pro.',
        'lessons_count' => 'Lessons',
        'hours_count' => 'Hours',
        'level_all' => 'Beginner to Advanced',
        'btn_preview' => 'Video Preview',
        'btn_enroll' => 'Enroll Now',
        'mentors_title' => 'Learn From Top Practitioners',
        'mentors_sub' => 'Senior engineers & product designers from global tech hubs.',
        'pricing_title' => 'Tuition Plans',
        'pricing_sub' => 'Pick the optimal plan suited to your learning goals.',
        'plan_standard' => 'Single Course',
        'plan_bootcamp' => 'Career Bootcamp',
        'plan_vip' => '1-on-1 Mentorship',
        'plan_best' => 'MOST POPULAR',
        'plan_choose' => 'Enroll in Plan',
        'reviews_title' => 'Graduate Success Stories',
        'reviews_sub' => 'See where our alumni work after graduation.',
        'form_title' => 'Talk to an Academic Advisor',
        'form_sub' => 'Unsure which tech path fits your goals? Request a free consultation.',
        'form_name' => 'Full Name',
        'form_phone' => 'Phone Number',
        'form_course' => 'Interested Program',
        'form_submit' => 'Request Free Advice',
        'form_success' => 'Thank you! An academic coordinator will contact you in 15 minutes.',
        'modal_title' => 'Course Syllabus & Video Preview',
        'modal_syllabus' => 'Curriculum Breakdown:',
        'modal_close' => 'Close',
        'modal_join' => 'Enroll in this Program',
        'wa_consult' => 'WhatsApp Advice',
        'plan_feat_mentor' => 'Live mentor sessions & homework code review',
        'plan_feat_portfolio' => '4 commercial projects for your portfolio',
        'plan_feat_intern' => 'Internship guarantee at leading tech companies',
        'plan_feat_cv' => 'Career coaching & LinkedIn profile optimization',
        'plan_feat_vip_hours' => '24 hours of 1-on-1 private instruction',
        'plan_feat_vip_feedback' => 'Instant code reviews & daily feedback',
        'plan_feat_vip_rec' => 'Direct recommendation letter to global firms',
        'rev_1_text' => '"After the React and Node.js course, I landed my first junior developer role in the banking sector within 3 months. Incredible mentor support!"',
        'rev_2_text' => '"The UI/UX course taught not only design tools, but also business acumen and user psychology. Currently thriving on Upwork!"',
        'rev_3_text' => '"Thanks to Python and Data Science, I learned how to build machine learning models from scratch. Hands-on AI skills are a huge advantage."',
        'stat_lbl_graduates' => 'Graduates',
        'stat_lbl_satisfaction' => 'Satisfaction',
        'stat_lbl_employed' => 'Employed',
        'footer_desc' => 'This demo was created by Skyweb to demonstrate high-converting online academies & course portals.',
        'all_rights' => 'All rights reserved.',
    ],
    'tr' => [
        'banner_text' => 'Bu bir örnek sitedir — Skyweb tarafından hazırlanmıştır',
        'back_to_sky' => 'Skyweb\'e Dön',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Geleceğin Teknoloji & Kariyer Akademisi',
        'nav_courses' => 'Kurslar',
        'nav_mentors' => 'Eğitmenler',
        'nav_pricing' => 'Fiyatlar',
        'nav_reviews' => 'Yorumlar',
        'nav_enroll' => 'Hemen Başla',
        'hero_badge' => '2026\'NIN EN ÇOK ARANAN TEKNOLOJİ YETENEKLERİ',
        'hero_title_1' => 'Geleceğin Becerilerini',
        'hero_title_2' => 'Bugün Kazanın',
        'hero_desc' => 'Sektörün uzmanlarından canlı projeler üzerinde öğrenin. Uluslararası sertifika ve kariyer mentörlüğü desteği.',
        'hero_cta' => 'Kursları Keşfet',
        'hero_trial' => 'Ücretsiz Deneme Dersi',
        'stat_students' => '4,500+ Mezun',
        'stat_rating' => '4.9/5 Memnuniyet',
        'stat_hired' => '%88 İşe Yerleşme',
        'cat_all' => 'Tümü',
        'cat_dev' => 'Yazılım',
        'cat_design' => 'UI/UX Tasarım',
        'cat_data' => 'Yapay Zeka & Veri',
        'cat_marketing' => 'Dijital Pazarlama',
        'courses_title' => 'Popüler Eğitim Programları',
        'courses_sub' => 'Sıfırdan profesyonel seviyeye uygulamalı eğitim içeriği.',
        'lessons_count' => 'Ders',
        'hours_count' => 'Saat',
        'level_all' => 'Başlangıçtan İleriye',
        'btn_preview' => 'Video Önizleme',
        'btn_enroll' => 'Kursa Katıl',
        'mentors_title' => 'Alanında Uzman Eğitmenler',
        'mentors_sub' => 'Önde gelen teknoloji firmalarında aktif çalışan tecrübeli mentörler.',
        'pricing_title' => 'Eğitim Paketleri',
        'pricing_sub' => 'Kariyer hedeflerinize uygun eğitim planını belirleyin.',
        'plan_standard' => 'Tek Kurs',
        'plan_bootcamp' => 'Kariyer Kampı',
        'plan_vip' => 'Birebir Mentörlük',
        'plan_best' => 'EN ÇOK SEÇİLEN',
        'plan_choose' => 'Paketi Seç',
        'reviews_title' => 'Öğrenci Başarı Hikayeleri',
        'reviews_sub' => 'Mezunlarımız prestijli firmalarda kariyerlerine başladı.',
        'form_title' => 'Eğitim Danışmanımızla Görüşün',
        'form_sub' => 'Hangi alanın size uygun olduğunu birlikte belirleyelim.',
        'form_name' => 'Adınız Soyadınız',
        'form_phone' => 'Telefon Numaranız',
        'form_course' => 'İlgilendiğiniz Alan',
        'form_submit' => 'Ücretsiz Danışmanlık Al',
        'form_success' => 'Talebiniz alındı! Eğitim danışmanımız 15 dakika içinde arayacaktır.',
        'modal_title' => 'Kurs Tanıtımı ve Video İnceleme',
        'modal_syllabus' => 'Müfredat Başlıkları:',
        'modal_close' => 'Kapat',
        'modal_join' => 'Bu Kursa Kaydol',
        'wa_consult' => 'WhatsApp Danışman',
        'plan_feat_mentor' => 'Canlı mentör oturumları ve ödev analizi',
        'plan_feat_portfolio' => 'Portföyünüz için 4 gerçek ticari proje',
        'plan_feat_intern' => 'Önde gelen teknoloji firmalarında staj garantisi',
        'plan_feat_cv' => 'CV ve LinkedIn profil optimizasyonu',
        'plan_feat_vip_hours' => 'Birebir eğitmenle 24 saat canlı özel ders',
        'plan_feat_vip_feedback' => 'Hızlı kod inceleme ve günlük geri bildirim',
        'plan_feat_vip_rec' => 'Küresel şirketlere doğrudan referans mektubu',
        'rev_1_text' => '"React ve Node.js kursundan sonra 3 ay içinde bankacılık sektöründe junior yazılımcı olarak işe başladım. Mentör desteği harikaydı!"',
        'rev_2_text' => '"UI/UX kursu sadece araçları değil, iş mantığını ve kullanıcı psikolojisini de öğretti. Şu an Upwork\'te serbest tasarımcıyım."',
        'rev_3_text' => '"Python ve Veri Bilimi programı sayesinde sıfırdan makine öğrenimi modelleri kurmayı öğrendim. Modern AI kütüphaneleriyle çalışmak büyük avantaj."',
        'stat_lbl_graduates' => 'Mezun',
        'stat_lbl_satisfaction' => 'Memnuniyet',
        'stat_lbl_employed' => 'İstihdam',
        'footer_desc' => 'Bu demo, eğitim kurumları ve online akademi projeleri için Skyweb tarafından hazırlanmıştır.',
        'all_rights' => 'Tüm hakları saklıdır.',
    ],
    'ru' => [
        'banner_text' => 'Это демонстрационный сайт — Создан в Skyweb',
        'back_to_sky' => 'Назад в Skyweb',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Академия современных IT-профессий',
        'nav_courses' => 'Курсы',
        'nav_mentors' => 'Преподаватели',
        'nav_pricing' => 'Тарифы',
        'nav_reviews' => 'Отзывы',
        'nav_enroll' => 'Начать обучение',
        'hero_badge' => 'САМЫЕ ВОСТРЕБОВАННЫЕ НАВЫКИ 2026 ГОДА',
        'hero_title_1' => 'Освойте профессию',
        'hero_title_2' => 'будущего уже сегодня',
        'hero_desc' => 'Обучение на реальных проектах под руководством сеньор-разработчиков. Международный диплом и помощь в трудоустройстве.',
        'hero_cta' => 'Выбрать программу',
        'hero_trial' => 'Бесплатный урок',
        'stat_students' => '4,500+ Выпускников',
        'stat_rating' => '4.9/5 Оценка студентов',
        'stat_hired' => '88% Трудоустроены',
        'cat_all' => 'Все курсы',
        'cat_dev' => 'Программирование',
        'cat_design' => 'UI/UX Дизайн',
        'cat_data' => 'ИИ и Data Science',
        'cat_marketing' => 'Digital Маркетинг',
        'courses_title' => 'Популярные образовательные программы',
        'courses_sub' => 'От базовых основ до уверенного уровня Middle специалиста.',
        'lessons_count' => 'Уроков',
        'hours_count' => 'Часов практики',
        'level_all' => 'С нуля до профи',
        'btn_preview' => 'Превью курса',
        'btn_enroll' => 'Записаться на курс',
        'mentors_title' => 'Наши наставники',
        'mentors_sub' => 'Практикующие эксперты из крупнейших международных IT-компаний.',
        'pricing_title' => 'Тарифы на обучение',
        'pricing_sub' => 'Выберите подходящий формат обучения под ваш график.',
        'plan_standard' => 'Один курс',
        'plan_bootcamp' => 'Карьерный Буткемп',
        'plan_vip' => '1-на-1 с Ментором',
        'plan_best' => 'ПОПУЛЯРНЫЙ',
        'plan_choose' => 'Поступить на курс',
        'reviews_title' => 'Истории успеха студентов',
        'reviews_sub' => 'Где сегодня работают наши выпускники?',
        'form_title' => 'Консультация с куратором',
        'form_sub' => 'Не знаете, какое направление выбрать? Оставьте заявку, поможем определиться.',
        'form_name' => 'Ваше имя',
        'form_phone' => 'Номер телефона',
        'form_course' => 'Желаемый курс',
        'form_submit' => 'Получить консультацию',
        'form_success' => 'Заявка принята! Куратор свяжется с вами в течение 15 минут.',
        'modal_title' => 'Программа и видео-превью курса',
        'modal_syllabus' => 'Краткая программа модулей:',
        'modal_close' => 'Закрыть',
        'modal_join' => 'Забронировать место',
        'wa_consult' => 'Консультация в WhatsApp',
        'plan_feat_mentor' => 'Живые менторские сессии и ревью кода',
        'plan_feat_portfolio' => '4 реальных коммерческих проекта в портфолио',
        'plan_feat_intern' => 'Гарантия стажировки в ведущих IT-компаниях',
        'plan_feat_cv' => 'Оптимизация резюме и профиля в LinkedIn',
        'plan_feat_vip_hours' => '24 часа индивидуальных занятий с ментором',
        'plan_feat_vip_feedback' => 'Быстрое ревью кода и ежедневная обратная связь',
        'plan_feat_vip_rec' => 'Прямое рекомендательное письмо в международные компании',
        'rev_1_text' => '"После курса React и Node.js я за 3 месяца нашел свою первую работу junior разработчиком в банке. Поддержка менторов была невероятной!"',
        'rev_2_text' => '"Курс UI/UX научил не просто инструментам дизайна, а бизнес-мышлению и психологии пользователей. Сейчас успешно работаю на Upwork."',
        'rev_3_text' => '"Благодаря программе по Python и Data Science я с нуля научился строить модели машинного обучения. Работа с современными AI библиотеками — огромное преимущество."',
        'stat_lbl_graduates' => 'Выпускников',
        'stat_lbl_satisfaction' => 'Удовлетворенность',
        'stat_lbl_employed' => 'Трудоустроено',
        'footer_desc' => 'Данный демонстрационный сайт разработан Skyweb для онлайн-школ, учебных центров и академий.',
        'all_rights' => 'Все права защищены.',
    ],
];

$lang = current_lang();
$t = $demo_texts[$lang] ?? $demo_texts['az'];

$edu_extra = [
    'az' => [
        'nav_subjects' => 'Fənlər', 'nav_exam' => 'İmtahan', 'nav_board' => 'Uğur Lövhəsi',
        'subjects_title' => 'Tədris Olunan Fənlər', 'subjects_sub' => 'Hər fənn üzrə modullar, müddət və qiymət.',
        'subj_topics' => 'Mövzular', 'subj_from' => 'Qiymət',
        'instructors_title' => 'Müəllim və Müəllimələrimiz', 'instructors_sub' => 'Sahəsində təcrübəli, real layihələrdə çalışan təlimçilər.',
        'mentor_exp' => 'il təcrübə', 'mentor_courses' => 'Tədris etdiyi fənnlər',
        'bundles_title' => 'Endirimli Xüsusi Təkliflər', 'bundles_sub' => '4 fənn birlikdə daha sərfəli — məhdud müddətli paketlər.',
        'bundle_offer' => 'XÜSUSİ TƏKLİF', 'bundle_save' => 'Qənaət', 'bundle_old' => 'Əvvəl', 'bundle_choose' => 'Paketi seç',
        'bundle_1_name' => '2 Fənn Paketi', 'bundle_1_desc' => 'İstənilən 2 fənn birlikdə',
        'bundle_1_f1' => 'İstənilən 2 fənn üzrə tam giriş', 'bundle_1_f2' => 'Bütün video dərslər və materiallar', 'bundle_1_f3' => 'Sınaq imtahanlarında iştirak',
        'bundle_2_name' => '4 Fənn Paketi', 'bundle_2_desc' => 'Fullstack + UI/UX + AI/Data + Marketinq',
        'bundle_2_f1' => '4 fənn üzrə bütün dərslər (ömürlük giriş)', 'bundle_2_f2' => 'Bütün sınaq imtahanları və sertifikat', 'bundle_2_f3' => 'Karyera dəstəyi və portfel layihələri', 'bundle_2_f4' => 'Mentorla həftəlik canlı sual-cavab',
        'bundle_3_name' => '4 Fənn + 1-on-1 Mentor', 'bundle_3_desc' => '4 fənn paketi + fərdi mentor dəstəyi',
        'bundle_3_f1' => '4 fənn paketinin bütün imkanları', 'bundle_3_f2' => 'Fərdi mentorla 24 saat canlı dərs', 'bundle_3_f3' => 'CV, LinkedIn və müsahibə hazırlığı', 'bundle_3_f4' => 'Xarici şirkətlərə tövsiyə məktubu',
        'bundle_note' => 'Birkart / Tamkart ilə faizsiz hissə-hissə ödəniş mümkündür.',
        'how_title' => 'Necə İşləyir?', 'how_sub' => '4 sadə addımla kursa qoşulun və nəticəyə çatın.',
        'step_1_t' => 'Qeydiyyat', 'step_1_d' => 'Onlayn formanı doldurun və ya WhatsApp ilə yazın — sizi 15 dəqiqəyə çağıraq.',
        'step_2_t' => 'Dərslər', 'step_2_d' => 'Canlı və ya yazılmış dərsləri izləyin, praktiki tapşırıqları yerinə yetirin.',
        'step_3_t' => 'Sınaq İmtahanları', 'step_3_d' => 'Hər fənn üzrə test imtahanı verin, cavabları dərhal görün və reytinqdə yerinizi izləyin.',
        'step_4_t' => 'Sertifikat və Karyera', 'step_4_d' => 'Kursu bitirin, sertifikat alın və karyera dəstəyi ilə işə başlayın.',
        'services_title' => 'Xidmətlərimiz', 'services_sub' => 'Kurs boyunca sizi dəstəkləyən xidmətlər.',
        'svc_1_t' => 'Canlı Mentor Dəstəyi', 'svc_1_d' => 'Suallarınıza cavab, kod yoxlanışı və fərdi rəy.',
        'svc_2_t' => 'Real Layihələr', 'svc_2_d' => 'Portfolio üçün kommersiya səviyyəli layihələr.',
        'svc_3_t' => 'Sertifikat', 'svc_3_d' => 'Beynəlxalq standartlara uyğun bitirmə sertifikatı.',
        'svc_4_t' => 'Karyera Xidməti', 'svc_4_d' => 'CV, LinkedIn, müsahibə hazırlığı və iş təklifləri.',
        'board_title' => 'Uğurlu Tələbələrin Lövhəsi', 'board_sub' => 'Ən yüksək bal toplayan tələbələrimiz və onların uğur hekayələri.',
        'board_score' => 'Topladığı bal', 'board_rank' => 'Reytinq yeri',
        'board_q4' => '"Sınaq imtahanları sayəsində öz səviyyəmi dəqiq gördüm və növbəti dərslərə daha həvəslə hazırlaşdım."',
        'board_q5' => '"Mentorların dəstəyi ilə ilk layihəmi portfelimə əlavə etdim və sifarişlər almağa başladım."',
        'board_q6' => '"Hər həftə imtahan verib reytinqdə yerimi izləmək məni inanılmaz motivasiya edirdi."',
        'exam_title' => 'Sınaq İmtahanları',
        'exam_sub' => 'Qeydiyyatdan keçin, imtahanı onlayn verin — nəticəniz, cavabların izahı və reytinqdə yeriniz dərhal açıqlanır.',
        'exam_pick' => 'Fənn seçin', 'exam_questions' => 'sual', 'exam_minutes' => 'dəqiqə', 'exam_start' => 'İmtahana qoşul',
        'exam_reg_title' => 'İmtahana qeydiyyat', 'exam_reg_sub' => 'Adınızı və telefon nömrənizi yazın, sonra imtahana başlayın.',
        'exam_name' => 'Adınız və Soyadınız', 'exam_name_ph' => 'Məsələn: Rəşad Əliyev',
        'exam_phone' => 'Telefon nömrəniz', 'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Seçilmiş fənn', 'exam_begin' => 'İmtahana başla',
        'exam_prev' => 'Əvvəlki', 'exam_next' => 'Növbəti', 'exam_finish' => 'İmtahanı bitir',
        'exam_time_left' => 'Qalan vaxt', 'exam_progress' => 'Sual', 'exam_q_of' => '/', 'exam_submitting' => 'Yoxlanılır...',
        'exam_result_title' => 'İmtahan nəticəniz', 'exam_correct' => 'Doğru cavab', 'exam_wrong' => 'Səhv cavab',
        'exam_percent' => 'Faiz', 'exam_rank' => 'Ümumi reytinqdə yeriniz', 'exam_subject_rank' => 'Fənn üzrə yeriniz',
        'exam_review_title' => 'Cavabların izahı', 'exam_your_answer' => 'Sizin cavabınız', 'exam_correct_answer' => 'Düzgün cavab',
        'exam_unanswered' => 'Cavab verilməyib', 'exam_explain' => 'İzah', 'exam_retry' => 'Yenidən cəhd et', 'exam_other' => 'Başqa fənn seç',
        'exam_board_title' => 'Reytinq Cədvəli', 'exam_board_sub' => 'Ən yüksək nəticələr',
        'exam_board_rank' => 'Yer', 'exam_board_name' => 'Tələbə', 'exam_board_subject' => 'Fənn', 'exam_board_score' => 'Bal', 'exam_board_percent' => 'Faiz',
        'exam_board_empty' => 'Hələ nəticə yoxdur.',
        'exam_err_name' => 'Adınızı ən azı 2 hərflə yazın.', 'exam_err_phone' => 'Düzgün telefon nömrəsi yazın.',
        'exam_err_submit' => 'Nəticəni göndərmək alınmadı. Yenidən cəhd edin.',
        'exam_time_up' => 'Vaxt bitdi! İmtahan avtomatik yoxlanılır...', 'exam_close' => 'Bağla',
        'exam_subj_dev' => 'Fullstack JavaScript (React & Node.js)', 'exam_subj_design' => 'UI/UX & Məhsul Dizaynı',
        'exam_subj_data' => 'Süni İntellekt & Data Science', 'exam_subj_marketing' => 'Rəqəmsal Marketinq & SMM',
    ],
    'en' => [
        'nav_subjects' => 'Subjects', 'nav_exam' => 'Exams', 'nav_board' => 'Success Board',
        'subjects_title' => 'Subjects We Teach', 'subjects_sub' => 'Modules, duration and price for each subject.',
        'subj_topics' => 'Topics', 'subj_from' => 'Price',
        'instructors_title' => 'Our Teachers & Mentors', 'instructors_sub' => 'Experienced instructors working on real projects.',
        'mentor_exp' => 'years of experience', 'mentor_courses' => 'Subjects taught',
        'bundles_title' => 'Special Discount Offers', 'bundles_sub' => 'Learn 4 subjects together for less — limited-time packages.',
        'bundle_offer' => 'SPECIAL OFFER', 'bundle_save' => 'You save', 'bundle_old' => 'Was', 'bundle_choose' => 'Choose package',
        'bundle_1_name' => '2-Subject Bundle', 'bundle_1_desc' => 'Any 2 subjects together',
        'bundle_1_f1' => 'Full access to any 2 subjects', 'bundle_1_f2' => 'All video lessons & materials', 'bundle_1_f3' => 'Participation in trial exams',
        'bundle_2_name' => '4-Subject Bundle', 'bundle_2_desc' => 'Fullstack + UI/UX + AI/Data + Marketing',
        'bundle_2_f1' => 'All lessons in 4 subjects (lifetime access)', 'bundle_2_f2' => 'All trial exams & certificate', 'bundle_2_f3' => 'Career support & portfolio projects', 'bundle_2_f4' => 'Weekly live Q&A with mentors',
        'bundle_3_name' => '4 Subjects + 1-on-1 Mentor', 'bundle_3_desc' => '4-subject bundle + personal mentor support',
        'bundle_3_f1' => 'Everything in the 4-subject bundle', 'bundle_3_f2' => '24 hours of live 1-on-1 lessons', 'bundle_3_f3' => 'CV, LinkedIn & interview prep', 'bundle_3_f4' => 'Recommendation letter to global firms',
        'bundle_note' => 'Interest-free installments available (Birkart / Tamkart).',
        'how_title' => 'How It Works', 'how_sub' => 'Join in 4 simple steps and reach your goal.',
        'step_1_t' => 'Registration', 'step_1_d' => 'Fill in the online form or message us on WhatsApp — we will call you in 15 minutes.',
        'step_2_t' => 'Lessons', 'step_2_d' => 'Watch live or recorded lessons and complete hands-on assignments.',
        'step_3_t' => 'Trial Exams', 'step_3_d' => 'Take a test exam in each subject, see answers instantly and track your rank.',
        'step_4_t' => 'Certificate & Career', 'step_4_d' => 'Finish the course, get your certificate and start your career with our support.',
        'services_title' => 'Our Services', 'services_sub' => 'Support services throughout your course.',
        'svc_1_t' => 'Live Mentor Support', 'svc_1_d' => 'Answers to your questions, code reviews and personal feedback.',
        'svc_2_t' => 'Real Projects', 'svc_2_d' => 'Commercial-grade projects for your portfolio.',
        'svc_3_t' => 'Certificate', 'svc_3_d' => 'Internationally aligned completion certificate.',
        'svc_4_t' => 'Career Service', 'svc_4_d' => 'CV, LinkedIn, interview prep and job offers.',
        'board_title' => 'Top Students Board', 'board_sub' => 'Our highest-scoring students and their success stories.',
        'board_score' => 'Score', 'board_rank' => 'Rank',
        'board_q4' => '"Trial exams helped me see my real level and motivated me to prepare harder."',
        'board_q5' => '"With mentors\' support I added my first project to my portfolio and started getting clients."',
        'board_q6' => '"Taking an exam every week and tracking my rank kept me incredibly motivated."',
        'exam_title' => 'Trial Exams',
        'exam_sub' => 'Register, take the exam online — your score, answer explanations and ranking are revealed immediately.',
        'exam_pick' => 'Choose a subject', 'exam_questions' => 'questions', 'exam_minutes' => 'min', 'exam_start' => 'Join exam',
        'exam_reg_title' => 'Exam registration', 'exam_reg_sub' => 'Enter your name and phone number, then start the exam.',
        'exam_name' => 'Full Name', 'exam_name_ph' => 'e.g. John Smith',
        'exam_phone' => 'Phone number', 'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Selected subject', 'exam_begin' => 'Start exam',
        'exam_prev' => 'Previous', 'exam_next' => 'Next', 'exam_finish' => 'Finish exam',
        'exam_time_left' => 'Time left', 'exam_progress' => 'Question', 'exam_q_of' => '/', 'exam_submitting' => 'Checking...',
        'exam_result_title' => 'Your Result', 'exam_correct' => 'Correct', 'exam_wrong' => 'Wrong',
        'exam_percent' => 'Percent', 'exam_rank' => 'Overall rank', 'exam_subject_rank' => 'Subject rank',
        'exam_review_title' => 'Answer explanations', 'exam_your_answer' => 'Your answer', 'exam_correct_answer' => 'Correct answer',
        'exam_unanswered' => 'Not answered', 'exam_explain' => 'Explanation', 'exam_retry' => 'Try again', 'exam_other' => 'Choose another subject',
        'exam_board_title' => 'Leaderboard', 'exam_board_sub' => 'Top results',
        'exam_board_rank' => 'Rank', 'exam_board_name' => 'Student', 'exam_board_subject' => 'Subject', 'exam_board_score' => 'Score', 'exam_board_percent' => 'Percent',
        'exam_board_empty' => 'No results yet.',
        'exam_err_name' => 'Enter your name (at least 2 characters).', 'exam_err_phone' => 'Enter a valid phone number.',
        'exam_err_submit' => 'Could not submit the result. Please try again.',
        'exam_time_up' => 'Time is up! Submitting automatically...', 'exam_close' => 'Close',
        'exam_subj_dev' => 'Fullstack JavaScript (React & Node.js)', 'exam_subj_design' => 'UI/UX & Product Design',
        'exam_subj_data' => 'Artificial Intelligence & Data Science', 'exam_subj_marketing' => 'Digital Marketing & SMM',
    ],
    'tr' => [
        'nav_subjects' => 'Dersler', 'nav_exam' => 'Sınav', 'nav_board' => 'Başarı Panosu',
        'subjects_title' => 'Eğitim Verilen Dersler', 'subjects_sub' => 'Her ders için modüller, süre ve fiyat.',
        'subj_topics' => 'Konular', 'subj_from' => 'Fiyat',
        'instructors_title' => 'Eğitmenlerimiz', 'instructors_sub' => 'Alanında deneyimli, gerçek projelerde çalışan eğitmenler.',
        'mentor_exp' => 'yıl deneyim', 'mentor_courses' => 'Verdiği dersler',
        'bundles_title' => 'İndirimli Özel Teklifler', 'bundles_sub' => '4 dersi birlikte daha uygun fiyata öğrenin — sınırlı süreli paketler.',
        'bundle_offer' => 'ÖZEL TEKLİF', 'bundle_save' => 'Tasarruf', 'bundle_old' => 'Önce', 'bundle_choose' => 'Paketi seç',
        'bundle_1_name' => '2 Ders Paketi', 'bundle_1_desc' => 'İstediğiniz 2 ders birlikte',
        'bundle_1_f1' => 'İstediğiniz 2 derse tam erişim', 'bundle_1_f2' => 'Tüm video dersler ve materyaller', 'bundle_1_f3' => 'Deneme sınavlarına katılım',
        'bundle_2_name' => '4 Ders Paketi', 'bundle_2_desc' => 'Fullstack + UI/UX + AI/Data + Pazarlama',
        'bundle_2_f1' => '4 derste tüm dersler (ömür boyu erişim)', 'bundle_2_f2' => 'Tüm deneme sınavları ve sertifika', 'bundle_2_f3' => 'Kariyer desteği ve portföy projeleri', 'bundle_2_f4' => 'Mentörle haftalık canlı soru-cevap',
        'bundle_3_name' => '4 Ders + Birebir Mentör', 'bundle_3_desc' => '4 ders paketi + bireysel mentör desteği',
        'bundle_3_f1' => '4 ders paketinin tüm imkanları', 'bundle_3_f2' => 'Birebir mentörle 24 saat canlı ders', 'bundle_3_f3' => 'CV, LinkedIn ve mülakat hazırlığı', 'bundle_3_f4' => 'Yurt dışı şirketlere referans mektubu',
        'bundle_note' => 'Birkart / Tamkart ile faizsiz taksit imkanı mevcuttur.',
        'how_title' => 'Nasıl Çalışır?', 'how_sub' => '4 basit adımla katılın ve hedefinize ulaşın.',
        'step_1_t' => 'Kayıt', 'step_1_d' => 'Online formu doldurun veya WhatsApp\'tan yazın — sizi 15 dakika içinde arayalım.',
        'step_2_t' => 'Dersler', 'step_2_d' => 'Canlı veya kayıtlı dersleri izleyin, uygulamalı ödevleri tamamlayın.',
        'step_3_t' => 'Deneme Sınavları', 'step_3_d' => 'Her dersten test sınavına girin, cevapları anında görün ve sıralamanızı takip edin.',
        'step_4_t' => 'Sertifika ve Kariyer', 'step_4_d' => 'Kursu bitirin, sertifikanızı alın ve kariyer desteğiyle işe başlayın.',
        'services_title' => 'Hizmetlerimiz', 'services_sub' => 'Kurs boyunca sizi destekleyen hizmetler.',
        'svc_1_t' => 'Canlı Mentör Desteği', 'svc_1_d' => 'Sorularınıza cevap, kod incelemesi ve kişisel geri bildirim.',
        'svc_2_t' => 'Gerçek Projeler', 'svc_2_d' => 'Portföyünüz için ticari seviyede projeler.',
        'svc_3_t' => 'Sertifika', 'svc_3_d' => 'Uluslararası standartlara uygun bitirme sertifikası.',
        'svc_4_t' => 'Kariyer Hizmeti', 'svc_4_d' => 'CV, LinkedIn, mülakat hazırlığı ve iş teklifleri.',
        'board_title' => 'Başarılı Öğrenciler Panosu', 'board_sub' => 'En yüksek puanı toplayan öğrencilerimiz ve başarı hikayeleri.',
        'board_score' => 'Topladığı puan', 'board_rank' => 'Sıralama',
        'board_q4' => '"Deneme sınavları sayesinde seviyemi tam gördüm ve derslere daha hevesle hazırlandım."',
        'board_q5' => '"Mentörlerin desteğiyle ilk projemi portföyüme ekledim ve sipariş almaya başladım."',
        'board_q6' => '"Her hafta sınava girip sıralamamı takip etmek beni inanılmaz motive etti."',
        'exam_title' => 'Deneme Sınavları',
        'exam_sub' => 'Kayıt olun, sınavı online verin — puanınız, cevap açıklamaları ve sıralamanız anında açıklanır.',
        'exam_pick' => 'Ders seçin', 'exam_questions' => 'soru', 'exam_minutes' => 'dakika', 'exam_start' => 'Sınava katıl',
        'exam_reg_title' => 'Sınav kaydı', 'exam_reg_sub' => 'Adınızı ve telefon numaranızı yazın, sonra sınava başlayın.',
        'exam_name' => 'Adınız Soyadınız', 'exam_name_ph' => 'Örn: Rəşad Əliyev',
        'exam_phone' => 'Telefon numaranız', 'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Seçilen ders', 'exam_begin' => 'Sınava başla',
        'exam_prev' => 'Önceki', 'exam_next' => 'Sonraki', 'exam_finish' => 'Sınavı bitir',
        'exam_time_left' => 'Kalan süre', 'exam_progress' => 'Soru', 'exam_q_of' => '/', 'exam_submitting' => 'Kontrol ediliyor...',
        'exam_result_title' => 'Sınav Sonucunuz', 'exam_correct' => 'Doğru', 'exam_wrong' => 'Yanlış',
        'exam_percent' => 'Yüzde', 'exam_rank' => 'Genel sıralamanız', 'exam_subject_rank' => 'Ders sıralamanız',
        'exam_review_title' => 'Cevap açıklamaları', 'exam_your_answer' => 'Sizin cevabınız', 'exam_correct_answer' => 'Doğru cevap',
        'exam_unanswered' => 'Cevap verilmedi', 'exam_explain' => 'Açıklama', 'exam_retry' => 'Tekrar dene', 'exam_other' => 'Başka ders seç',
        'exam_board_title' => 'Sıralama Tablosu', 'exam_board_sub' => 'En yüksek sonuçlar',
        'exam_board_rank' => 'Sıra', 'exam_board_name' => 'Öğrenci', 'exam_board_subject' => 'Ders', 'exam_board_score' => 'Puan', 'exam_board_percent' => 'Yüzde',
        'exam_board_empty' => 'Henüz sonuç yok.',
        'exam_err_name' => 'Adınızı en az 2 harfle yazın.', 'exam_err_phone' => 'Geçerli bir telefon numarası yazın.',
        'exam_err_submit' => 'Sonuç gönderilemedi. Lütfen tekrar deneyin.',
        'exam_time_up' => 'Süre doldu! Sınav otomatik kontrol ediliyor...', 'exam_close' => 'Kapat',
        'exam_subj_dev' => 'Fullstack JavaScript (React & Node.js)', 'exam_subj_design' => 'UI/UX & Ürün Tasarımı',
        'exam_subj_data' => 'Yapay Zeka & Veri Bilimi', 'exam_subj_marketing' => 'Dijital Pazarlama & SMM',
    ],
    'ru' => [
        'nav_subjects' => 'Предметы', 'nav_exam' => 'Экзамен', 'nav_board' => 'Доска успеха',
        'subjects_title' => 'Предметы обучения', 'subjects_sub' => 'Модули, длительность и стоимость по каждому предмету.',
        'subj_topics' => 'Темы', 'subj_from' => 'Цена',
        'instructors_title' => 'Наши преподаватели', 'instructors_sub' => 'Опытные преподаватели, работающие над реальными проектами.',
        'mentor_exp' => 'лет опыта', 'mentor_courses' => 'Преподаваемые предметы',
        'bundles_title' => 'Специальные предложения со скидкой', 'bundles_sub' => 'Учите 4 предмета вместе дешевле — пакеты на ограниченное время.',
        'bundle_offer' => 'ОСОБОЕ ПРЕДЛОЖЕНИЕ', 'bundle_save' => 'Выгода', 'bundle_old' => 'Было', 'bundle_choose' => 'Выбрать пакет',
        'bundle_1_name' => 'Пакет из 2 предметов', 'bundle_1_desc' => 'Любые 2 предмета вместе',
        'bundle_1_f1' => 'Полный доступ к любым 2 предметам', 'bundle_1_f2' => 'Все видеоуроки и материалы', 'bundle_1_f3' => 'Участие в пробных экзаменах',
        'bundle_2_name' => 'Пакет из 4 предметов', 'bundle_2_desc' => 'Fullstack + UI/UX + AI/Data + Маркетинг',
        'bundle_2_f1' => 'Все уроки по 4 предметам (пожизненный доступ)', 'bundle_2_f2' => 'Все пробные экзамены и сертификат', 'bundle_2_f3' => 'Карьерная поддержка и проекты в портфолио', 'bundle_2_f4' => 'Еженедельные живые сессии вопросов и ответов с ментором',
        'bundle_3_name' => '4 предмета + ментор 1-на-1', 'bundle_3_desc' => 'Пакет из 4 предметов + личный ментор',
        'bundle_3_f1' => 'Всё из пакета 4 предметов', 'bundle_3_f2' => '24 часа индивидуальных живых уроков', 'bundle_3_f3' => 'CV, LinkedIn и подготовка к собеседованиям', 'bundle_3_f4' => 'Рекомендательное письмо в зарубежные компании',
        'bundle_note' => 'Доступна беспроцентная рассрочка (Birkart / Tamkart).',
        'how_title' => 'Как это работает?', 'how_sub' => 'Присоединяйтесь за 4 простых шага и достигайте цели.',
        'step_1_t' => 'Регистрация', 'step_1_d' => 'Заполните онлайн-форму или напишите в WhatsApp — мы позвоним вам через 15 минут.',
        'step_2_t' => 'Уроки', 'step_2_d' => 'Смотрите живые или записанные уроки и выполняйте практические задания.',
        'step_3_t' => 'Пробные экзамены', 'step_3_d' => 'Сдайте тестовый экзамен по предмету, сразу увидьте ответы и отслеживайте свой рейтинг.',
        'step_4_t' => 'Сертификат и карьера', 'step_4_d' => 'Завершите курс, получите сертификат и начните карьеру при нашей поддержке.',
        'services_title' => 'Наши услуги', 'services_sub' => 'Сервисы поддержки на протяжении всего курса.',
        'svc_1_t' => 'Поддержка ментора', 'svc_1_d' => 'Ответы на вопросы, проверка кода и личная обратная связь.',
        'svc_2_t' => 'Реальные проекты', 'svc_2_d' => 'Коммерческие проекты для вашего портфолио.',
        'svc_3_t' => 'Сертификат', 'svc_3_d' => 'Сертификат об окончании международного образца.',
        'svc_4_t' => 'Карьерный сервис', 'svc_4_d' => 'CV, LinkedIn, подготовка к интервью и предложения о работе.',
        'board_title' => 'Доска успешных студентов', 'board_sub' => 'Студенты с самым высоким баллом и их истории успеха.',
        'board_score' => 'Набранный балл', 'board_rank' => 'Место в рейтинге',
        'board_q4' => '"Пробные экзамены помогли точно оценить свой уровень и с большим желанием готовиться к урокам."',
        'board_q5' => '"С поддержкой менторов я добавил первый проект в портфолио и начал получать заказы."',
        'board_q6' => '"Еженедельные экзамены и отслеживание места в рейтинге невероятно меня мотивировали."',
        'exam_title' => 'Пробные экзамены',
        'exam_sub' => 'Зарегистрируйтесь, сдайте экзамен онлайн — результат, объяснения ответов и место в рейтинге сразу откроются.',
        'exam_pick' => 'Выберите предмет', 'exam_questions' => 'вопросов', 'exam_minutes' => 'мин', 'exam_start' => 'Начать экзамен',
        'exam_reg_title' => 'Регистрация на экзамен', 'exam_reg_sub' => 'Введите имя и номер телефона, затем начните экзамен.',
        'exam_name' => 'Имя и фамилия', 'exam_name_ph' => 'Например: Рашад Алиев',
        'exam_phone' => 'Номер телефона', 'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Выбранный предмет', 'exam_begin' => 'Начать экзамен',
        'exam_prev' => 'Назад', 'exam_next' => 'Далее', 'exam_finish' => 'Завершить экзамен',
        'exam_time_left' => 'Осталось времени', 'exam_progress' => 'Вопрос', 'exam_q_of' => '/', 'exam_submitting' => 'Проверяется...',
        'exam_result_title' => 'Ваш результат', 'exam_correct' => 'Правильных', 'exam_wrong' => 'Ошибок',
        'exam_percent' => 'Процент', 'exam_rank' => 'Место в общем рейтинге', 'exam_subject_rank' => 'Место по предмету',
        'exam_review_title' => 'Объяснение ответов', 'exam_your_answer' => 'Ваш ответ', 'exam_correct_answer' => 'Правильный ответ',
        'exam_unanswered' => 'Без ответа', 'exam_explain' => 'Объяснение', 'exam_retry' => 'Попробовать снова', 'exam_other' => 'Выбрать другой предмет',
        'exam_board_title' => 'Таблица рейтинга', 'exam_board_sub' => 'Лучшие результаты',
        'exam_board_rank' => 'Место', 'exam_board_name' => 'Студент', 'exam_board_subject' => 'Предмет', 'exam_board_score' => 'Балл', 'exam_board_percent' => 'Процент',
        'exam_board_empty' => 'Результатов пока нет.',
        'exam_err_name' => 'Введите имя (минимум 2 буквы).', 'exam_err_phone' => 'Введите корректный номер телефона.',
        'exam_err_submit' => 'Не удалось отправить результат. Попробуйте снова.',
        'exam_time_up' => 'Время вышло! Экзамен проверяется автоматически...', 'exam_close' => 'Закрыть',
        'exam_subj_dev' => 'Fullstack JavaScript (React & Node.js)', 'exam_subj_design' => 'UI/UX и продуктовый дизайн',
        'exam_subj_data' => 'Искусственный интеллект и Data Science', 'exam_subj_marketing' => 'Digital-маркетинг и SMM',
    ],
];
$t = array_merge($t, $edu_extra[$lang] ?? $edu_extra['az']);

$courses = [
    [
        'id' => 1,
        'cat' => 'dev',
        'title' => [
            'az' => 'Fullstack JavaScript & React/Node.js',
            'en' => 'Fullstack JavaScript: React & Node.js',
            'tr' => 'Fullstack JavaScript & Node.js Kampı',
            'ru' => 'Fullstack JavaScript: React и Node.js'
        ],
        'desc' => 'HTML, CSS, Modern JS, React 19, TypeScript, Node.js, Express, PostgreSQL & Docker.',
        'lessons' => 64,
        'hours' => 120,
        'price' => 380,
        'rating' => '4.95',
        'mentor' => 'Elmir Həsənov (Senior Lead)',
        'img' => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600&q=80',
        'video' => '../../assets/videos/demo2.mp4',
        'syllabus' => ['Modern JavaScript & ESNext', 'React & State Management (Zustand)', 'Backend APIs with Node & Express', 'Full Cloud Deployment & CI/CD']
    ],
    [
        'id' => 2,
        'cat' => 'design',
        'title' => [
            'az' => 'UI/UX & Məhsul Dizaynı (Figma to Web)',
            'en' => 'UI/UX & Digital Product Design',
            'tr' => 'UI/UX & Ürün Tasarımı (Figma)',
            'ru' => 'UI/UX и продуктовый дизайн в Figma'
        ],
        'desc' => 'İstifadəçi araşdırması, wireframing, prototipləmə, Figma Design System və mobil tətbiq dizaynı.',
        'lessons' => 48,
        'hours' => 90,
        'price' => 320,
        'rating' => '4.92',
        'mentor' => 'Nigar Qasımova (Product Designer)',
        'img' => 'https://images.unsplash.com/photo-1581291518857-4e27b48ff24e?w=600&q=80',
        'video' => '../../assets/videos/demo1.mp4',
        'syllabus' => ['Design Thinking & User Research', 'Figma Mastery & Component Architecture', 'Interactive Prototyping & Micro-interactions', 'Design Systems for Scale']
    ],
    [
        'id' => 3,
        'cat' => 'data',
        'title' => [
            'az' => 'Süni İntellekt & Python Data Science',
            'en' => 'AI Engineering & Python Data Science',
            'tr' => 'Yapay Zeka & Python Veri Bilimi',
            'ru' => 'Инженерия ИИ и Data Science на Python'
        ],
        'desc' => 'Python, Pandas, Machine Learning, Deep Learning, LLM inteqrasiyaları və OpenAI API.',
        'lessons' => 56,
        'hours' => 110,
        'price' => 420,
        'rating' => '4.98',
        'mentor' => 'Fərid Rüstəmov (AI Researcher)',
        'img' => 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?w=600&q=80',
        'video' => '../../assets/videos/demo3.mp4',
        'syllabus' => ['Python Data Foundations', 'Statistical Modeling & Scikit-Learn', 'Neural Networks & PyTorch', 'Building LLM Apps with LangChain']
    ],
    [
        'id' => 4,
        'cat' => 'dev',
        'title' => [
            'az' => 'Mobil Tətbiq Hazırlanması (Flutter & Dart)',
            'en' => 'Mobile App Development with Flutter',
            'tr' => 'Flutter & Dart ile Mobil Uygulama',
            'ru' => 'Разработка мобильных приложений на Flutter'
        ],
        'desc' => 'iOS və Android üçün eyni kod bazası ilə müasir, yüksək performanslı mobil tətbiqlər yaradın.',
        'lessons' => 52,
        'hours' => 95,
        'price' => 350,
        'rating' => '4.89',
        'mentor' => 'Rəşad Nəsirov (Mobile Architect)',
        'img' => 'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=600&q=80',
        'video' => '../../assets/videos/demo2.mp4',
        'syllabus' => ['Dart Programming & Flutter Widgets', 'State Management (Bloc & Riverpod)', 'Firebase Backend & Push Notifications', 'App Store & Google Play Publishing']
    ],
    [
        'id' => 5,
        'cat' => 'marketing',
        'title' => [
            'az' => 'Praktiki Rəqəmsal Marketinq & SMM Pro',
            'en' => 'Growth & Performance Marketing Pro',
            'tr' => 'Dijital Pazarlama & Performans Reklamcılığı',
            'ru' => 'Digital-маркетинг и Таргетированная реклама'
        ],
        'desc' => 'Meta Ads, Google Ads, TikTok Business, SEO optimizasiyası və qabaqcıl analitika sistemləri.',
        'lessons' => 40,
        'hours' => 75,
        'price' => 260,
        'rating' => '4.88',
        'mentor' => 'Günel İbrahimova (CMO)',
        'img' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&q=80',
        'video' => '../../assets/videos/demo3.mp4',
        'syllabus' => ['Meta Ads Architectures', 'Google Search & YouTube Campaigns', 'Conversion Rate Optimization (CRO)', 'Advanced Google Analytics 4']
    ],
    [
        'id' => 6,
        'cat' => 'data',
        'title' => [
            'az' => 'Kibertəhlükəsizlik & Ethical Hacking',
            'en' => 'Cybersecurity & Ethical Hacking',
            'tr' => 'Siber Güvenlik & Beyaz Şapkalı Hacker',
            'ru' => 'Кибербезопасность и этичный хакинг'
        ],
        'desc' => 'Şəbəkə təhlükəsizliyi, zəifliklərin aşkarlanması, penetrasiya testləri və təhlükəsizlik auditi.',
        'lessons' => 50,
        'hours' => 100,
        'price' => 390,
        'rating' => '4.94',
        'mentor' => 'Tural Vəliyev (Security Engineer)',
        'img' => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=600&q=80',
        'video' => '../../assets/videos/demo4.mp4',
        'syllabus' => ['Linux & Network Fundamentals', 'Web Vulnerability Assessment (OWASP)', 'Penetration Testing with Kali Linux', 'Incident Response & Hardening']
    ],
];

$instructors = [
    ['name' => 'Elmir Həsənov', 'role' => 'Senior Fullstack Engineer', 'exp' => 9, 'photo' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?w=400&q=80', 'tags' => 'JavaScript, React, Node.js, PostgreSQL'],
    ['name' => 'Nigar Qasımova', 'role' => 'Lead Product Designer', 'exp' => 7, 'photo' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=400&q=80', 'tags' => 'UI/UX, Figma, Design Systems'],
    ['name' => 'Fərid Rüstəmov', 'role' => 'AI Researcher', 'exp' => 8, 'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&q=80', 'tags' => 'Python, ML, Deep Learning, LLM'],
    ['name' => 'Rəşad Nəsirov', 'role' => 'Mobile Architect', 'exp' => 8, 'photo' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=400&q=80', 'tags' => 'Flutter, Dart, Firebase'],
    ['name' => 'Günel İbrahimova', 'role' => 'Marketing Director (CMO)', 'exp' => 10, 'photo' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=400&q=80', 'tags' => 'Meta Ads, Google Ads, SEO, Analytics'],
    ['name' => 'Tural Vəliyev', 'role' => 'Security Engineer', 'exp' => 9, 'photo' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=400&q=80', 'tags' => 'Cybersecurity, OWASP, Kali Linux'],
];

$bundles = [
    ['key' => 'bundle_1', 'featured' => false, 'old' => 700, 'new' => 540, 'save' => 160, 'features' => ['bundle_1_f1', 'bundle_1_f2', 'bundle_1_f3']],
    ['key' => 'bundle_2', 'featured' => true, 'old' => 1380, 'new' => 890, 'save' => 490, 'features' => ['bundle_2_f1', 'bundle_2_f2', 'bundle_2_f3', 'bundle_2_f4']],
    ['key' => 'bundle_3', 'featured' => false, 'old' => 2580, 'new' => 1490, 'save' => 1090, 'features' => ['bundle_3_f1', 'bundle_3_f2', 'bundle_3_f3', 'bundle_3_f4']],
];

$boardStudents = [
    ['rank' => 1, 'name' => 'Aynur Məmmədova', 'course' => 'Fullstack JavaScript', 'score' => '296 / 300', 'role' => 'Frontend Engineer @ PASHA Bank', 'photo' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&q=80', 'quote' => 'rev_1_text'],
    ['rank' => 2, 'name' => 'Tural Rzayev', 'course' => 'Süni İntellekt & Data Science', 'score' => '294 / 300', 'role' => 'Data Analyst @ Azercell', 'photo' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=400&q=80', 'quote' => 'rev_3_text'],
    ['rank' => 3, 'name' => 'Leyla Məmmədli', 'course' => 'UI/UX & Məhsul Dizaynı', 'score' => '291 / 300', 'role' => 'Product Designer @ Freelance', 'photo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=400&q=80', 'quote' => 'board_q4'],
    ['rank' => 4, 'name' => 'Murad Kazımzadə', 'course' => 'UI/UX & Məhsul Dizaynı', 'score' => '289 / 300', 'role' => 'Product Designer @ Freelance Pro', 'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&q=80', 'quote' => 'rev_2_text'],
    ['rank' => 5, 'name' => 'Rəvan Əliyev', 'course' => 'Kibertəhlükəsizlik & Ethical Hacking', 'score' => '287 / 300', 'role' => 'Junior Security Analyst', 'photo' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=400&q=80', 'quote' => 'board_q5'],
    ['rank' => 6, 'name' => 'Zeynəb Qasımova', 'course' => 'Rəqəmsal Marketinq & SMM Pro', 'score' => '285 / 300', 'role' => 'SMM Specialist @ Agency', 'photo' => 'https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?w=400&q=80', 'quote' => 'board_q6'],
];

$subjectCats = [
    'dev' => ['courses' => [], 'topics' => []],
    'design' => ['courses' => [], 'topics' => []],
    'data' => ['courses' => [], 'topics' => []],
    'marketing' => ['courses' => [], 'topics' => []],
];
foreach ($courses as $c) {
    if (isset($subjectCats[$c['cat']])) {
        $subjectCats[$c['cat']]['courses'][] = $c;
    }
}

$examSubjects = sky_edu_exam_subjects();
$examBoard = sky_edu_exam_leaderboard();

$examClient = [];
foreach ($examSubjects as $ek => $es) {
    $clientQuestions = [];
    foreach ($es['questions'] as $eq) {
        $clientQuestions[] = ['q' => $eq['q'], 'options' => $eq['options']];
    }
    $examClient[$ek] = ['minutes' => (int) $es['minutes'], 'questions' => $clientQuestions];
}
$examBoardPublic = [];
foreach (array_slice($examBoard, 0, 20) as $br) {
    $examBoardPublic[] = [
        'id' => $br['id'], 'rank' => $br['rank'], 'name' => $br['name'], 'subject' => $br['subject'],
        'score' => $br['score'], 'total' => $br['total'], 'percent' => $br['percent'], 'at' => $br['at'],
    ];
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($t['brand_name']) ?> — <?= e($t['brand_tag']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --sky-bg: #001a1a;
      --sky-card: #002727;
      --sky-card-hover: #003636;
      --neon-cyan: #00FFFF;
      --neon-glow: rgba(0, 255, 255, 0.35);
      --purple-accent: #8b5cf6;
      --amber: #f59e0b;
      --emerald: #10b981;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --border-glass: rgba(0, 255, 255, 0.16);
      --font-heading: 'Outfit', sans-serif;
      --font-body: 'Plus Jakarta Sans', sans-serif;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      background-color: var(--sky-bg);
      background-image: 
        radial-gradient(circle at 10% 20%, rgba(0, 255, 255, 0.08) 0%, transparent 40%),
        radial-gradient(circle at 85% 70%, rgba(139, 92, 246, 0.08) 0%, transparent 45%);
      color: var(--text-main);
      font-family: var(--font-body);
      line-height: 1.6;
      overflow-x: hidden;
    }
    a { color: inherit; text-decoration: none; }
    button { font-family: inherit; cursor: pointer; border: none; }

    /* Top Skyweb Demo Bar */
    .sky-demo-bar {
      background: linear-gradient(90deg, #001010 0%, #002828 50%, #001010 100%);
      border-bottom: 1px solid var(--border-glass);
      padding: 8px 16px;
      font-size: 13px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 1000;
      backdrop-filter: blur(10px);
    }
    .demo-pill {
      background: rgba(0, 255, 255, 0.15);
      color: var(--neon-cyan);
      border: 1px solid var(--neon-cyan);
      padding: 2px 8px;
      border-radius: 999px;
      font-weight: 800;
      font-size: 11px;
    }
    .demo-back-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--neon-cyan);
      font-weight: 600;
    }
    .demo-back-btn:hover { text-shadow: 0 0 10px var(--neon-cyan); }

    /* Navbar */
    .navbar {
      max-width: 1240px;
      margin: 0 auto;
      padding: 20px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      font-family: var(--font-heading);
      font-weight: 800;
      font-size: 26px;
      color: #fff;
    }
    .brand svg { color: var(--neon-cyan); filter: drop-shadow(0 0 8px var(--neon-cyan)); }
    .nav-menu { display: flex; gap: 20px; list-style: none; font-size: 14px; font-weight: 600; }
    .nav-menu a { color: var(--text-muted); transition: color 0.2s; }
    .nav-menu a:hover { color: var(--neon-cyan); }
    .btn-nav-enroll {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 800;
      padding: 10px 24px;
      border-radius: 999px;
      box-shadow: 0 0 20px var(--neon-glow);
      transition: all 0.2s;
    }
    .btn-nav-enroll:hover { transform: translateY(-2px); box-shadow: 0 0 30px var(--neon-cyan); }

    .container { max-width: 1240px; margin: 0 auto; padding: 0 24px; }

    /* Hero */
    .hero {
      margin: 20px auto 60px;
      background: linear-gradient(135deg, rgba(0, 36, 36, 0.85) 0%, rgba(0, 18, 18, 0.95) 100%);
      border: 1px solid var(--border-glass);
      border-radius: 28px;
      padding: 60px 48px;
      display: grid;
      grid-template-columns: 1.2fr 0.8fr;
      gap: 40px;
      align-items: center;
      box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    }
    .hero-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(0, 255, 255, 0.12);
      border: 1px solid var(--neon-cyan);
      color: var(--neon-cyan);
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      letter-spacing: 0.5px;
      margin-bottom: 20px;
    }
    .hero h1 {
      font-family: var(--font-heading);
      font-size: clamp(34px, 5vw, 54px);
      line-height: 1.15;
      font-weight: 900;
      margin-bottom: 16px;
    }
    .hero h1 span {
      background: linear-gradient(90deg, #fff 0%, var(--neon-cyan) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .hero p { color: var(--text-muted); font-size: 16px; margin-bottom: 32px; max-width: 520px; }
    .hero-actions { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 40px; }
    .btn-hero-primary {
      background: linear-gradient(135deg, var(--neon-cyan), #00e5ff);
      color: #000;
      font-weight: 800;
      font-size: 15px;
      padding: 14px 32px;
      border-radius: 999px;
      box-shadow: 0 0 25px var(--neon-glow);
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s;
    }
    .btn-hero-primary:hover { transform: translateY(-3px); box-shadow: 0 0 35px var(--neon-cyan); }
    .btn-hero-outline {
      background: rgba(255,255,255,0.06);
      border: 1px solid var(--border-glass);
      color: #fff;
      font-weight: 700;
      padding: 14px 28px;
      border-radius: 999px;
      transition: all 0.3s;
    }
    .btn-hero-outline:hover { background: rgba(0,255,255,0.15); border-color: var(--neon-cyan); }

    .hero-stats {
      display: flex;
      gap: 28px;
      padding-top: 28px;
      border-top: 1px solid rgba(255,255,255,0.08);
    }
    .hero-stat-num { font-size: 22px; font-weight: 800; color: var(--neon-cyan); font-family: var(--font-heading); }
    .hero-stat-label { font-size: 13px; color: var(--text-muted); }

    .hero-video-card {
      position: relative;
      border-radius: 20px;
      overflow: hidden;
      border: 1px solid var(--border-glass);
      box-shadow: 0 15px 35px rgba(0,0,0,0.6);
      cursor: pointer;
    }
    .hero-video-card img { width: 100%; height: 320px; object-fit: cover; display: block; filter: brightness(0.85); transition: transform 0.4s; }
    .hero-video-card:hover img { transform: scale(1.05); }
    .play-btn-circle {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 68px;
      height: 68px;
      background: rgba(0, 255, 255, 0.9);
      color: #000;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 0 30px var(--neon-cyan);
      transition: all 0.3s;
    }
    .hero-video-card:hover .play-btn-circle { transform: translate(-50%, -50%) scale(1.15); }

    /* Section Head */
    .section-head { text-align: center; margin-bottom: 36px; }
    .section-head h2 { font-family: var(--font-heading); font-size: 32px; font-weight: 800; color: #fff; }
    .section-head p { color: var(--text-muted); font-size: 15px; margin-top: 4px; }

    /* Category Filter Tabs */
    .filter-tabs {
      display: flex;
      justify-content: center;
      gap: 10px;
      overflow-x: auto;
      padding-bottom: 10px;
      margin-bottom: 36px;
    }
    .tab-pill {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      color: var(--text-muted);
      padding: 10px 22px;
      border-radius: 999px;
      font-weight: 700;
      font-size: 14px;
      white-space: nowrap;
      transition: all 0.2s;
    }
    .tab-pill.active, .tab-pill:hover {
      background: var(--neon-cyan);
      color: #000;
      border-color: var(--neon-cyan);
      box-shadow: 0 0 15px var(--neon-glow);
    }

    /* Course Cards Grid */
    .courses-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: 28px;
      margin-bottom: 80px;
    }
    .course-card {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 22px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: all 0.3s;
    }
    .course-card:hover {
      transform: translateY(-6px);
      border-color: var(--neon-cyan);
      box-shadow: 0 15px 35px rgba(0, 255, 255, 0.15);
    }
    .course-thumb {
      height: 190px;
      position: relative;
      overflow: hidden;
    }
    .course-thumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.4s;
    }
    .course-card:hover .course-thumb img { transform: scale(1.08); }
    .course-rating {
      position: absolute;
      bottom: 12px;
      left: 12px;
      background: rgba(0, 20, 20, 0.85);
      backdrop-filter: blur(8px);
      border: 1px solid var(--border-glass);
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .course-rating svg { color: var(--amber); }

    .course-body { padding: 22px; display: flex; flex-direction: column; flex: 1; }
    .course-meta {
      display: flex;
      gap: 12px;
      font-size: 12px;
      color: var(--neon-cyan);
      font-weight: 700;
      margin-bottom: 10px;
    }
    .course-title {
      font-family: var(--font-heading);
      font-size: 18px;
      font-weight: 800;
      color: #fff;
      line-height: 1.35;
      margin-bottom: 10px;
    }
    .course-desc { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; flex: 1; }
    .course-mentor {
      font-size: 13px;
      color: #cbd5e1;
      display: flex;
      align-items: center;
      gap: 6px;
      margin-bottom: 16px;
      padding-bottom: 14px;
      border-bottom: 1px solid rgba(255,255,255,0.06);
    }

    .course-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .course-price { font-size: 22px; font-weight: 800; color: #fff; font-family: var(--font-heading); }
    .course-btns { display: flex; gap: 8px; }
    .btn-preview-sm {
      background: rgba(255,255,255,0.06);
      border: 1px solid var(--border-glass);
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      padding: 8px 14px;
      border-radius: 10px;
      transition: all 0.2s;
    }
    .btn-preview-sm:hover { border-color: var(--neon-cyan); color: var(--neon-cyan); }
    .btn-enroll-sm {
      background: var(--neon-cyan);
      color: #000;
      font-size: 13px;
      font-weight: 800;
      padding: 8px 16px;
      border-radius: 10px;
      box-shadow: 0 0 15px var(--neon-glow);
      transition: all 0.2s;
    }
    .btn-enroll-sm:hover { transform: translateY(-2px); box-shadow: 0 0 25px var(--neon-cyan); }

    /* Pricing Plans */
    .pricing-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 28px;
      margin-bottom: 80px;
    }
    .pricing-card {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 22px;
      padding: 36px 28px;
      display: flex;
      flex-direction: column;
      position: relative;
      transition: all 0.3s;
    }
    .pricing-card.featured {
      background: linear-gradient(180deg, #003636 0%, #002222 100%);
      border-color: var(--neon-cyan);
      box-shadow: 0 15px 40px rgba(0, 255, 255, 0.18);
    }
    .pricing-badge {
      position: absolute;
      top: -12px;
      left: 50%;
      transform: translateX(-50%);
      background: var(--neon-cyan);
      color: #000;
      font-weight: 900;
      font-size: 11px;
      padding: 3px 12px;
      border-radius: 999px;
    }
    .pricing-card h3 { font-family: var(--font-heading); font-size: 22px; font-weight: 800; color: #fff; margin-bottom: 12px; }
    .price-num { font-size: 42px; font-weight: 900; color: #fff; font-family: var(--font-heading); margin-bottom: 24px; }
    .price-features { list-style: none; margin-bottom: 32px; flex: 1; display: flex; flex-direction: column; gap: 12px; }
    .price-features li { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #cbd5e1; }
    .price-features svg { color: var(--emerald); flex-shrink: 0; }
    .btn-plan {
      background: rgba(255,255,255,0.08);
      border: 1px solid var(--border-glass);
      color: #fff;
      font-weight: 800;
      padding: 12px;
      border-radius: 12px;
      text-align: center;
      transition: all 0.2s;
    }
    .pricing-card.featured .btn-plan, .btn-plan:hover {
      background: var(--neon-cyan);
      color: #000;
      border-color: var(--neon-cyan);
      box-shadow: 0 0 15px var(--neon-glow);
    }

    /* Reviews Section */
    .reviews-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 24px;
      margin-bottom: 80px;
    }
    .review-card {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 20px;
      padding: 28px;
    }
    .review-stars { color: var(--amber); margin-bottom: 12px; font-size: 14px; }
    .review-text { font-size: 14px; color: #cbd5e1; margin-bottom: 20px; font-style: italic; }
    .review-user { display: flex; align-items: center; gap: 12px; }
    .review-avatar { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; }
    .review-name { font-weight: 700; color: #fff; font-size: 14px; }
    .review-role { font-size: 12px; color: var(--neon-cyan); }

    /* Form Section */
    .enroll-section {
      background: linear-gradient(135deg, #002d2d 0%, #001919 100%);
      border: 1px solid var(--border-glass);
      border-radius: 24px;
      padding: 48px;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 40px;
      align-items: center;
      margin-bottom: 80px;
    }
    .enroll-form { display: flex; flex-direction: column; gap: 16px; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label { font-size: 13px; font-weight: 700; color: #cbd5e1; }
    .form-group input, .form-group select {
      background: rgba(0, 18, 18, 0.7);
      border: 1px solid var(--border-glass);
      padding: 12px 16px;
      border-radius: 10px;
      color: #fff;
      font-family: inherit;
      outline: none;
    }
    .form-group input:focus, .form-group select:focus {
      border-color: var(--neon-cyan);
      box-shadow: 0 0 15px rgba(0, 255, 255, 0.25);
    }
    .btn-submit-enroll {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 900;
      padding: 14px;
      border-radius: 12px;
      margin-top: 10px;
      box-shadow: 0 0 20px var(--neon-glow);
      transition: all 0.2s;
    }
    .btn-submit-enroll:hover { transform: translateY(-2px); box-shadow: 0 0 30px var(--neon-cyan); }

    /* Video Preview Modal */
    .modal-overlay {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0,0,0,0.8);
      backdrop-filter: blur(6px);
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .modal-overlay.active { display: flex; }
    .modal-box {
      background: #002424;
      border: 1px solid var(--border-glass);
      border-radius: 20px;
      max-width: 650px;
      width: 100%;
      overflow: hidden;
      box-shadow: 0 25px 60px rgba(0,0,0,0.8);
      position: relative;
    }
    .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--border-glass);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .modal-close { background: none; color: #fff; font-size: 24px; }
    .modal-player-mockup {
      height: 260px;
      background: #001212;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .modal-player-mockup img { width: 100%; height: 100%; object-fit: cover; opacity: 0.6; }
    .modal-body { padding: 24px; }
    .modal-syllabus-list { margin: 12px 0 20px 18px; color: #cbd5e1; font-size: 14px; }
    .modal-syllabus-list li { margin-bottom: 6px; }

    /* Floating WhatsApp Button */
    .float-wa {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: #25d366;
      color: #fff;
      width: 58px;
      height: 58px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4);
      z-index: 999;
      transition: all 0.3s;
    }
    .float-wa:hover { transform: scale(1.1); box-shadow: 0 10px 30px rgba(37, 211, 102, 0.7); }

    /* Footer */
    footer {
      background: #001111;
      border-top: 1px solid var(--border-glass);
      padding: 40px 24px 24px;
      text-align: center;
    }
    footer p { color: var(--text-muted); font-size: 13px; margin-bottom: 6px; }

    /* Subjects */
    .subjects-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; margin-bottom: 80px; }
    .subject-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; padding: 24px; display: flex; flex-direction: column; transition: all .3s; }
    .subject-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,255,255,.12); }
    .subject-card h3 { font-family: var(--font-heading); font-size: 18px; font-weight: 800; margin-bottom: 6px; }
    .subject-card .subject-price { color: var(--neon-cyan); font-weight: 800; font-size: 14px; margin-bottom: 14px; }
    .subject-topics { list-style: none; display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; flex: 1; }
    .subject-topics li { font-size: 13px; color: #cbd5e1; display: flex; gap: 8px; align-items: flex-start; }
    .subject-topics li::before { content: '✓'; color: var(--emerald); font-weight: 800; flex-shrink: 0; }
    .subject-courses { font-size: 12px; color: var(--text-muted); margin-bottom: 14px; line-height: 1.5; }
    .btn-subject { background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-weight: 700; padding: 9px 14px; border-radius: 10px; text-align: center; font-size: 13px; }
    .btn-subject:hover { background: var(--neon-cyan); color: #000; }

    /* Instructors */
    .instructors-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 24px; margin-bottom: 80px; }
    .instructor-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; overflow: hidden; transition: all .3s; display: flex; flex-direction: column; }
    .instructor-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,255,255,.12); }
    .instructor-photo { width: 100%; height: 210px; object-fit: cover; display: block; }
    .instructor-body { padding: 20px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .instructor-name { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .instructor-role { color: var(--neon-cyan); font-size: 13px; font-weight: 700; }
    .instructor-exp { color: var(--text-muted); font-size: 13px; }
    .mentor-tags { margin-top: 8px; font-size: 12px; color: #cbd5e1; border-top: 1px solid rgba(255,255,255,.06); padding-top: 10px; line-height: 1.6; }

    /* Bundles */
    .bundles-wrap { margin-bottom: 80px; }
    .bundles-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; align-items: stretch; }
    .bundle-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 22px; padding: 30px 24px; display: flex; flex-direction: column; position: relative; transition: all .3s; }
    .bundle-card.featured { background: linear-gradient(180deg, #003636 0%, #002222 100%); border-color: var(--neon-cyan); box-shadow: 0 15px 40px rgba(0,255,255,.18); }
    .bundle-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: linear-gradient(90deg, var(--amber), #fbbf24); color: #001a1a; font-weight: 900; font-size: 11px; padding: 4px 14px; border-radius: 999px; white-space: nowrap; letter-spacing: .5px; }
    .bundle-card h3 { font-family: var(--font-heading); font-size: 21px; font-weight: 800; margin-bottom: 4px; }
    .bundle-desc { color: var(--neon-cyan); font-size: 13px; font-weight: 700; margin-bottom: 16px; }
    .bundle-prices { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
    .bundle-new { font-family: var(--font-heading); font-size: 38px; font-weight: 900; color: #fff; }
    .bundle-old { color: var(--text-muted); text-decoration: line-through; font-size: 15px; }
    .bundle-save { display: inline-block; align-self: flex-start; background: rgba(16,185,129,.15); color: #34d399; border: 1px solid rgba(16,185,129,.35); font-size: 12px; font-weight: 800; padding: 3px 10px; border-radius: 999px; margin-bottom: 18px; }
    .bundle-features { list-style: none; display: flex; flex-direction: column; gap: 11px; margin-bottom: 26px; flex: 1; }
    .bundle-features li { display: flex; gap: 8px; font-size: 14px; color: #cbd5e1; align-items: flex-start; }
    .bundle-features li::before { content: '✓'; color: var(--emerald); font-weight: 800; flex-shrink: 0; }
    .bundle-note { text-align: center; color: var(--text-muted); font-size: 13px; margin-top: 18px; }

    /* How it works + services */
    .how-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 32px; }
    .how-step { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; padding: 24px; position: relative; }
    .step-num { width: 38px; height: 38px; border-radius: 50%; background: var(--neon-cyan); color: #001a1a; font-family: var(--font-heading); font-weight: 900; font-size: 17px; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; box-shadow: 0 0 16px var(--neon-glow); }
    .how-step h3 { font-family: var(--font-heading); font-size: 17px; font-weight: 800; margin-bottom: 8px; }
    .how-step p { color: var(--text-muted); font-size: 13px; }
    .services-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 80px; }
    .service-card { background: linear-gradient(135deg, rgba(0,255,255,.07), rgba(0,39,39,.8)); border: 1px solid var(--border-glass); border-radius: 18px; padding: 22px; }
    .service-icon { font-size: 24px; margin-bottom: 10px; }
    .service-card h3 { font-family: var(--font-heading); font-size: 16px; font-weight: 800; margin-bottom: 6px; }
    .service-card p { color: var(--text-muted); font-size: 13px; }

    /* Students board */
    .board-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 80px; }
    .student-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; transition: all .3s; }
    .student-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); }
    .student-photo-wrap { position: relative; height: 210px; overflow: hidden; }
    .student-photo { width: 100%; height: 100%; object-fit: cover; display: block; }
    .student-rank { position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #001a1a; font-weight: 900; font-size: 13px; padding: 5px 12px; border-radius: 999px; box-shadow: 0 4px 14px rgba(0,0,0,.4); }
    .student-score-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(0,20,20,.88); border: 1px solid var(--neon-cyan); color: var(--neon-cyan); font-weight: 800; font-size: 13px; padding: 5px 11px; border-radius: 10px; backdrop-filter: blur(6px); }
    .student-body { padding: 20px; display: flex; flex-direction: column; gap: 5px; flex: 1; }
    .student-name { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .student-course { color: var(--neon-cyan); font-size: 12px; font-weight: 700; }
    .student-role { color: var(--text-muted); font-size: 12px; }
    .student-quote { margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,.06); color: #cbd5e1; font-size: 13px; font-style: italic; }

    /* Exam section */
    .exam-wrap { background: linear-gradient(135deg, #002d2d 0%, #001919 100%); border: 1px solid var(--border-glass); border-radius: 26px; padding: 40px; margin-bottom: 80px; }
    .exam-subjects { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 26px; }
    .exam-subject-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 18px; padding: 20px; text-align: left; color: #fff; transition: all .2s; display: flex; flex-direction: column; gap: 8px; }
    .exam-subject-card:hover, .exam-subject-card.active { border-color: var(--neon-cyan); box-shadow: 0 0 20px rgba(0,255,255,.15); }
    .exam-subject-card.active { background: rgba(0,255,255,.08); }
    .exam-subject-icon { font-size: 24px; }
    .exam-subject-title { font-family: var(--font-heading); font-weight: 800; font-size: 15px; line-height: 1.35; }
    .exam-subject-meta { font-size: 12px; color: var(--text-muted); }
    .exam-hidden { display: none !important; }
    .exam-reg { background: rgba(0,18,18,.65); border: 1px solid var(--border-glass); border-radius: 20px; padding: 26px; }
    .exam-reg h3 { font-family: var(--font-heading); font-size: 20px; font-weight: 800; margin-bottom: 4px; }
    .exam-reg p { color: var(--text-muted); font-size: 14px; margin-bottom: 16px; }
    .exam-reg-selected { display: inline-block; background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-size: 13px; font-weight: 700; padding: 6px 12px; border-radius: 999px; margin-bottom: 16px; }
    .exam-reg-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 14px; align-items: end; }
    .exam-field { display: flex; flex-direction: column; gap: 6px; }
    .exam-field label { font-size: 13px; font-weight: 700; color: #cbd5e1; }
    .exam-field input { background: rgba(0,18,18,.7); border: 1px solid var(--border-glass); padding: 12px 14px; border-radius: 10px; color: #fff; font-family: inherit; outline: none; min-width: 0; }
    .exam-field input:focus { border-color: var(--neon-cyan); box-shadow: 0 0 15px rgba(0,255,255,.25); }
    .exam-err { color: #fca5a5; font-size: 13px; margin-top: 10px; min-height: 18px; }
    .exam-runner { background: rgba(0,18,18,.7); border: 1px solid var(--border-glass); border-radius: 20px; padding: 26px; }
    .exam-runner-head { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
    .exam-run-subject { font-family: var(--font-heading); font-weight: 800; font-size: 18px; }
    .exam-run-info { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .exam-pill { background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-weight: 800; font-size: 13px; padding: 7px 13px; border-radius: 999px; }
    .exam-pill.timer { color: #fff; min-width: 86px; text-align: center; }
    .exam-pill.timer.low { color: #fca5a5; border-color: #ef4444; }
    .exam-progress-bar { height: 7px; background: rgba(255,255,255,.08); border-radius: 999px; overflow: hidden; margin-bottom: 20px; }
    .exam-progress-fill { height: 100%; background: linear-gradient(90deg, var(--neon-cyan), #818cf8); border-radius: 999px; transition: width .25s; }
    .exam-question { font-family: var(--font-heading); font-size: 20px; font-weight: 800; line-height: 1.4; margin-bottom: 18px; }
    .exam-options { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 22px; }
    .exam-option { display: flex; align-items: center; gap: 10px; background: rgba(0,39,39,.7); border: 1px solid var(--border-glass); border-radius: 12px; padding: 13px 15px; color: #e2e8f0; font-size: 14px; cursor: pointer; transition: all .18s; text-align: left; }
    .exam-option:hover { border-color: var(--neon-cyan); }
    .exam-option.selected { border-color: var(--neon-cyan); background: rgba(0,255,255,.12); color: #fff; box-shadow: 0 0 14px rgba(0,255,255,.15); }
    .exam-option-letter { width: 26px; height: 26px; border-radius: 50%; border: 1px solid var(--border-glass); display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; flex-shrink: 0; }
    .exam-option.selected .exam-option-letter { background: var(--neon-cyan); color: #001a1a; border-color: var(--neon-cyan); }
    .exam-nav { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .exam-btn { border-radius: 12px; padding: 11px 22px; font-weight: 800; font-size: 14px; transition: all .2s; }
    .exam-btn-primary { background: var(--neon-cyan); color: #001a1a; box-shadow: 0 0 18px var(--neon-glow); }
    .exam-btn-primary:hover { transform: translateY(-2px); }
    .exam-btn-ghost { background: rgba(255,255,255,.06); border: 1px solid var(--border-glass); color: #fff; }
    .exam-btn-ghost:hover { border-color: var(--neon-cyan); }
    .exam-btn:disabled { opacity: .45; cursor: not-allowed; transform: none; }
    .result-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .result-head h3 { font-family: var(--font-heading); font-size: 24px; font-weight: 900; }
    .result-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px; }
    .result-stat { background: rgba(0,39,39,.75); border: 1px solid var(--border-glass); border-radius: 16px; padding: 18px; text-align: center; }
    .result-stat-num { font-family: var(--font-heading); font-size: 30px; font-weight: 900; color: var(--neon-cyan); line-height: 1.1; }
    .result-stat-lbl { color: var(--text-muted); font-size: 12px; margin-top: 4px; }
    .review-title { font-family: var(--font-heading); font-size: 18px; font-weight: 800; margin-bottom: 14px; }
    .review-list { display: flex; flex-direction: column; gap: 12px; margin-bottom: 22px; }
    .review-item { background: rgba(0,39,39,.6); border: 1px solid var(--border-glass); border-left: 4px solid var(--emerald); border-radius: 12px; padding: 16px; }
    .review-item.wrong { border-left-color: #ef4444; }
    .review-q { font-weight: 700; font-size: 14px; margin-bottom: 8px; }
    .review-line { font-size: 13px; color: #cbd5e1; margin-bottom: 3px; }
    .review-line b { color: #fff; }
    .review-line.ok b { color: #34d399; }
    .review-line.bad b { color: #fca5a5; }
    .review-explain { margin-top: 8px; font-size: 13px; color: var(--text-muted); border-top: 1px dashed rgba(255,255,255,.1); padding-top: 8px; }
    .exam-board { background: rgba(0,18,18,.65); border: 1px solid var(--border-glass); border-radius: 20px; padding: 26px; margin-top: 26px; }
    .exam-board-head { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .exam-board-head h3 { font-family: var(--font-heading); font-size: 20px; font-weight: 800; }
    .exam-board-head span { color: var(--text-muted); font-size: 13px; }
    .lb-scroll { overflow-x: auto; }
    .leaderboard-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 520px; }
    .leaderboard-table th { text-align: left; color: var(--text-muted); font-size: 12px; text-transform: uppercase; letter-spacing: .6px; padding: 10px 12px; border-bottom: 1px solid var(--border-glass); }
    .leaderboard-table td { padding: 11px 12px; border-bottom: 1px solid rgba(255,255,255,.05); color: #e2e8f0; }
    .leaderboard-table tr.me td { background: rgba(0,255,255,.08); color: #fff; font-weight: 700; }
    .lb-rank { display: inline-flex; width: 28px; height: 28px; border-radius: 50%; align-items: center; justify-content: center; background: rgba(255,255,255,.08); font-weight: 800; font-size: 12px; }
    .lb-rank.top1 { background: linear-gradient(135deg,#fbbf24,#f59e0b); color: #001a1a; }
    .lb-rank.top2 { background: #cbd5e1; color: #001a1a; }
    .lb-rank.top3 { background: #d97706; color: #fff; }
    .lb-empty { color: var(--text-muted); font-size: 14px; padding: 16px 0; }

    @media (max-width: 1050px) {
      .subjects-grid, .services-grid, .exam-subjects { grid-template-columns: repeat(2, 1fr); }
      .how-grid { grid-template-columns: repeat(2, 1fr); }
      .bundles-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 900px) {
      .nav-menu { display: none; }
      .hero { grid-template-columns: 1fr; padding: 32px 20px; }
      .hero-video-card { display: none; }
      .pricing-grid, .reviews-grid, .board-grid { grid-template-columns: 1fr; }
      .enroll-section { grid-template-columns: 1fr; padding: 28px 20px; }
      .exam-wrap { padding: 22px 16px; }
      .exam-reg-form { grid-template-columns: 1fr; }
      .exam-options { grid-template-columns: 1fr; }
      .result-stats { grid-template-columns: repeat(2, 1fr); }
      .section-head h2 { font-size: 26px; }
    }
    @media (max-width: 600px) {
      .subjects-grid, .services-grid, .how-grid { grid-template-columns: 1fr; }
      .exam-subjects { grid-template-columns: 1fr 1fr; }
      .courses-grid { grid-template-columns: 1fr; }
      .container { padding: 0 16px; }
      .exam-runner, .exam-reg, .exam-board { padding: 18px; }
      .exam-question { font-size: 17px; }
      .result-stat-num { font-size: 24px; }
    }
  </style>
  <link rel="stylesheet" href="assets/demo-kit.css">
  <?= render_i18n_script() ?>
  <script src="../../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
  <!-- Favicon (inline SVG) -->
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
</head>
<body data-dk-demo="education" data-dk-accent="#818cf8" data-dk-phone="994503936998" data-dk-sticky data-dk-action="submitEnroll" data-dk-sticky-label="Qeydiyyat">
  <script src="assets/demo-kit.js"></script>


  <!-- Skyweb Demo Top Bar -->
  <div class="sky-demo-bar">
    <div style="display: flex; align-items: center; gap: 8px;">
      <span class="demo-pill">DEMO</span>
      <span><?= e($t['banner_text']) ?></span>
    </div>
    <div style="display: flex; align-items: center; gap: 16px;">
      <a href="../../index.php?lang=<?= e($lang) ?>" class="demo-back-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
        <?= e($t['back_to_sky']) ?>
      </a>
    </div>
  </div>

  <!-- Navbar -->
  <header class="navbar">
    <a href="#" class="brand">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
      </svg>
      <?= e($t['brand_name']) ?>
    </a>
    <ul class="nav-menu">
      <li><a href="#courses"><?= e($t['nav_courses']) ?></a></li>
      <li><a href="#subjects"><?= e($t['nav_subjects']) ?></a></li>
      <li><a href="#mentors"><?= e($t['nav_mentors']) ?></a></li>
      <li><a href="#pricing"><?= e($t['nav_pricing']) ?></a></li>
      <li><a href="#exam"><?= e($t['nav_exam']) ?></a></li>
      <li><a href="#reviews"><?= e($t['nav_board']) ?></a></li>
    </ul>
    <a href="#enroll" class="btn-nav-enroll"><?= e($t['nav_enroll']) ?></a>
  </header>

  <main class="container">
    <!-- Hero Section -->
    <section class="hero">
      <div>
        <span class="hero-tag">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          <?= e($t['hero_badge']) ?>
        </span>
        <h1><?= e($t['hero_title_1']) ?><br><span><?= e($t['hero_title_2']) ?></span></h1>
        <p><?= e($t['hero_desc']) ?></p>

        <div class="hero-actions">
          <a href="#courses" class="btn-hero-primary">
            <?= e($t['hero_cta']) ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
          </a>
          <a href="#enroll" class="btn-hero-outline"><?= e($t['hero_trial']) ?></a>
        </div>

        <div class="hero-stats">
          <div>
            <div class="hero-stat-num"><?= e($t['stat_students']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_graduates']) ?></div>
          </div>
          <div>
            <div class="hero-stat-num"><?= e($t['stat_rating']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_satisfaction']) ?></div>
          </div>
          <div>
            <div class="hero-stat-num"><?= e($t['stat_hired']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_employed']) ?></div>
          </div>
        </div>
      </div>

      <div class="hero-video-card" onclick="openPreviewModal(1)">
        <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=800&q=80" alt="Online Learning">
        <div class="play-btn-circle">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
        </div>
      </div>
    </section>

    <!-- Course Catalog -->
    <section id="courses">
      <div class="section-head">
        <h2><?= e($t['courses_title']) ?></h2>
        <p><?= e($t['courses_sub']) ?></p>
      </div>

      <!-- Filter Tabs -->
      <div class="filter-tabs">
        <button class="tab-pill active" data-filter="all"><?= e($t['cat_all']) ?></button>
        <button class="tab-pill" data-filter="dev"><?= e($t['cat_dev']) ?></button>
        <button class="tab-pill" data-filter="design"><?= e($t['cat_design']) ?></button>
        <button class="tab-pill" data-filter="data"><?= e($t['cat_data']) ?></button>
        <button class="tab-pill" data-filter="marketing"><?= e($t['cat_marketing']) ?></button>
      </div>

      <!-- Course Cards -->
      <div class="courses-grid" id="coursesGrid">
        <?php foreach ($courses as $c): ?>
          <?php $ctitle = $c['title'][$lang] ?? $c['title']['az']; ?>
          <div class="course-card" data-cat="<?= e($c['cat']) ?>">
            <div class="course-thumb">
              <img src="<?= e($c['img']) ?>" alt="<?= e($ctitle) ?>" loading="lazy">
              <div class="course-rating">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <span><?= e($c['rating']) ?></span>
              </div>
            </div>
            <div class="course-body">
              <div class="course-meta">
                <span>📚 <?= e($c['lessons']) ?> <?= e($t['lessons_count']) ?></span>
                <span>⏱ <?= e($c['hours']) ?> <?= e($t['hours_count']) ?></span>
              </div>
              <h3 class="course-title"><?= e($ctitle) ?></h3>
              <p class="course-desc"><?= e($c['desc']) ?></p>
              <div class="course-mentor">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--neon-cyan)" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span><?= e($c['mentor']) ?></span>
              </div>
              <div class="course-footer">
                <div class="course-price"><?= e($c['price']) ?> ₼</div>
                <div class="course-btns">
                  <button class="btn-preview-sm" onclick="openPreviewModal(<?= $c['id'] ?>)"><?= e($t['btn_preview']) ?></button>
                  <a href="#enroll" class="btn-enroll-sm"><?= e($t['btn_enroll']) ?></a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Subjects Section -->
    <section id="subjects">
      <div class="section-head">
        <h2><?= e($t['subjects_title']) ?></h2>
        <p><?= e($t['subjects_sub']) ?></p>
      </div>
      <div class="subjects-grid">
        <?php foreach ($subjectCats as $catKey => $catData): ?>
          <?php if (!$catData['courses']) continue; ?>
          <?php
            $catTitle = $t['cat_' . $catKey] ?? $catKey;
            $firstCourse = $catData['courses'][0];
            $catCourseNames = [];
            $catPrices = [];
            foreach ($catData['courses'] as $cc) {
                $catCourseNames[] = $cc['title'][$lang] ?? $cc['title']['az'];
                $catPrices[] = (int) $cc['price'];
            }
            $minPrice = min($catPrices);
          ?>
          <div class="subject-card">
            <h3><?= e($catTitle) ?></h3>
            <div class="subject-price"><?= e($t['subj_from']) ?>: <?= e($minPrice) ?> ₼</div>
            <div class="subject-courses"><?= e(implode(' · ', $catCourseNames)) ?></div>
            <ul class="subject-topics">
              <?php foreach ($firstCourse['syllabus'] as $topic): ?>
                <li><?= e($topic) ?></li>
              <?php endforeach; ?>
            </ul>
            <a href="#exam" class="btn-subject" onclick="pickExamSubject('<?= e($catKey) ?>')"><?= e($t['exam_start']) ?></a>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Instructors Section -->
    <section id="mentors">
      <div class="section-head">
        <h2><?= e($t['instructors_title']) ?></h2>
        <p><?= e($t['instructors_sub']) ?></p>
      </div>
      <div class="instructors-grid">
        <?php foreach ($instructors as $ins): ?>
          <div class="instructor-card">
            <img class="instructor-photo" src="<?= e($ins['photo']) ?>" alt="<?= e($ins['name']) ?>" loading="lazy">
            <div class="instructor-body">
              <div class="instructor-name"><?= e($ins['name']) ?></div>
              <div class="instructor-role"><?= e($ins['role']) ?></div>
              <div class="instructor-exp"><?= e($ins['exp']) ?> <?= e($t['mentor_exp']) ?></div>
              <div class="mentor-tags"><strong><?= e($t['mentor_courses']) ?>:</strong> <?= e($ins['tags']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Pricing Section -->
    <section id="pricing">
      <div class="section-head">
        <h2><?= e($t['pricing_title']) ?></h2>
        <p><?= e($t['pricing_sub']) ?></p>
      </div>

      <div class="pricing-grid">
        <!-- Single Course -->
        <div class="pricing-card">
          <h3><?= e($t['plan_standard']) ?></h3>
          <div class="price-num">290 ₼</div>
          <ul class="price-features">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Seçilmiş 1 kursa ömürlük giriş</li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Bütün video dərslər və kod nümunələri</li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Bitirmə sertifikatı</li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>

        <!-- Career Bootcamp (Featured) -->
        <div class="pricing-card featured">
          <span class="pricing-badge"><?= e($t['plan_best']) ?></span>
          <h3><?= e($t['plan_bootcamp']) ?></h3>
          <div class="price-num" style="color:var(--neon-cyan);">690 ₼</div>
          <ul class="price-features">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_mentor']) ?></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_portfolio']) ?></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_intern']) ?></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_cv']) ?></li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>

        <!-- VIP 1-on-1 -->
        <div class="pricing-card">
          <h3><?= e($t['plan_vip']) ?></h3>
          <div class="price-num">1,200 ₼</div>
          <ul class="price-features">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_vip_hours']) ?></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_vip_feedback']) ?></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= e($t['plan_feat_vip_rec']) ?></li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>
      </div>
    </section>

    <!-- Discount Bundles -->
    <section id="bundles" class="bundles-wrap">
      <div class="section-head">
        <h2><?= e($t['bundles_title']) ?></h2>
        <p><?= e($t['bundles_sub']) ?></p>
      </div>
      <div class="bundles-grid">
        <?php foreach ($bundles as $b): ?>
          <?php
            $bName = $t[$b['key'] . '_name'];
            $bDesc = $t[$b['key'] . '_desc'];
          ?>
          <div class="bundle-card<?= $b['featured'] ? ' featured' : '' ?>">
            <span class="bundle-badge"><?= e($t['bundle_offer']) ?></span>
            <h3><?= e($bName) ?></h3>
            <div class="bundle-desc"><?= e($bDesc) ?></div>
            <div class="bundle-prices">
              <span class="bundle-new"><?= e($b['new']) ?> ₼</span>
              <span class="bundle-old"><?= e($t['bundle_old']) ?>: <?= e($b['old']) ?> ₼</span>
            </div>
            <span class="bundle-save"><?= e($t['bundle_save']) ?>: <?= e($b['save']) ?> ₼</span>
            <ul class="bundle-features">
              <?php foreach ($b['features'] as $fk): ?>
                <li><?= e($t[$fk]) ?></li>
              <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-plan" onclick="submitBundle('<?= e($bName) ?>')"><?= e($t['bundle_choose']) ?></button>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="bundle-note"><?= e($t['bundle_note']) ?></p>
    </section>

    <!-- How it works + Services -->
    <section id="how">
      <div class="section-head">
        <h2><?= e($t['how_title']) ?></h2>
        <p><?= e($t['how_sub']) ?></p>
      </div>
      <div class="how-grid">
        <div class="how-step"><div class="step-num">1</div><h3><?= e($t['step_1_t']) ?></h3><p><?= e($t['step_1_d']) ?></p></div>
        <div class="how-step"><div class="step-num">2</div><h3><?= e($t['step_2_t']) ?></h3><p><?= e($t['step_2_d']) ?></p></div>
        <div class="how-step"><div class="step-num">3</div><h3><?= e($t['step_3_t']) ?></h3><p><?= e($t['step_3_d']) ?></p></div>
        <div class="how-step"><div class="step-num">4</div><h3><?= e($t['step_4_t']) ?></h3><p><?= e($t['step_4_d']) ?></p></div>
      </div>
      <div class="section-head" style="margin-top:10px;">
        <h2><?= e($t['services_title']) ?></h2>
        <p><?= e($t['services_sub']) ?></p>
      </div>
      <div class="services-grid">
        <div class="service-card"><div class="service-icon">🧑‍🏫</div><h3><?= e($t['svc_1_t']) ?></h3><p><?= e($t['svc_1_d']) ?></p></div>
        <div class="service-card"><div class="service-icon">💻</div><h3><?= e($t['svc_2_t']) ?></h3><p><?= e($t['svc_2_d']) ?></p></div>
        <div class="service-card"><div class="service-icon">📜</div><h3><?= e($t['svc_3_t']) ?></h3><p><?= e($t['svc_3_d']) ?></p></div>
        <div class="service-card"><div class="service-icon">🚀</div><h3><?= e($t['svc_4_t']) ?></h3><p><?= e($t['svc_4_d']) ?></p></div>
      </div>
    </section>

    <!-- Successful Students Board -->
    <section id="reviews">
      <div class="section-head">
        <h2><?= e($t['board_title']) ?></h2>
        <p><?= e($t['board_sub']) ?></p>
      </div>
      <div class="board-grid">
        <?php foreach ($boardStudents as $st): ?>
          <div class="student-card">
            <div class="student-photo-wrap">
              <img class="student-photo" src="<?= e($st['photo']) ?>" alt="<?= e($st['name']) ?>" loading="lazy">
              <span class="student-rank">#<?= e($st['rank']) ?> <?= e($t['board_rank']) ?></span>
              <span class="student-score-badge">🏆 <?= e($st['score']) ?> <?= e($t['board_score']) ?></span>
            </div>
            <div class="student-body">
              <div class="student-name"><?= e($st['name']) ?></div>
              <div class="student-course"><?= e($st['course']) ?></div>
              <div class="student-role"><?= e($st['role']) ?></div>
              <p class="student-quote"><?= e($t[$st['quote']]) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Trial Exams -->
    <section id="exam">
      <div class="exam-wrap">
        <div class="section-head">
          <h2><?= e($t['exam_title']) ?></h2>
          <p><?= e($t['exam_sub']) ?></p>
        </div>

        <div class="exam-subjects" id="examSubjects">
          <?php
            $examIcons = ['dev' => '💻', 'design' => '🎨', 'data' => '🤖', 'marketing' => '📈'];
            foreach ($examSubjects as $key => $subj):
              $qCount = count($subj['questions']);
          ?>
            <button type="button" class="exam-subject-card" data-subject="<?= e($key) ?>" onclick="pickExamSubject('<?= e($key) ?>')">
              <span class="exam-subject-icon" aria-hidden="true"><?= e($examIcons[$key] ?? '📘') ?></span>
              <span class="exam-subject-title"><?= e($t['exam_subj_' . $key]) ?></span>
              <span class="exam-subject-meta"><?= e($qCount) ?> <?= e($t['exam_questions']) ?> · <?= e($subj['minutes']) ?> <?= e($t['exam_minutes']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="exam-reg" id="examReg">
          <h3><?= e($t['exam_reg_title']) ?></h3>
          <p><?= e($t['exam_reg_sub']) ?></p>
          <div class="exam-reg-selected" id="examSelected"></div>
          <form class="exam-reg-form" id="examRegForm" onsubmit="startExam(event)" novalidate>
            <div class="exam-field">
              <label for="examName"><?= e($t['exam_name']) ?></label>
              <input type="text" id="examName" name="name" maxlength="60" autocomplete="name" placeholder="<?= e($t['exam_name_ph']) ?>" required>
            </div>
            <div class="exam-field">
              <label for="examPhone"><?= e($t['exam_phone']) ?></label>
              <input type="tel" id="examPhone" name="phone" maxlength="24" autocomplete="tel" placeholder="<?= e($t['exam_phone_ph']) ?>" required>
            </div>
            <button type="submit" class="exam-btn exam-btn-primary"><?= e($t['exam_begin']) ?></button>
          </form>
          <div class="exam-err" id="examRegErr" role="alert"></div>
        </div>

        <div class="exam-runner exam-hidden" id="examRunner"></div>

        <div class="exam-board">
          <div class="exam-board-head">
            <h3><?= e($t['exam_board_title']) ?></h3>
            <span><?= e($t['exam_board_sub']) ?></span>
          </div>
          <div class="lb-scroll">
            <table class="leaderboard-table">
              <thead>
                <tr>
                  <th><?= e($t['exam_board_rank']) ?></th>
                  <th><?= e($t['exam_board_name']) ?></th>
                  <th><?= e($t['exam_board_subject']) ?></th>
                  <th><?= e($t['exam_board_score']) ?></th>
                  <th><?= e($t['exam_board_percent']) ?></th>
                </tr>
              </thead>
              <tbody id="examBoardBody"></tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <!-- Enrollment Consultation Form -->
    <section id="enroll" class="enroll-section">
      <div>
        <h2 style="font-family:var(--font-heading); font-size:32px; font-weight:900; margin-bottom:12px;"><?= e($t['form_title']) ?></h2>
        <p style="color:var(--text-muted); font-size:15px; margin-bottom:24px;"><?= e($t['form_sub']) ?></p>
        <div style="display:flex; flex-direction:column; gap:12px; font-size:14px; color:#cbd5e1;">
          <div style="display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--neon-cyan)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span>Qeydiyyatdan keçən ilk 20 tələbəyə 15% endirim</span>
          </div>
          <div style="display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--neon-cyan)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span>Dərsləri hissə-hissə faizsiz ödəmə imkanı (Birkart / Tamkart)</span>
          </div>
        </div>
      </div>

      <form class="enroll-form" onsubmit="event.preventDefault(); submitEnroll();">
        <div class="form-group">
          <label><?= e($t['form_name']) ?></label>
          <input type="text" required placeholder="Məsələn: Rəşad Əliyev">
        </div>
        <div class="form-group">
          <label><?= e($t['form_phone']) ?></label>
          <input type="tel" required placeholder="+994 50 234 56 78">
        </div>
        <div class="form-group">
          <label><?= e($t['form_course']) ?></label>
          <select>
            <option>Fullstack JavaScript (React & Node.js)</option>
            <option>UI/UX & Product Design (Figma)</option>
            <option>Python AI & Data Science</option>
            <option>Flutter Mobile App Development</option>
            <option>Digital Marketing & SMM Pro</option>
            <option>Cybersecurity & Ethical Hacking</option>
          </select>
        </div>
        <button type="submit" class="btn-submit-enroll"><?= e($t['form_submit']) ?></button>
      </form>
    </section>
  </main>

  <!-- Video Preview Modal -->
  <div class="modal-overlay" id="previewModal">
    <div class="modal-box">
      <div class="modal-header">
        <h3 style="font-family:var(--font-heading); font-size:18px;" id="modalCourseTitle"><?= e($t['modal_title']) ?></h3>
        <button class="modal-close" onclick="closePreviewModal()">&times;</button>
      </div>
      <div class="modal-player-mockup" style="position:relative; width:100%; height:260px; background:#000; border-radius:12px; overflow:hidden;">
        <video id="modalVideo" controls playsinline preload="metadata" style="width:100%; height:100%; object-fit:cover; display:block;">
          <source src="" type="video/mp4">
          Brauzeriniz video dəstəkləmir.
        </video>
      </div>
      <div class="modal-body">
        <h4 style="font-size:15px; color:var(--neon-cyan);"><?= e($t['modal_syllabus']) ?></h4>
        <ul class="modal-syllabus-list" id="modalSyllabusList">
          <li>Modul 1: Giriş və baza prinsipləri</li>
          <li>Modul 2: Praktiki nümunələr və alətlər</li>
          <li>Modul 3: Layihənin kodlaşdırılması</li>
          <li>Modul 4: Test və istehsalata buraxılış</li>
        </ul>
        <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:20px;">
          <button class="btn-hero-outline" style="padding:10px 20px; font-size:14px;" onclick="closePreviewModal()"><?= e($t['modal_close']) ?></button>
          <a href="#enroll" class="btn-hero-primary" style="padding:10px 24px; font-size:14px;" onclick="closePreviewModal()"><?= e($t['modal_join']) ?></a>
        </div>
      </div>
    </div>
  </div>

  <!-- WhatsApp Float Button -->
  <a href="https://wa.me/994503936998?text=Salam,%20Sky EDU%20kursları%20haqqında%20məlumat%20almaq%20istəyirəm" target="_blank" class="float-wa" title="<?= e($t['wa_consult']) ?>">
    <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor">
      <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 6.46 17.5 2 12.04 2M12.05 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 14.99 3.81 13.47 3.81 11.91C3.81 7.37 7.5 3.69 12.05 3.69C14.25 3.69 16.32 4.55 17.88 6.11C19.44 7.67 20.3 9.74 20.3 11.92C20.28 16.46 16.59 20.15 12.05 20.15Z"/>
    </svg>
  </a>

  <!-- Footer -->
  <footer>
    <p><?= e($t['footer_desc']) ?></p>
    <p>&copy; <?= date('Y') ?> <?= e($t['brand_name']) ?> &bull; Powered by <span style="color:var(--neon-cyan); font-weight:700;">Skyweb.az</span> &bull; <?= e($t['all_rights']) ?></p>
  </footer>

  <script>
    // Tab filtering
    document.querySelectorAll('.tab-pill').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const filter = btn.dataset.filter;
        document.querySelectorAll('.course-card').forEach(card => {
          if (filter === 'all' || card.dataset.cat === filter) {
            card.style.display = 'flex';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });

    const coursesData = <?= json_encode($courses, JSON_UNESCAPED_UNICODE) ?>;
    const currentLang = '<?= e($lang) ?>';

    function openPreviewModal(courseId) {
      const course = coursesData.find(c => c.id === courseId) || coursesData[0];
      const title = course.title[currentLang] || course.title['az'];
      document.getElementById('modalCourseTitle').textContent = title + " — Video Dərs";
      const vid = document.getElementById('modalVideo');
      vid.src = course.video || '../../assets/videos/demo2.mp4';
      vid.poster = course.img;
      const list = document.getElementById('modalSyllabusList');
      list.innerHTML = (course.syllabus || []).map(s => `<li>${s}</li>`).join('');
      document.getElementById('previewModal').classList.add('active');
      vid.play().catch(e => {});
    }

    function closePreviewModal() {
      const vid = document.getElementById('modalVideo');
      if (vid) vid.pause();
      document.getElementById('previewModal').classList.remove('active');
    }

    function submitEnroll() {
      const courseOpts = (coursesData || []).map(function (c) {
        const t = c.title[currentLang] || c.title.az;
        return { value: t, label: t + ' — ' + c.price + ' AZN' };
      });
      DK.sheet({
        eyebrow: DK.pick('QEYDİYYAT', 'ENROLLMENT', 'ЗАПИСЬ НА КУРС', 'KAYIT'),
        title: DK.pick('Kursa qeydiyyat', 'Enroll in a course', 'Записаться на курс', 'Kursa kaydol'),
        sub: DK.pick('Yerinizi ayırın — menecer 1 iş günü ərzində sizinlə əlaqə saxlayacaq.',
                    'Reserve your seat — a manager will contact you within 1 business day.',
                    'Забронируйте место — менеджер свяжется с вами в течение 1 рабочего дня.',
                    'Yerinizi ayırın — yönetici 1 iş günü içinde sizinle iletişime geçecek.'),
        submitText: DK.pick('Qeydiyyatı tamamla', 'Complete enrollment', 'Завершить запись', 'Kaydı tamamla'),
        submitIcon: '💬',
        fields: [
          { name: 'course', label: DK.pick('Kurs', 'Course', 'Курс', 'Kurs'), type: 'select', required: true, options: courseOpts },
          { name: 'plan', label: DK.pick('Format', 'Format', 'Формат', 'Format'), type: 'select', required: true,
            options: [DK.pick('Canlı onlayn', 'Live online', 'Онлайн вживую', 'Canlı online'),
                      DK.pick('Ofisdə (Bakı)', 'On-campus (Baku)', 'В офисе (Баку)', 'Ofiste (Bakü)'),
                      DK.pick('Hibrid', 'Hybrid', 'Гибрид', 'Hibrit')] },
          { name: 'name', label: DK.t.name, placeholder: DK.t.namePh, required: true },
          { name: 'phone', label: DK.t.phone, type: 'tel', placeholder: DK.t.phonePh, required: true },
          { name: 'note', label: DK.t.note, type: 'textarea', rows: 2, placeholder: DK.t.notePh }
        ]
      }).then(function (d) {
        if (!d) return;
        DK.toast(DK.pick('Qeydiyyat qəbul edildi!', 'Enrollment received!',
          'Заявка принята!', 'Kayıt alındı!'));
        DK.wa('Salam! Sky EDU kursa qeydiyyat:\nKurs: ' + d.course +
          '\nFormat: ' + d.plan + '\nAd: ' + d.name + '\nTel: +994 ' + DK.fmtPhone(d.phone) +
          (d.note ? '\nQeyd: ' + d.note : ''));
      });
    }

    /* ===================== Sky EDU — Bundle + Trial Exam + Leaderboard ===================== */
    const EDU_T = <?= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EDU_SUBJECTS = <?= json_encode($examClient, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EDU_BOARD = <?= json_encode($examBoardPublic, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EXAM_API = 'education-exam-api.php';
    const EXAM_CSRF = '<?= e(csrf_token()) ?>';

    const examState = {
      subject: 'dev',
      current: 0,
      answers: [],
      timeLeft: 0,
      timer: null,
      submitting: false,
      started: false,
      lastId: null
    };

    function escHtml(s) {
      return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (m) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
      });
    }

    function examSubjectLabel(key) {
      return EDU_T['exam_subj_' + key] || key;
    }

    function renderBoard(rows) {
      const body = document.getElementById('examBoardBody');
      if (!body) return;
      if (!rows || !rows.length) {
        body.innerHTML = '<tr><td colspan="5" class="lb-empty">' + escHtml(EDU_T.exam_board_empty) + '</td></tr>';
        return;
      }
      body.innerHTML = rows.map(function (r) {
        const rankClass = r.rank === 1 ? ' top1' : r.rank === 2 ? ' top2' : r.rank === 3 ? ' top3' : '';
        const meClass = (examState.lastId && r.id === examState.lastId) ? ' class="me"' : '';
        return '<tr' + meClass + '>' +
          '<td><span class="lb-rank' + rankClass + '">' + escHtml(r.rank) + '</span></td>' +
          '<td>' + escHtml(r.name) + '</td>' +
          '<td>' + escHtml(examSubjectLabel(r.subject)) + '</td>' +
          '<td>' + escHtml(r.score) + ' / ' + escHtml(r.total) + '</td>' +
          '<td>' + escHtml(r.percent) + '%</td>' +
          '</tr>';
      }).join('');
    }

    function stopExamTimer() {
      if (examState.timer) {
        clearInterval(examState.timer);
        examState.timer = null;
      }
    }

    function fmtTime(sec) {
      sec = Math.max(0, sec);
      const m = Math.floor(sec / 60);
      const s = sec % 60;
      return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }

    function updateTimerDisplay() {
      const el = document.getElementById('examTimer');
      if (!el) return;
      el.textContent = EDU_T.exam_time_left + ' ' + fmtTime(examState.timeLeft);
      el.classList.toggle('low', examState.timeLeft <= 60);
    }

    function setExamSubject(key, shouldScroll) {
      if (!EDU_SUBJECTS[key]) return;
      stopExamTimer();
      examState.subject = key;
      examState.started = false;
      examState.submitting = false;
      document.querySelectorAll('.exam-subject-card').forEach(function (c) {
        c.classList.toggle('active', c.dataset.subject === key);
      });
      const sel = document.getElementById('examSelected');
      if (sel) sel.textContent = EDU_T.exam_selected + ': ' + examSubjectLabel(key);
      const reg = document.getElementById('examReg');
      const runner = document.getElementById('examRunner');
      if (reg) reg.classList.remove('exam-hidden');
      if (runner) {
        runner.classList.add('exam-hidden');
        runner.innerHTML = '';
      }
      const err = document.getElementById('examRegErr');
      if (err) err.textContent = '';
      if (shouldScroll) {
        const sec = document.getElementById('exam');
        if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }

    function pickExamSubject(key) {
      setExamSubject(key, true);
    }

    function backToReg() {
      stopExamTimer();
      examState.started = false;
      examState.submitting = false;
      const reg = document.getElementById('examReg');
      const runner = document.getElementById('examRunner');
      if (reg) reg.classList.remove('exam-hidden');
      if (runner) {
        runner.classList.add('exam-hidden');
        runner.innerHTML = '';
      }
    }

    function startExam(ev) {
      if (ev && ev.preventDefault) ev.preventDefault();
      const errEl = document.getElementById('examRegErr');
      if (errEl) errEl.textContent = '';
      const nameEl = document.getElementById('examName');
      const phoneEl = document.getElementById('examPhone');
      const name = nameEl ? nameEl.value.trim() : '';
      const phone = phoneEl ? phoneEl.value.trim() : '';
      if (name.length < 2) {
        if (errEl) errEl.textContent = EDU_T.exam_err_name;
        return;
      }
      const digits = phone.replace(/\D/g, '');
      if (digits.length < 7) {
        if (errEl) errEl.textContent = EDU_T.exam_err_phone;
        return;
      }
      const subj = EDU_SUBJECTS[examState.subject];
      if (!subj) return;
      examState.current = 0;
      examState.answers = new Array(subj.questions.length).fill(-1);
      examState.timeLeft = subj.minutes * 60;
      examState.started = true;
      examState.submitting = false;
      examState.lastId = null;
      const reg = document.getElementById('examReg');
      const runner = document.getElementById('examRunner');
      if (reg) reg.classList.add('exam-hidden');
      if (runner) runner.classList.remove('exam-hidden');
      stopExamTimer();
      updateTimerDisplay();
      examState.timer = setInterval(function () {
        examState.timeLeft--;
        updateTimerDisplay();
        if (examState.timeLeft <= 0) {
          stopExamTimer();
          finishExam(true);
        }
      }, 1000);
      renderQuestion();
    }

    function renderQuestion() {
      const subj = EDU_SUBJECTS[examState.subject];
      if (!subj) return;
      const q = subj.questions[examState.current];
      const total = subj.questions.length;
      const answered = examState.answers[examState.current];
      const opts = q.options.map(function (opt, i) {
        return '<button type="button" class="exam-option' + (answered === i ? ' selected' : '') + '" onclick="chooseAnswer(' + i + ')">' +
          '<span class="exam-option-letter">' + String.fromCharCode(65 + i) + '</span>' +
          '<span>' + escHtml(opt) + '</span></button>';
      }).join('');
      const isLast = examState.current === total - 1;
      const runner = document.getElementById('examRunner');
      if (!runner) return;
      runner.innerHTML =
        '<div class="exam-runner-head">' +
          '<div class="exam-run-subject">' + escHtml(examSubjectLabel(examState.subject)) + '</div>' +
          '<div class="exam-run-info">' +
            '<span class="exam-pill">' + escHtml(EDU_T.exam_progress) + ' ' + (examState.current + 1) + ' ' + escHtml(EDU_T.exam_q_of) + ' ' + total + '</span>' +
            '<span class="exam-pill timer" id="examTimer"></span>' +
          '</div>' +
        '</div>' +
        '<div class="exam-progress-bar"><div class="exam-progress-fill" style="width:' + Math.round(((examState.current + 1) / total) * 100) + '%"></div></div>' +
        '<div class="exam-question">' + escHtml(q.q) + '</div>' +
        '<div class="exam-options">' + opts + '</div>' +
        '<div class="exam-nav">' +
          '<button type="button" class="exam-btn exam-btn-ghost" onclick="prevQuestion()"' + (examState.current === 0 ? ' disabled' : '') + '>' + escHtml(EDU_T.exam_prev) + '</button>' +
          '<button type="button" class="exam-btn exam-btn-primary" onclick="' + (isLast ? 'finishExam()' : 'nextQuestion()') + '">' +
            escHtml(isLast ? EDU_T.exam_finish : EDU_T.exam_next) + '</button>' +
        '</div>';
      updateTimerDisplay();
    }

    function chooseAnswer(idx) {
      examState.answers[examState.current] = idx;
      renderQuestion();
    }

    function nextQuestion() {
      const subj = EDU_SUBJECTS[examState.subject];
      if (!subj) return;
      if (examState.current < subj.questions.length - 1) {
        examState.current++;
        renderQuestion();
      }
    }

    function prevQuestion() {
      if (examState.current > 0) {
        examState.current--;
        renderQuestion();
      }
    }

    function renderResult(data) {
      const runner = document.getElementById('examRunner');
      if (!runner) return;
      const review = data.details.map(function (d, idx) {
        const chosenTxt = d.chosen >= 0
          ? String.fromCharCode(65 + d.chosen) + ') ' + escHtml(d.options[d.chosen])
          : escHtml(EDU_T.exam_unanswered);
        const correctTxt = String.fromCharCode(65 + d.answer) + ') ' + escHtml(d.options[d.answer]);
        return '<div class="review-item' + (d.correct ? '' : ' wrong') + '">' +
          '<div class="review-q">' + (idx + 1) + '. ' + escHtml(d.q) + '</div>' +
          '<div class="review-line ' + (d.correct ? 'ok' : 'bad') + '"><b>' + escHtml(EDU_T.exam_your_answer) + ':</b> ' + chosenTxt + '</div>' +
          (d.correct ? '' : '<div class="review-line ok"><b>' + escHtml(EDU_T.exam_correct_answer) + ':</b> ' + correctTxt + '</div>') +
          '<div class="review-explain"><b>' + escHtml(EDU_T.exam_explain) + ':</b> ' + escHtml(d.explain) + '</div>' +
        '</div>';
      }).join('');
      runner.innerHTML =
        '<div class="result-head">' +
          '<h3>' + escHtml(EDU_T.exam_result_title) + ' — ' + escHtml(data.name) + '</h3>' +
          '<div class="exam-run-info"><span class="exam-pill">' + escHtml(examSubjectLabel(data.subject)) + '</span></div>' +
        '</div>' +
        '<div class="result-stats">' +
          '<div class="result-stat"><div class="result-stat-num">' + data.score + '/' + data.total + '</div><div class="result-stat-lbl">' + escHtml(EDU_T.exam_board_score) + '</div></div>' +
          '<div class="result-stat"><div class="result-stat-num">' + data.percent + '%</div><div class="result-stat-lbl">' + escHtml(EDU_T.exam_percent) + '</div></div>' +
          '<div class="result-stat"><div class="result-stat-num">#' + data.rank + '</div><div class="result-stat-lbl">' + escHtml(EDU_T.exam_rank) + ' / ' + data.participants + '</div></div>' +
          '<div class="result-stat"><div class="result-stat-num">#' + data.subject_rank + '</div><div class="result-stat-lbl">' + escHtml(EDU_T.exam_subject_rank) + ' / ' + data.subject_total + '</div></div>' +
        '</div>' +
        '<div class="review-title">' + escHtml(EDU_T.exam_review_title) + '</div>' +
        '<div class="review-list">' + review + '</div>' +
        '<div class="exam-nav">' +
          '<button type="button" class="exam-btn exam-btn-ghost" onclick="backToReg()">' + escHtml(EDU_T.exam_other) + '</button>' +
          '<button type="button" class="exam-btn exam-btn-primary" onclick="retryExam()">' + escHtml(EDU_T.exam_retry) + '</button>' +
        '</div>';
    }

    function retryExam() {
      startExam();
    }

    function finishExam(auto) {
      if (examState.submitting) return;
      examState.submitting = true;
      stopExamTimer();
      const runner = document.getElementById('examRunner');
      if (runner) {
        runner.innerHTML = '<div style="text-align:center;padding:34px 10px;">' +
          '<div class="exam-question" style="margin-bottom:6px;">' +
          escHtml(auto ? EDU_T.exam_time_up : EDU_T.exam_submitting) + '</div></div>';
      }
      const nameEl = document.getElementById('examName');
      const phoneEl = document.getElementById('examPhone');
      const payload = {
        action: 'submit',
        csrf: EXAM_CSRF,
        name: nameEl ? nameEl.value.trim() : '',
        phone: phoneEl ? phoneEl.value.trim() : '',
        subject: examState.subject,
        answers: examState.answers
      };
      fetch(EXAM_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': EXAM_CSRF },
        body: JSON.stringify(payload)
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data || !data.ok) throw new Error((data && data.code) || 'err');
        examState.submitting = false;
        examState.started = false;
        examState.lastId = data.id;
        if (Array.isArray(data.leaderboard)) {
          EDU_BOARD.length = 0;
          data.leaderboard.forEach(function (r) { EDU_BOARD.push(r); });
          renderBoard(EDU_BOARD);
        }
        renderResult(data);
      }).catch(function (err) {
        examState.submitting = false;
        examState.started = false;
        const code = err && err.message;
        const msg = code === 'name' ? EDU_T.exam_err_name : code === 'phone' ? EDU_T.exam_err_phone : EDU_T.exam_err_submit;
        if (runner) {
          runner.innerHTML = '<div class="exam-err" style="margin:0 0 14px;">' + escHtml(msg) + '</div>' +
            '<div class="exam-nav"><button type="button" class="exam-btn exam-btn-primary" onclick="backToReg()">' + escHtml(EDU_T.exam_other) + '</button></div>';
        }
      });
    }

    function submitBundle(bundleName) {
      if (typeof DK === 'undefined' || !DK.sheet) {
        location.hash = '#enroll';
        return;
      }
      DK.sheet({
        eyebrow: DK.pick('ENDİRİMLİ PAKET', 'DISCOUNT BUNDLE', 'ПАКЕТ СО СКИДКОЙ', 'İNDİRİMLİ PAKET'),
        title: bundleName,
        sub: DK.pick('Paketi seçdiniz — menecer 15 dəqiqə ərzində sizinlə əlaqə saxlayacaq.',
          'You selected a bundle — our manager will contact you within 15 minutes.',
          'Вы выбрали пакет — менеджер свяжется с вами в течение 15 минут.',
          'Paketi seçtiniz — yönetici 15 dakika içinde sizinle iletişime geçecek.'),
        submitText: DK.pick('Paketi sifariş et', 'Order bundle', 'Заказать пакет', 'Paketi sipariş et'),
        submitIcon: '💬',
        fields: [
          { name: 'name', label: DK.t.name, placeholder: DK.t.namePh, required: true },
          { name: 'phone', label: DK.t.phone, type: 'tel', placeholder: DK.t.phonePh, required: true },
          { name: 'note', label: DK.t.note, type: 'textarea', rows: 2, placeholder: DK.t.notePh }
        ]
      }).then(function (d) {
        if (!d) return;
        DK.toast(DK.pick('Paket sifarişiniz qəbul edildi!', 'Bundle order received!',
          'Заказ пакета принят!', 'Paket siparişiniz alındı!'));
        DK.wa('Salam! Sky EDU endirimli paket:\nPaket: ' + bundleName +
          '\nAd: ' + d.name + '\nTel: +994 ' + DK.fmtPhone(d.phone) +
          (d.note ? '\nQeyd: ' + d.note : ''));
      });
    }

    document.addEventListener('DOMContentLoaded', function () {
      renderBoard(EDU_BOARD);
      setExamSubject('dev', false);
    });
  </script>
</body>
</html>
