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
        'brand_tag' => 'Universitetə Hazırlıq Akademiyası',
        'nav_subjects' => 'Fənlər',
        'nav_groups' => 'Qruplar',
        'nav_mentors' => 'Müəllimlər',
        'nav_pricing' => 'Qiymətlər',
        'nav_exam' => 'Sınaq İmtahanı',
        'nav_board' => 'Uğur Lövhəsi',
        'nav_enroll' => 'Qeydiyyat',
        'hero_badge' => 'I–IV QRUP ÜZRƏ DİM FORMATINDA HAZIRLIQ',
        'hero_title_1' => 'Universitetə qəbulunuzu',
        'hero_title_2' => 'Sky EDU ilə təmin edin',
        'hero_desc' => 'Azərbaycanda tədris olunan 9 əsas fənn üzrə I–IV qruplara hazırlıq: təcrübəli müəllimlər, həftəlik sınaq imtahanları və nəticəyə əsaslanan inkişaf.',
        'hero_cta' => 'Fənləri kəşf et',
        'hero_trial' => 'Pulsuz sınaq imtahanı',
        'stat_students' => '2,500+ Tələbə',
        'stat_rating' => '4.9/5 Məmnuniyyət',
        'stat_admitted' => '87% Qəbul',
        'stat_lbl_students' => 'Tələbə',
        'stat_lbl_satisfaction' => 'Məmnuniyyət',
        'stat_lbl_admitted' => 'Universitetə qəbul',
        'hero_img_alt' => 'Sky EDU tələbələri dərsdə',
        'subjects_title' => 'Fənlər və Qəbul Qrupları',
        'subjects_sub' => 'DİM proqramına uyğun 9 fənn, I–IV qruplar üzrə birləşdirilmiş.',
        'groups_heading' => 'Qəbul qrupları',
        'group_1' => 'I qrup',
        'group_2' => 'II qrup',
        'group_3' => 'III qrup',
        'group_4' => 'IV qrup',
        'group_1_desc' => 'Texniki və mühəndislik ixtisasları',
        'group_2_desc' => 'Tibb, biologiya və aqrar ixtisaslar',
        'group_3_desc' => 'Humanitar, hüquq və pedaqoji ixtisaslar',
        'group_4_desc' => 'İqtisadiyyat, idarəetmə və beynəlxalq münasibətlər',
        'group_package' => 'Qrup paketi',
        'group_choose' => 'Paketi seç',
        'all_subjects_heading' => 'Bütün fənlər',
        'subject_price_note' => '1 fənn',
        'subject_enroll' => 'Qeydiyyat',
        'subject_exam' => 'Sınaq imtahanı',
        'mentors_title' => 'Müəllimlərimiz',
        'mentors_sub' => 'Sahəsində təcrübəli, DİM formatında hazırlıq keçən müəllimlər.',
        'mentor_exp' => 'il təcrübə',
        'mentor_subjects' => 'Fənlər',
        'teacher_role_1' => 'Riyaziyyat və Fizika müəllimi',
        'teacher_role_2' => 'Azərbaycan dili və Ədəbiyyat müəlliməsi',
        'teacher_role_3' => 'Kimya və Biologiya müəllimi',
        'teacher_role_4' => 'İngilis dili müəlliməsi',
        'teacher_role_5' => 'Tarix müəllimi',
        'teacher_role_6' => 'Rus dili müəlliməsi',
        'pricing_title' => 'Hazırlıq Paketləri',
        'pricing_sub' => 'Hədəfinizə uyğun formatı seçin — fərdi fənn, qrup paketi və ya 1-on-1.',
        'plan_single' => 'Tək fənn',
        'plan_group' => 'Qrup paketi',
        'plan_vip' => '1-on-1 fərdi',
        'plan_best' => 'ƏN POPULYAR',
        'plan_choose' => 'Müraciət et',
        'plan_single_f1' => 'İstənilən 1 fənn üzrə tam hazırlıq',
        'plan_single_f2' => 'Canlı və yazılmış dərslər, iş vərəqləri',
        'plan_single_f3' => 'Bütün sınaq imtahanlarında iştirak',
        'plan_group_f1' => 'Bir qəbul qrupu üzrə 3 fənn',
        'plan_group_f2' => 'Həftəlik DİM formatında sınaq imtahanları',
        'plan_group_f3' => 'Müəllimlərin cavab izahları və mentor dəstəyi',
        'plan_group_f4' => 'Bütün dərs materialları və nəticə hesabatı',
        'plan_vip_f1' => 'Fərdi müəllimlə 24 saat canlı dərs',
        'plan_vip_f2' => 'Şəxsi hazırlıq planı və gündəlik nəzarət',
        'plan_vip_f3' => 'Fərdi sınaq imtahanları və valideyn hesabatı',
        'bundles_title' => 'Endirimli Xüsusi Təkliflər',
        'bundles_sub' => 'Bir neçə fənni birlikdə götürün və daha çox qənaət edin.',
        'bundle_offer' => 'XÜSUSİ TƏKLİF',
        'bundle_save' => 'Qənaət',
        'bundle_old' => 'Əvvəl',
        'bundle_choose' => 'Paketi seç',
        'bundle_1_name' => '2 Fənn Paketi',
        'bundle_1_desc' => 'İstənilən 2 fənn birlikdə',
        'bundle_1_f1' => 'İstənilən 2 fənn üzrə tam giriş',
        'bundle_1_f2' => 'Bütün canlı dərslər və materiallar',
        'bundle_1_f3' => 'Sınaq imtahanlarında iştirak',
        'bundle_2_name' => '4 Fənn Paketi',
        'bundle_2_desc' => 'I–IV qrup üzrə istənilən 4 fənn',
        'bundle_2_f1' => '4 fənn üzrə bütün dərslər',
        'bundle_2_f2' => 'Bütün sınaq imtahanları və nəticə hesabatı',
        'bundle_2_f3' => 'Müəllim dəstəyi və sual-cavab sessiyaları',
        'bundle_2_f4' => 'Qəbul strategiyası üzrə konsultasiya',
        'bundle_3_name' => '4 Fənn + 1-on-1 Mentor',
        'bundle_3_desc' => '4 fənn paketi + fərdi müəllim dəstəyi',
        'bundle_3_f1' => '4 fənn paketinin bütün imkanları',
        'bundle_3_f2' => 'Fərdi müəllimlə 24 saat canlı dərs',
        'bundle_3_f3' => 'Şəxsi hazırlıq planı və həftəlik hesabat',
        'bundle_3_f4' => 'Test strategiyası və müsahibə hazırlığı',
        'bundle_note' => 'Birkart / Tamkart ilə faizsiz hissə-hissə ödəniş mümkündür.',
        'how_title' => 'Necə İşləyir?',
        'how_sub' => '4 sadə addımla universitetə hazırlığınıza başlayın.',
        'step_1_t' => 'Qeydiyyat',
        'step_1_d' => 'Onlayn formanı doldurun və ya WhatsApp ilə yazın — sizi 15 dəqiqəyə çağıraq.',
        'step_2_t' => 'Səviyyə testi və plan',
        'step_2_d' => 'Bilik səviyyənizi müəyyən edib qrupunuza uyğun fərdi hazırlıq planı tərtib edirik.',
        'step_3_t' => 'Dərslər və sınaqlar',
        'step_3_d' => 'Canlı dərslərlə mövzuları mənimsəyin, həftəlik sınaq imtahanlarında özünüzü yoxlayın.',
        'step_4_t' => 'Qəbul uğuru',
        'step_4_d' => 'Nəticələrinizi izləyin, zəif mövzuları bağlayın və universitetə qəbulunuzu təmin edin.',
        'services_title' => 'Xidmətlərimiz',
        'services_sub' => 'Hazırlıq boyunca sizi dəstəkləyən xidmətlər.',
        'svc_1_t' => 'Təcrübəli müəllimlər',
        'svc_1_d' => 'DİM proqramını dərindən bilən, nəticəyə fokuslanan müəllimlər.',
        'svc_2_t' => 'DİM formatında sınaqlar',
        'svc_2_d' => 'Həftəlik sınaq imtahanları, dərhal nəticə və cavab izahları.',
        'svc_3_t' => 'Qrup və fərdi dərslər',
        'svc_3_d' => 'Qəbul qruplarına uyğun qrup dərsləri və ya 1-on-1 format.',
        'svc_4_t' => 'Valideyn hesabatı',
        'svc_4_d' => 'Davamiyyət, nəticə dinamikası və müəllim rəyləri barədə məlumat.',
        'board_title' => 'Uğurlu Tələbələrin Lövhəsi',
        'board_sub' => 'Yüksək DİM balı toplayan tələbələrimiz və qəbul olduqları ixtisaslar.',
        'board_score' => 'bal',
        'board_rank' => 'yer',
        'board_q1' => '"Həftəlik sınaqlar sayəsində öz səviyyəmi dəqiq gördüm və nəticəmi 380-dən yuxarı qaldırdım."',
        'board_q2' => '"Müəllimlərin cavab izahları zəif mövzularımı tez bağlamağa kömək etdi."',
        'board_q3' => '"Biologiya və kimyadan məşğələlər Tibb Universitetinə qəbulumda həlledici oldu."',
        'board_q4' => '"Sınaq imtahanlarında özümü real imtahan şəraitində yoxlamaq mənə böyük inam verdi."',
        'board_q5' => '"Riyaziyyat üzrə fərdi planım sayəsində IV qrupda yüksək bal topladım."',
        'board_q6' => '"Tarix fənnində xronologiyanı sistemli təkrar etmək nəticəmi əhəmiyyətli dərəcədə artırdı."',
        'board_1_uni' => 'ADA Universiteti',
        'board_1_spec' => 'Kompüter elmləri · I qrup',
        'board_2_uni' => 'Azərbaycan Dövlət Neft və Sənaye Universiteti',
        'board_2_spec' => 'Neft-qaz mühəndisliyi · I qrup',
        'board_3_uni' => 'Azərbaycan Tibb Universiteti',
        'board_3_spec' => 'Müalicə işi · II qrup',
        'board_4_uni' => 'Bakı Dövlət Universiteti',
        'board_4_spec' => 'Hüquqşünaslıq · III qrup',
        'board_5_uni' => 'Azərbaycan Dövlət İqtisad Universiteti (UNEC)',
        'board_5_spec' => 'Beynəlxalq iqtisadiyyat · IV qrup',
        'board_6_uni' => 'Azərbaycan Dövlət Pedaqoji Universiteti',
        'board_6_spec' => 'Tarix müəllimliyi · III qrup',
        'exam_title' => 'Sınaq İmtahanları',
        'exam_sub' => 'Qısa formatda onlayn sınaq: 5 sual, 5 dəqiqə. Nəticə, izahlar və reytinq dərhal açıqlanır.',
        'exam_questions' => 'sual',
        'exam_minutes' => 'dəqiqə',
        'exam_start' => 'İmtahana qoşul',
        'exam_reg_title' => 'İmtahana qeydiyyat',
        'exam_reg_sub' => 'Adınızı və telefon nömrənizi yazın, sonra imtahana başlayın.',
        'exam_name' => 'Adınız və Soyadınız',
        'exam_name_ph' => 'Məsələn: Rəşad Əliyev',
        'exam_phone' => 'Telefon nömrəniz',
        'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Seçilmiş fənn',
        'exam_begin' => 'İmtahana başla',
        'exam_prev' => 'Əvvəlki',
        'exam_next' => 'Növbəti',
        'exam_finish' => 'İmtahanı bitir',
        'exam_time_left' => 'Qalan vaxt',
        'exam_progress' => 'Sual',
        'exam_q_of' => '/',
        'exam_submitting' => 'Yoxlanılır...',
        'exam_result_title' => 'İmtahan nəticəniz',
        'exam_correct' => 'Doğru cavab',
        'exam_wrong' => 'Səhv cavab',
        'exam_percent' => 'Faiz',
        'exam_rank' => 'Ümumi reytinqdə yeriniz',
        'exam_subject_rank' => 'Fənn üzrə yeriniz',
        'exam_review_title' => 'Cavabların izahı',
        'exam_your_answer' => 'Sizin cavabınız',
        'exam_correct_answer' => 'Düzgün cavab',
        'exam_unanswered' => 'Cavab verilməyib',
        'exam_explain' => 'İzah',
        'exam_retry' => 'Yenidən cəhd et',
        'exam_other' => 'Başqa fənn seç',
        'exam_board_title' => 'Reytinq Cədvəli',
        'exam_board_sub' => 'Ən yüksək nəticələr',
        'exam_board_rank' => 'Yer',
        'exam_board_name' => 'Tələbə',
        'exam_board_subject' => 'Fənn',
        'exam_board_score' => 'Bal',
        'exam_board_percent' => 'Faiz',
        'exam_board_empty' => 'Hələ nəticə yoxdur.',
        'exam_err_name' => 'Adınızı ən azı 2 hərflə yazın.',
        'exam_err_phone' => 'Düzgün telefon nömrəsi yazın.',
        'exam_err_submit' => 'Nəticəni göndərmək alınmadı. Yenidən cəhd edin.',
        'exam_time_up' => 'Vaxt bitdi! İmtahan avtomatik yoxlanılır...',
        'exam_close' => 'Bağla',
        'form_title' => 'Təhsil Məsləhətçisi ilə Əlaqə',
        'form_sub' => 'Hansı qrup və fənlərin sizə uyğun olduğunu bilmirsiniz? Məlumatlarınızı yazın, pulsuz istiqamətləndirək.',
        'form_benefit_1' => 'Qeydiyyatdan keçən ilk 20 tələbəyə 15% endirim',
        'form_benefit_2' => 'Birkart / Tamkart ilə faizsiz hissə-hissə ödəniş',
        'form_name' => 'Adınız və Soyadınız',
        'form_name_ph' => 'Məsələn: Rəşad Əliyev',
        'form_phone' => 'Telefon Nömrəniz',
        'form_phone_ph' => '+994 50 234 56 78',
        'form_course' => 'Maraqlandığınız fənn və ya paket',
        'form_submit' => 'Pulsuz Konsultasiya Al',
        'footer_desc' => 'Bu veb-sayt universitetə hazırlıq mərkəzləri və təhsil platformaları üçün Skyweb tərəfindən hazırlanmış nümunədir.',
        'all_rights' => 'Bütün hüquqlar qorunur.',
    ],
    'en' => [
        'banner_text' => 'This is a demo website — Created by Skyweb',
        'back_to_sky' => 'Back to Skyweb',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'University Preparation Academy',
        'nav_subjects' => 'Subjects',
        'nav_groups' => 'Groups',
        'nav_mentors' => 'Teachers',
        'nav_pricing' => 'Pricing',
        'nav_exam' => 'Trial Exam',
        'nav_board' => 'Success Board',
        'nav_enroll' => 'Enroll',
        'hero_badge' => 'DIM-FORMAT PREPARATION FOR GROUPS I–IV',
        'hero_title_1' => 'Secure your university',
        'hero_title_2' => 'admission with Sky EDU',
        'hero_desc' => 'Preparation for Groups I–IV in 9 core school subjects: experienced teachers, weekly trial exams and result-driven progress.',
        'hero_cta' => 'Explore subjects',
        'hero_trial' => 'Free trial exam',
        'stat_students' => '2,500+ Students',
        'stat_rating' => '4.9/5 Satisfaction',
        'stat_admitted' => '87% Admitted',
        'stat_lbl_students' => 'Students',
        'stat_lbl_satisfaction' => 'Satisfaction',
        'stat_lbl_admitted' => 'University admission',
        'hero_img_alt' => 'Sky EDU students in class',
        'subjects_title' => 'Subjects & Admission Groups',
        'subjects_sub' => '9 subjects aligned with the DIM programme, grouped across Groups I–IV.',
        'groups_heading' => 'Admission groups',
        'group_1' => 'Group I',
        'group_2' => 'Group II',
        'group_3' => 'Group III',
        'group_4' => 'Group IV',
        'group_1_desc' => 'Engineering and technical majors',
        'group_2_desc' => 'Medicine, biology and agricultural majors',
        'group_3_desc' => 'Humanities, law and education majors',
        'group_4_desc' => 'Economics, management and international relations',
        'group_package' => 'Group package',
        'group_choose' => 'Choose package',
        'all_subjects_heading' => 'All subjects',
        'subject_price_note' => '1 subject',
        'subject_enroll' => 'Enroll',
        'subject_exam' => 'Trial exam',
        'mentors_title' => 'Our Teachers',
        'mentors_sub' => 'Experienced teachers focused on DIM-style exam preparation.',
        'mentor_exp' => 'years of experience',
        'mentor_subjects' => 'Subjects',
        'teacher_role_1' => 'Mathematics & Physics Teacher',
        'teacher_role_2' => 'Azerbaijani Language & Literature Teacher',
        'teacher_role_3' => 'Chemistry & Biology Teacher',
        'teacher_role_4' => 'English Teacher',
        'teacher_role_5' => 'History Teacher',
        'teacher_role_6' => 'Russian Teacher',
        'pricing_title' => 'Preparation Packages',
        'pricing_sub' => 'Choose the format that fits your goal — single subject, group package or 1-on-1.',
        'plan_single' => 'Single Subject',
        'plan_group' => 'Group Package',
        'plan_vip' => '1-on-1 Private',
        'plan_best' => 'MOST POPULAR',
        'plan_choose' => 'Apply now',
        'plan_single_f1' => 'Full preparation in any 1 subject',
        'plan_single_f2' => 'Live and recorded lessons, worksheets',
        'plan_single_f3' => 'Access to all trial exams',
        'plan_group_f1' => '3 subjects of one admission group',
        'plan_group_f2' => 'Weekly DIM-style trial exams',
        'plan_group_f3' => 'Teacher explanations and mentor support',
        'plan_group_f4' => 'All study materials and progress report',
        'plan_vip_f1' => '24 hours of live lessons with a private teacher',
        'plan_vip_f2' => 'Personal study plan and daily supervision',
        'plan_vip_f3' => 'Individual trial exams and parent reports',
        'bundles_title' => 'Special Discount Offers',
        'bundles_sub' => 'Take several subjects together and save more.',
        'bundle_offer' => 'SPECIAL OFFER',
        'bundle_save' => 'You save',
        'bundle_old' => 'Was',
        'bundle_choose' => 'Choose package',
        'bundle_1_name' => '2-Subject Bundle',
        'bundle_1_desc' => 'Any 2 subjects together',
        'bundle_1_f1' => 'Full access to any 2 subjects',
        'bundle_1_f2' => 'All live lessons and materials',
        'bundle_1_f3' => 'Participation in trial exams',
        'bundle_2_name' => '4-Subject Bundle',
        'bundle_2_desc' => 'Any 4 subjects from Groups I–IV',
        'bundle_2_f1' => 'All lessons in 4 subjects',
        'bundle_2_f2' => 'All trial exams and progress report',
        'bundle_2_f3' => 'Teacher support and Q&A sessions',
        'bundle_2_f4' => 'Admission strategy consultation',
        'bundle_3_name' => '4 Subjects + 1-on-1 Mentor',
        'bundle_3_desc' => '4-subject bundle + private teacher support',
        'bundle_3_f1' => 'Everything in the 4-subject bundle',
        'bundle_3_f2' => '24 hours of live lessons with a private teacher',
        'bundle_3_f3' => 'Personal study plan and weekly report',
        'bundle_3_f4' => 'Test strategy and interview preparation',
        'bundle_note' => 'Interest-free installments available with Birkart / Tamkart.',
        'how_title' => 'How It Works',
        'how_sub' => 'Start preparing for university in 4 simple steps.',
        'step_1_t' => 'Registration',
        'step_1_d' => 'Fill in the online form or message us on WhatsApp — we will call you in 15 minutes.',
        'step_2_t' => 'Level test & plan',
        'step_2_d' => 'We assess your level and create a personal preparation plan for your group.',
        'step_3_t' => 'Lessons & mock exams',
        'step_3_d' => 'Master topics in live lessons and test yourself in weekly trial exams.',
        'step_4_t' => 'Admission success',
        'step_4_d' => 'Track your results, close weak topics and secure your university admission.',
        'services_title' => 'Our Services',
        'services_sub' => 'Support services throughout your preparation.',
        'svc_1_t' => 'Experienced teachers',
        'svc_1_d' => 'Teachers who know the DIM programme deeply and focus on results.',
        'svc_2_t' => 'DIM-style mock exams',
        'svc_2_d' => 'Weekly trial exams with instant results and answer explanations.',
        'svc_3_t' => 'Group and private lessons',
        'svc_3_d' => 'Group classes matched to admission groups or 1-on-1 format.',
        'svc_4_t' => 'Parent reports',
        'svc_4_d' => 'Attendance, performance dynamics and teacher feedback.',
        'board_title' => 'Top Students Board',
        'board_sub' => 'Our students with high DIM scores and the majors they were admitted to.',
        'board_score' => 'score',
        'board_rank' => 'place',
        'board_q1' => '"Thanks to weekly mock exams I saw my real level and raised my score above 380."',
        'board_q2' => '"The teachers\' answer explanations helped me close my weak topics quickly."',
        'board_q3' => '"Biology and chemistry classes were decisive for my admission to the Medical University."',
        'board_q4' => '"Testing myself under real exam conditions gave me great confidence."',
        'board_q5' => '"My individual maths plan helped me score high in Group IV."',
        'board_q6' => '"Systematic revision of history timelines significantly improved my result."',
        'board_1_uni' => 'ADA University',
        'board_1_spec' => 'Computer Science · Group I',
        'board_2_uni' => 'Azerbaijan State Oil and Industry University',
        'board_2_spec' => 'Petroleum Engineering · Group I',
        'board_3_uni' => 'Azerbaijan Medical University',
        'board_3_spec' => 'General Medicine · Group II',
        'board_4_uni' => 'Baku State University',
        'board_4_spec' => 'Law · Group III',
        'board_5_uni' => 'Azerbaijan State University of Economics (UNEC)',
        'board_5_spec' => 'International Economics · Group IV',
        'board_6_uni' => 'Azerbaijan State Pedagogical University',
        'board_6_spec' => 'History Teaching · Group III',
        'exam_title' => 'Trial Exams',
        'exam_sub' => 'A quick online trial: 5 questions, 5 minutes. Your score, explanations and rank are shown instantly.',
        'exam_questions' => 'questions',
        'exam_minutes' => 'min',
        'exam_start' => 'Join exam',
        'exam_reg_title' => 'Exam registration',
        'exam_reg_sub' => 'Enter your name and phone number, then start the exam.',
        'exam_name' => 'Full Name',
        'exam_name_ph' => 'e.g. Rashad Aliyev',
        'exam_phone' => 'Phone number',
        'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Selected subject',
        'exam_begin' => 'Start exam',
        'exam_prev' => 'Previous',
        'exam_next' => 'Next',
        'exam_finish' => 'Finish exam',
        'exam_time_left' => 'Time left',
        'exam_progress' => 'Question',
        'exam_q_of' => '/',
        'exam_submitting' => 'Checking...',
        'exam_result_title' => 'Your Result',
        'exam_correct' => 'Correct',
        'exam_wrong' => 'Wrong',
        'exam_percent' => 'Percent',
        'exam_rank' => 'Overall rank',
        'exam_subject_rank' => 'Subject rank',
        'exam_review_title' => 'Answer explanations',
        'exam_your_answer' => 'Your answer',
        'exam_correct_answer' => 'Correct answer',
        'exam_unanswered' => 'Not answered',
        'exam_explain' => 'Explanation',
        'exam_retry' => 'Try again',
        'exam_other' => 'Choose another subject',
        'exam_board_title' => 'Leaderboard',
        'exam_board_sub' => 'Top results',
        'exam_board_rank' => 'Rank',
        'exam_board_name' => 'Student',
        'exam_board_subject' => 'Subject',
        'exam_board_score' => 'Score',
        'exam_board_percent' => 'Percent',
        'exam_board_empty' => 'No results yet.',
        'exam_err_name' => 'Enter your name (at least 2 characters).',
        'exam_err_phone' => 'Enter a valid phone number.',
        'exam_err_submit' => 'Could not submit the result. Please try again.',
        'exam_time_up' => 'Time is up! Submitting automatically...',
        'exam_close' => 'Close',
        'form_title' => 'Talk to an Academic Advisor',
        'form_sub' => 'Not sure which group or subjects fit you? Leave your details and get free guidance.',
        'form_benefit_1' => '15% discount for the first 20 students who register',
        'form_benefit_2' => 'Interest-free installments with Birkart / Tamkart',
        'form_name' => 'Full Name',
        'form_name_ph' => 'e.g. Rashad Aliyev',
        'form_phone' => 'Phone Number',
        'form_phone_ph' => '+994 50 234 56 78',
        'form_course' => 'Subject or package of interest',
        'form_submit' => 'Get Free Consultation',
        'footer_desc' => 'This demo website was created by Skyweb for university preparation centres and education platforms.',
        'all_rights' => 'All rights reserved.',
    ],
    'tr' => [
        'banner_text' => 'Bu bir örnek sitedir — Skyweb tarafından hazırlanmıştır',
        'back_to_sky' => 'Skyweb\'e Dön',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Üniversiteye Hazırlık Akademisi',
        'nav_subjects' => 'Dersler',
        'nav_groups' => 'Gruplar',
        'nav_mentors' => 'Öğretmenler',
        'nav_pricing' => 'Fiyatlar',
        'nav_exam' => 'Deneme Sınavı',
        'nav_board' => 'Başarı Panosu',
        'nav_enroll' => 'Kayıt',
        'hero_badge' => 'I–IV. GRUP İÇİN DİM FORMATINDA HAZIRLIK',
        'hero_title_1' => 'Üniversite kabulünüzü',
        'hero_title_2' => 'Sky EDU ile garantileyin',
        'hero_desc' => '9 temel ders üzere I–IV. gruplara hazırlık: deneyimli öğretmenler, haftalık deneme sınavları ve sonuca dayalı gelişim.',
        'hero_cta' => 'Dersleri keşfet',
        'hero_trial' => 'Ücretsiz deneme sınavı',
        'stat_students' => '2.500+ Öğrenci',
        'stat_rating' => '4.9/5 Memnuniyet',
        'stat_admitted' => '%87 Yerleşme',
        'stat_lbl_students' => 'Öğrenci',
        'stat_lbl_satisfaction' => 'Memnuniyet',
        'stat_lbl_admitted' => 'Üniversiteye yerleşme',
        'hero_img_alt' => 'Sky EDU öğrencileri derste',
        'subjects_title' => 'Dersler ve Kabul Grupları',
        'subjects_sub' => 'DİM programına uygun 9 ders, I–IV. gruplar halinde düzenlenmiştir.',
        'groups_heading' => 'Kabul grupları',
        'group_1' => 'I. Grup',
        'group_2' => 'II. Grup',
        'group_3' => 'III. Grup',
        'group_4' => 'IV. Grup',
        'group_1_desc' => 'Mühendislik ve teknik bölümler',
        'group_2_desc' => 'Tıp, biyoloji ve tarım bölümleri',
        'group_3_desc' => 'Beşeri bilimler, hukuk ve eğitim bölümleri',
        'group_4_desc' => 'Ekonomi, yönetim ve uluslararası ilişkiler',
        'group_package' => 'Grup paketi',
        'group_choose' => 'Paketi seç',
        'all_subjects_heading' => 'Tüm dersler',
        'subject_price_note' => '1 ders',
        'subject_enroll' => 'Kayıt ol',
        'subject_exam' => 'Deneme sınavı',
        'mentors_title' => 'Öğretmenlerimiz',
        'mentors_sub' => 'Alanında deneyimli, DİM formatında hazırlık yapan öğretmenler.',
        'mentor_exp' => 'yıl deneyim',
        'mentor_subjects' => 'Dersler',
        'teacher_role_1' => 'Matematik ve Fizik Öğretmeni',
        'teacher_role_2' => 'Azerbaycan Dili ve Edebiyatı Öğretmeni',
        'teacher_role_3' => 'Kimya ve Biyoloji Öğretmeni',
        'teacher_role_4' => 'İngilizce Öğretmeni',
        'teacher_role_5' => 'Tarih Öğretmeni',
        'teacher_role_6' => 'Rusça Öğretmeni',
        'pricing_title' => 'Hazırlık Paketleri',
        'pricing_sub' => 'Hedefinize uygun formatı seçin — tek ders, grup paketi veya birebir.',
        'plan_single' => 'Tek Ders',
        'plan_group' => 'Grup Paketi',
        'plan_vip' => 'Birebir Özel',
        'plan_best' => 'EN ÇOK TERCİH EDİLEN',
        'plan_choose' => 'Başvur',
        'plan_single_f1' => 'İstediğiniz 1 dersten tam hazırlık',
        'plan_single_f2' => 'Canlı ve kayıtlı dersler, çalışma kağıtları',
        'plan_single_f3' => 'Tüm deneme sınavlarına erişim',
        'plan_group_f1' => 'Bir kabul grubundan 3 ders',
        'plan_group_f2' => 'Haftalık DİM formatında deneme sınavları',
        'plan_group_f3' => 'Öğretmen açıklamaları ve mentör desteği',
        'plan_group_f4' => 'Tüm ders materyalleri ve sonuç raporu',
        'plan_vip_f1' => 'Birebir öğretmenle 24 saat canlı ders',
        'plan_vip_f2' => 'Kişisel çalışma planı ve günlük takip',
        'plan_vip_f3' => 'Bireysel deneme sınavları ve veli raporu',
        'bundles_title' => 'İndirimli Özel Teklifler',
        'bundles_sub' => 'Birkaç dersi birlikte alın ve daha fazla tasarruf edin.',
        'bundle_offer' => 'ÖZEL TEKLİF',
        'bundle_save' => 'Tasarruf',
        'bundle_old' => 'Önce',
        'bundle_choose' => 'Paketi seç',
        'bundle_1_name' => '2 Ders Paketi',
        'bundle_1_desc' => 'İstediğiniz 2 ders birlikte',
        'bundle_1_f1' => 'İstediğiniz 2 derse tam erişim',
        'bundle_1_f2' => 'Tüm canlı dersler ve materyaller',
        'bundle_1_f3' => 'Deneme sınavlarına katılım',
        'bundle_2_name' => '4 Ders Paketi',
        'bundle_2_desc' => 'I–IV. gruplardan istediğiniz 4 ders',
        'bundle_2_f1' => '4 derste tüm dersler',
        'bundle_2_f2' => 'Tüm deneme sınavları ve sonuç raporu',
        'bundle_2_f3' => 'Öğretmen desteği ve soru-cevap oturumları',
        'bundle_2_f4' => 'Kabul stratejisi danışmanlığı',
        'bundle_3_name' => '4 Ders + Birebir Mentör',
        'bundle_3_desc' => '4 ders paketi + bireysel öğretmen desteği',
        'bundle_3_f1' => '4 ders paketinin tüm imkanları',
        'bundle_3_f2' => 'Birebir öğretmenle 24 saat canlı ders',
        'bundle_3_f3' => 'Kişisel hazırlık planı ve haftalık rapor',
        'bundle_3_f4' => 'Test stratejisi ve mülakat hazırlığı',
        'bundle_note' => 'Birkart / Tamkart ile faizsiz taksit imkanı mevcuttur.',
        'how_title' => 'Nasıl Çalışır?',
        'how_sub' => '4 basit adımla üniversiteye hazırlığa başlayın.',
        'step_1_t' => 'Kayıt',
        'step_1_d' => 'Online formu doldurun veya WhatsApp\'tan yazın — sizi 15 dakika içinde arayalım.',
        'step_2_t' => 'Seviye testi ve plan',
        'step_2_d' => 'Bilgi seviyenizi belirleyip grubunuza uygun kişisel hazırlık planı hazırlıyoruz.',
        'step_3_t' => 'Dersler ve deneme sınavları',
        'step_3_d' => 'Canlı derslerle konuları öğrenin, haftalık deneme sınavlarında kendinizi test edin.',
        'step_4_t' => 'Kabul başarısı',
        'step_4_d' => 'Sonuçlarınızı takip edin, zayıf konuları kapatın ve üniversite kabulünüzü garantileyin.',
        'services_title' => 'Hizmetlerimiz',
        'services_sub' => 'Hazırlık süreci boyunca sizi destekleyen hizmetler.',
        'svc_1_t' => 'Deneyimli öğretmenler',
        'svc_1_d' => 'DİM programını derinlemesine bilen, sonuca odaklı öğretmenler.',
        'svc_2_t' => 'DİM formatında deneme sınavları',
        'svc_2_d' => 'Anında sonuç ve cevap açıklamalarıyla haftalık deneme sınavları.',
        'svc_3_t' => 'Grup ve bireysel dersler',
        'svc_3_d' => 'Kabul gruplarına uygun grup dersleri veya birebir format.',
        'svc_4_t' => 'Veli raporları',
        'svc_4_d' => 'Devam durumu, performans gelişimi ve öğretmen görüşleri.',
        'board_title' => 'Başarılı Öğrenciler Panosu',
        'board_sub' => 'Yüksek DİM puanı alan ve kabul edildikleri bölümlere yerleşen öğrencilerimiz.',
        'board_score' => 'puan',
        'board_rank' => 'sıra',
        'board_q1' => '"Haftalık deneme sınavları sayesinde gerçek seviyemi gördüm ve puanımı 380\'in üzerine çıkardım."',
        'board_q2' => '"Öğretmenlerin cevap açıklamaları zayıf konularımı hızla kapatmama yardımcı oldu."',
        'board_q3' => '"Biyoloji ve kimya dersleri Tıp Üniversitesine kabulümde belirleyici oldu."',
        'board_q4' => '"Deneme sınavlarında kendimi gerçek sınav koşullarında test etmek bana büyük güven verdi."',
        'board_q5' => '"Matematikteki bireysel planım sayesinde IV. grupta yüksek puan aldım."',
        'board_q6' => '"Tarih dersinde kronolojiyi sistemli tekrar etmek sonucumu önemli ölçüde artırdı."',
        'board_1_uni' => 'ADA Üniversitesi',
        'board_1_spec' => 'Bilgisayar Bilimleri · I. Grup',
        'board_2_uni' => 'Azerbaycan Devlet Petrol ve Sanayi Üniversitesi',
        'board_2_spec' => 'Petrol ve Gaz Mühendisliği · I. Grup',
        'board_3_uni' => 'Azerbaycan Tıp Üniversitesi',
        'board_3_spec' => 'Tıp · II. Grup',
        'board_4_uni' => 'Bakü Devlet Üniversitesi',
        'board_4_spec' => 'Hukuk · III. Grup',
        'board_5_uni' => 'Azerbaycan Devlet İktisat Üniversitesi (UNEC)',
        'board_5_spec' => 'Uluslararası Ekonomi · IV. Grup',
        'board_6_uni' => 'Azerbaycan Devlet Pedagoji Üniversitesi',
        'board_6_spec' => 'Tarih Öğretmenliği · III. Grup',
        'exam_title' => 'Deneme Sınavları',
        'exam_sub' => 'Kısa çevrimiçi deneme: 5 soru, 5 dakika. Puanınız, açıklamalar ve sıralamanız anında gösterilir.',
        'exam_questions' => 'soru',
        'exam_minutes' => 'dakika',
        'exam_start' => 'Sınava katıl',
        'exam_reg_title' => 'Sınav kaydı',
        'exam_reg_sub' => 'Adınızı ve telefon numaranızı yazın, ardından sınava başlayın.',
        'exam_name' => 'Adınız Soyadınız',
        'exam_name_ph' => 'Örn: Reşad Aliyev',
        'exam_phone' => 'Telefon numaranız',
        'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Seçilen ders',
        'exam_begin' => 'Sınava başla',
        'exam_prev' => 'Önceki',
        'exam_next' => 'Sonraki',
        'exam_finish' => 'Sınavı bitir',
        'exam_time_left' => 'Kalan süre',
        'exam_progress' => 'Soru',
        'exam_q_of' => '/',
        'exam_submitting' => 'Kontrol ediliyor...',
        'exam_result_title' => 'Sınav Sonucunuz',
        'exam_correct' => 'Doğru',
        'exam_wrong' => 'Yanlış',
        'exam_percent' => 'Yüzde',
        'exam_rank' => 'Genel sıralamanız',
        'exam_subject_rank' => 'Ders sıralamanız',
        'exam_review_title' => 'Cevap açıklamaları',
        'exam_your_answer' => 'Sizin cevabınız',
        'exam_correct_answer' => 'Doğru cevap',
        'exam_unanswered' => 'Cevap verilmedi',
        'exam_explain' => 'Açıklama',
        'exam_retry' => 'Tekrar dene',
        'exam_other' => 'Başka ders seç',
        'exam_board_title' => 'Sıralama Tablosu',
        'exam_board_sub' => 'En yüksek sonuçlar',
        'exam_board_rank' => 'Sıra',
        'exam_board_name' => 'Öğrenci',
        'exam_board_subject' => 'Ders',
        'exam_board_score' => 'Puan',
        'exam_board_percent' => 'Yüzde',
        'exam_board_empty' => 'Henüz sonuç yok.',
        'exam_err_name' => 'Adınızı en az 2 harfle yazın.',
        'exam_err_phone' => 'Geçerli bir telefon numarası yazın.',
        'exam_err_submit' => 'Sonuç gönderilemedi. Lütfen tekrar deneyin.',
        'exam_time_up' => 'Süre doldu! Sınav otomatik kontrol ediliyor...',
        'exam_close' => 'Kapat',
        'form_title' => 'Eğitim Danışmanımızla Görüşün',
        'form_sub' => 'Hangi grup ve derslerin size uygun olduğunu bilmiyor musunuz? Bilgilerinizi yazın, ücretsiz yönlendirelim.',
        'form_benefit_1' => 'İlk 20 kayıtlı öğrenciye %15 indirim',
        'form_benefit_2' => 'Birkart / Tamkart ile faizsiz taksit imkanı',
        'form_name' => 'Adınız Soyadınız',
        'form_name_ph' => 'Örn: Reşad Aliyev',
        'form_phone' => 'Telefon Numaranız',
        'form_phone_ph' => '+994 50 234 56 78',
        'form_course' => 'İlgilendiğiniz ders veya paket',
        'form_submit' => 'Ücretsiz Danışmanlık Al',
        'footer_desc' => 'Bu demo web sitesi üniversiteye hazırlık merkezleri ve eğitim platformları için Skyweb tarafından hazırlanmıştır.',
        'all_rights' => 'Tüm hakları saklıdır.',
    ],
    'ru' => [
        'banner_text' => 'Это демонстрационный сайт — Создан в Skyweb',
        'back_to_sky' => 'Назад в Skyweb',
        'brand_name' => 'Sky EDU',
        'brand_tag' => 'Академия подготовки к университету',
        'nav_subjects' => 'Предметы',
        'nav_groups' => 'Группы',
        'nav_mentors' => 'Преподаватели',
        'nav_pricing' => 'Цены',
        'nav_exam' => 'Пробный экзамен',
        'nav_board' => 'Доска успеха',
        'nav_enroll' => 'Записаться',
        'hero_badge' => 'ПОДГОТОВКА В ФОРМАТЕ DIM ДЛЯ ГРУПП I–IV',
        'hero_title_1' => 'Обеспечьте поступление',
        'hero_title_2' => 'в университет со Sky EDU',
        'hero_desc' => 'Подготовка по 9 основным школьным предметам для групп I–IV: опытные преподаватели, еженедельные пробные экзамены и рост по результатам.',
        'hero_cta' => 'Выбрать предметы',
        'hero_trial' => 'Бесплатный пробный экзамен',
        'stat_students' => '2 500+ студентов',
        'stat_rating' => '4.9/5 Удовлетворённость',
        'stat_admitted' => '87% Поступили',
        'stat_lbl_students' => 'Студенты',
        'stat_lbl_satisfaction' => 'Удовлетворённость',
        'stat_lbl_admitted' => 'Поступление в вуз',
        'hero_img_alt' => 'Студенты Sky EDU на занятии',
        'subjects_title' => 'Предметы и группы поступления',
        'subjects_sub' => '9 предметов по программе DIM, объединённые по группам I–IV.',
        'groups_heading' => 'Группы поступления',
        'group_1' => 'I группа',
        'group_2' => 'II группа',
        'group_3' => 'III группа',
        'group_4' => 'IV группа',
        'group_1_desc' => 'Технические и инженерные специальности',
        'group_2_desc' => 'Медицина, биология и аграрные специальности',
        'group_3_desc' => 'Гуманитарные, юридические и педагогические специальности',
        'group_4_desc' => 'Экономика, управление и международные отношения',
        'group_package' => 'Групповой пакет',
        'group_choose' => 'Выбрать пакет',
        'all_subjects_heading' => 'Все предметы',
        'subject_price_note' => '1 предмет',
        'subject_enroll' => 'Записаться',
        'subject_exam' => 'Пробный экзамен',
        'mentors_title' => 'Наши преподаватели',
        'mentors_sub' => 'Опытные преподаватели, готовящие в формате DIM.',
        'mentor_exp' => 'лет опыта',
        'mentor_subjects' => 'Предметы',
        'teacher_role_1' => 'Преподаватель математики и физики',
        'teacher_role_2' => 'Преподаватель азербайджанского языка и литературы',
        'teacher_role_3' => 'Преподаватель химии и биологии',
        'teacher_role_4' => 'Преподаватель английского языка',
        'teacher_role_5' => 'Преподаватель истории',
        'teacher_role_6' => 'Преподаватель русского языка',
        'pricing_title' => 'Пакеты подготовки',
        'pricing_sub' => 'Выберите формат под вашу цель — один предмет, групповой пакет или 1-на-1.',
        'plan_single' => 'Один предмет',
        'plan_group' => 'Групповой пакет',
        'plan_vip' => '1-на-1 индивидуально',
        'plan_best' => 'САМЫЙ ПОПУЛЯРНЫЙ',
        'plan_choose' => 'Оставить заявку',
        'plan_single_f1' => 'Полная подготовка по любому 1 предмету',
        'plan_single_f2' => 'Живые и записанные уроки, рабочие листы',
        'plan_single_f3' => 'Доступ ко всем пробным экзаменам',
        'plan_group_f1' => '3 предмета одной группы поступления',
        'plan_group_f2' => 'Еженедельные пробные экзамены в формате DIM',
        'plan_group_f3' => 'Объяснения преподавателей и поддержка наставника',
        'plan_group_f4' => 'Все материалы и отчёт об успеваемости',
        'plan_vip_f1' => '24 часа живых занятий с личным преподавателем',
        'plan_vip_f2' => 'Личный учебный план и ежедневный контроль',
        'plan_vip_f3' => 'Индивидуальные пробные экзамены и отчёты для родителей',
        'bundles_title' => 'Специальные предложения со скидкой',
        'bundles_sub' => 'Берите несколько предметов вместе и экономьте больше.',
        'bundle_offer' => 'ОСОБОЕ ПРЕДЛОЖЕНИЕ',
        'bundle_save' => 'Выгода',
        'bundle_old' => 'Было',
        'bundle_choose' => 'Выбрать пакет',
        'bundle_1_name' => 'Пакет из 2 предметов',
        'bundle_1_desc' => 'Любые 2 предмета вместе',
        'bundle_1_f1' => 'Полный доступ к любым 2 предметам',
        'bundle_1_f2' => 'Все живые уроки и материалы',
        'bundle_1_f3' => 'Участие в пробных экзаменах',
        'bundle_2_name' => 'Пакет из 4 предметов',
        'bundle_2_desc' => 'Любые 4 предмета из групп I–IV',
        'bundle_2_f1' => 'Все уроки по 4 предметам',
        'bundle_2_f2' => 'Все пробные экзамены и отчёт об успеваемости',
        'bundle_2_f3' => 'Поддержка преподавателей и сессии вопросов-ответов',
        'bundle_2_f4' => 'Консультация по стратегии поступления',
        'bundle_3_name' => '4 предмета + наставник 1-на-1',
        'bundle_3_desc' => 'Пакет из 4 предметов + поддержка личного преподавателя',
        'bundle_3_f1' => 'Всё из пакета 4 предметов',
        'bundle_3_f2' => '24 часа живых уроков с личным преподавателем',
        'bundle_3_f3' => 'Личный план подготовки и еженедельный отчёт',
        'bundle_3_f4' => 'Стратегия тестов и подготовка к собеседованию',
        'bundle_note' => 'Доступна беспроцентная рассрочка (Birkart / Tamkart).',
        'how_title' => 'Как это работает?',
        'how_sub' => 'Начните подготовку к университету за 4 простых шага.',
        'step_1_t' => 'Регистрация',
        'step_1_d' => 'Заполните онлайн-форму или напишите в WhatsApp — мы позвоним вам через 15 минут.',
        'step_2_t' => 'Тест уровня и план',
        'step_2_d' => 'Определяем ваш уровень и составляем индивидуальный план подготовки для вашей группы.',
        'step_3_t' => 'Уроки и пробные экзамены',
        'step_3_d' => 'Осваивайте темы на живых уроках и проверяйте себя на еженедельных пробных экзаменах.',
        'step_4_t' => 'Поступление',
        'step_4_d' => 'Отслеживайте результаты, закрывайте слабые темы и обеспечивайте поступление в вуз.',
        'services_title' => 'Наши услуги',
        'services_sub' => 'Сервисы поддержки на протяжении всей подготовки.',
        'svc_1_t' => 'Опытные преподаватели',
        'svc_1_d' => 'Преподаватели, глубоко знающие программу DIM и ориентированные на результат.',
        'svc_2_t' => 'Пробные экзамены в формате DIM',
        'svc_2_d' => 'Еженедельные пробные экзамены с мгновенным результатом и объяснениями.',
        'svc_3_t' => 'Групповые и индивидуальные занятия',
        'svc_3_d' => 'Групповые занятия по группам поступления или формат 1-на-1.',
        'svc_4_t' => 'Отчёты для родителей',
        'svc_4_d' => 'Посещаемость, динамика результатов и комментарии преподавателей.',
        'board_title' => 'Доска успешных студентов',
        'board_sub' => 'Наши студенты с высокими баллами DIM и специальности, на которые они поступили.',
        'board_score' => 'балл',
        'board_rank' => 'место',
        'board_q1' => '"Благодаря еженедельным пробным экзаменам я увидел свой реальный уровень и поднял балл выше 380."',
        'board_q2' => '"Объяснения ответов от преподавателей помогли мне быстро закрыть слабые темы."',
        'board_q3' => '"Занятия по биологии и химии сыграли решающую роль при поступлении в Медицинский университет."',
        'board_q4' => '"Проверка себя в реальных экзаменационных условиях придала мне большую уверенность."',
        'board_q5' => '"Индивидуальный план по математике помог мне набрать высокий балл в IV группе."',
        'board_q6' => '"Систематическое повторение хронологии по истории значительно улучшило мой результат."',
        'board_1_uni' => 'Университет ADA',
        'board_1_spec' => 'Компьютерные науки · I группа',
        'board_2_uni' => 'Азербайджанский государственный университет нефти и промышленности',
        'board_2_spec' => 'Нефтегазовая инженерия · I группа',
        'board_3_uni' => 'Азербайджанский медицинский университет',
        'board_3_spec' => 'Лечебное дело · II группа',
        'board_4_uni' => 'Бакинский государственный университет',
        'board_4_spec' => 'Юриспруденция · III группа',
        'board_5_uni' => 'Азербайджанский государственный экономический университет (UNEC)',
        'board_5_spec' => 'Международная экономика · IV группа',
        'board_6_uni' => 'Азербайджанский государственный педагогический университет',
        'board_6_spec' => 'Преподавание истории · III группа',
        'exam_title' => 'Пробные экзамены',
        'exam_sub' => 'Короткий онлайн-экзамен: 5 вопросов, 5 минут. Результат, объяснения и место в рейтинге сразу.',
        'exam_questions' => 'вопросов',
        'exam_minutes' => 'мин',
        'exam_start' => 'Начать экзамен',
        'exam_reg_title' => 'Регистрация на экзамен',
        'exam_reg_sub' => 'Введите имя и номер телефона, затем начните экзамен.',
        'exam_name' => 'Имя и фамилия',
        'exam_name_ph' => 'Например: Рашад Алиев',
        'exam_phone' => 'Номер телефона',
        'exam_phone_ph' => '+994 50 123 45 67',
        'exam_selected' => 'Выбранный предмет',
        'exam_begin' => 'Начать экзамен',
        'exam_prev' => 'Назад',
        'exam_next' => 'Далее',
        'exam_finish' => 'Завершить экзамен',
        'exam_time_left' => 'Осталось времени',
        'exam_progress' => 'Вопрос',
        'exam_q_of' => '/',
        'exam_submitting' => 'Проверяется...',
        'exam_result_title' => 'Ваш результат',
        'exam_correct' => 'Правильных',
        'exam_wrong' => 'Ошибок',
        'exam_percent' => 'Процент',
        'exam_rank' => 'Место в общем рейтинге',
        'exam_subject_rank' => 'Место по предмету',
        'exam_review_title' => 'Объяснение ответов',
        'exam_your_answer' => 'Ваш ответ',
        'exam_correct_answer' => 'Правильный ответ',
        'exam_unanswered' => 'Без ответа',
        'exam_explain' => 'Объяснение',
        'exam_retry' => 'Попробовать снова',
        'exam_other' => 'Выбрать другой предмет',
        'exam_board_title' => 'Таблица рейтинга',
        'exam_board_sub' => 'Лучшие результаты',
        'exam_board_rank' => 'Место',
        'exam_board_name' => 'Студент',
        'exam_board_subject' => 'Предмет',
        'exam_board_score' => 'Балл',
        'exam_board_percent' => 'Процент',
        'exam_board_empty' => 'Результатов пока нет.',
        'exam_err_name' => 'Введите имя (минимум 2 буквы).',
        'exam_err_phone' => 'Введите корректный номер телефона.',
        'exam_err_submit' => 'Не удалось отправить результат. Попробуйте снова.',
        'exam_time_up' => 'Время вышло! Экзамен проверяется автоматически...',
        'exam_close' => 'Закрыть',
        'form_title' => 'Консультация с учебным куратором',
        'form_sub' => 'Не знаете, какая группа и предметы вам подходят? Оставьте данные, и мы бесплатно поможем.',
        'form_benefit_1' => 'Скидка 15% первым 20 записавшимся студентам',
        'form_benefit_2' => 'Беспроцентная рассрочка (Birkart / Tamkart)',
        'form_name' => 'Ваше имя и фамилия',
        'form_name_ph' => 'Например: Рашад Алиев',
        'form_phone' => 'Номер телефона',
        'form_phone_ph' => '+994 50 234 56 78',
        'form_course' => 'Интересующий предмет или пакет',
        'form_submit' => 'Получить консультацию',
        'footer_desc' => 'Этот демонстрационный сайт создан Skyweb для центров подготовки к университету и образовательных платформ.',
        'all_rights' => 'Все права защищены.',
    ],
];
$lang = current_lang();
$t = $demo_texts[$lang] ?? $demo_texts['az'];

$subjectTexts = [
    'az' => [
        'math' => ['name' => 'Riyaziyyat', 'desc' => 'Riyazi məntiq, tənliklər, funksiyalar, həndəsə və DİM test tapşırıqları.'],
        'physics' => ['name' => 'Fizika', 'desc' => 'Mexanika, elektrik, optika və termodinamikadan DİM formatında mövzu və məsələ həlli.'],
        'chemistry' => ['name' => 'Kimya', 'desc' => 'Ümumi və üzvi kimyanın əsasları, hesablama məsələləri və reaksiya tənlikləri.'],
        'biology' => ['name' => 'Biologiya', 'desc' => 'Hüceyrə, genetika, insan fiziologiyası və ekologiya üzrə nəzəri və test hazırlığı.'],
        'az_lang' => ['name' => 'Azərbaycan dili', 'desc' => 'Orfoqrafiya, qrammatika, mətn təhlili və DİM testlərində rast gəlinən tapşırıq növləri.'],
        'literature' => ['name' => 'Ədəbiyyat', 'desc' => 'Azərbaycan və dünya ədəbiyyatı, əsər təhlili və yaradıcılıq xülasələri.'],
        'history' => ['name' => 'Tarix', 'desc' => 'Azərbaycan və ümumi tarix, xronologiya, tarixi şəxsiyyətlər və səbəb-nəticə təhlili.'],
        'english' => ['name' => 'İngilis dili', 'desc' => 'Qrammatika, oxu və mətn anlama, lüğət və DİM formatında testləşmə.'],
        'russian' => ['name' => 'Rus dili', 'desc' => 'Qrammatika, oxu, lüğət və DİM testlərinə uyğun praktiki çalışmalar.'],
    ],
    'en' => [
        'math' => ['name' => 'Mathematics', 'desc' => 'Mathematical logic, equations, functions, geometry and DIM-style test tasks.'],
        'physics' => ['name' => 'Physics', 'desc' => 'Mechanics, electricity, optics and thermodynamics with DIM-style problem solving.'],
        'chemistry' => ['name' => 'Chemistry', 'desc' => 'Fundamentals of general and organic chemistry, calculations and reaction equations.'],
        'biology' => ['name' => 'Biology', 'desc' => 'Theory and test practice in cell biology, genetics, human physiology and ecology.'],
        'az_lang' => ['name' => 'Azerbaijani Language', 'desc' => 'Orthography, grammar, text analysis and task types found in DIM tests.'],
        'literature' => ['name' => 'Literature', 'desc' => 'Azerbaijani and world literature, work analysis and author summaries.'],
        'history' => ['name' => 'History', 'desc' => 'Azerbaijani and world history, chronology, historical figures and cause-effect analysis.'],
        'english' => ['name' => 'English', 'desc' => 'Grammar, reading comprehension, vocabulary and DIM-style practice tests.'],
        'russian' => ['name' => 'Russian', 'desc' => 'Grammar, reading, vocabulary and practical exercises aligned with DIM tests.'],
    ],
    'tr' => [
        'math' => ['name' => 'Matematik', 'desc' => 'Matematik mantık, denklemler, fonksiyonlar, geometri ve DİM formatında test soruları.'],
        'physics' => ['name' => 'Fizik', 'desc' => 'Mekanik, elektrik, optik ve termodinamik konularında DİM formatında soru çözümü.'],
        'chemistry' => ['name' => 'Kimya', 'desc' => 'Genel ve organik kimyanın temelleri, hesaplama soruları ve tepkime denklemleri.'],
        'biology' => ['name' => 'Biyoloji', 'desc' => 'Hücre, genetik, insan fizyolojisi ve ekoloji üzerine teori ve test hazırlığı.'],
        'az_lang' => ['name' => 'Azerbaycan Dili', 'desc' => 'Dil bilgisi, yazım, metin analizi ve DİM testlerinde çıkan soru tipleri.'],
        'literature' => ['name' => 'Edebiyat', 'desc' => 'Azerbaycan ve dünya edebiyatı, eser analizi ve yazar özetleri.'],
        'history' => ['name' => 'Tarih', 'desc' => 'Azerbaycan ve genel tarih, kronoloji, tarihi kişilikler ve neden-sonuç analizi.'],
        'english' => ['name' => 'İngilizce', 'desc' => 'Dil bilgisi, okuma-anlama, kelime bilgisi ve DİM formatında test çalışmaları.'],
        'russian' => ['name' => 'Rusça', 'desc' => 'Dil bilgisi, okuma, kelime bilgisi ve DİM testlerine uygun pratik çalışmalar.'],
    ],
    'ru' => [
        'math' => ['name' => 'Математика', 'desc' => 'Математическая логика, уравнения, функции, геометрия и тестовые задания в формате DIM.'],
        'physics' => ['name' => 'Физика', 'desc' => 'Механика, электричество, оптика и термодинамика с решением задач в формате DIM.'],
        'chemistry' => ['name' => 'Химия', 'desc' => 'Основы общей и органической химии, расчётные задачи и уравнения реакций.'],
        'biology' => ['name' => 'Биология', 'desc' => 'Теория и практика тестов по цитологии, генетике, физиологии человека и экологии.'],
        'az_lang' => ['name' => 'Азербайджанский язык', 'desc' => 'Орфография, грамматика, анализ текста и типовые задания тестов DIM.'],
        'literature' => ['name' => 'Литература', 'desc' => 'Азербайджанская и мировая литература, анализ произведений и обзоры авторов.'],
        'history' => ['name' => 'История', 'desc' => 'История Азербайджана и всемирная история, хронология, личности и причинно-следственный анализ.'],
        'english' => ['name' => 'Английский язык', 'desc' => 'Грамматика, чтение и понимание текста, лексика и тесты в формате DIM.'],
        'russian' => ['name' => 'Русский язык', 'desc' => 'Грамматика, чтение, лексика и практические упражнения по формату тестов DIM.'],
    ],
];
$sTexts = $subjectTexts[$lang] ?? $subjectTexts['az'];
foreach ($sTexts as $sk => $sv) {
    $t['exam_subj_' . $sk] = $sv['name'];
}

$subjectGroups = [
    '1' => ['math', 'physics', 'chemistry'],
    '2' => ['math', 'biology', 'chemistry'],
    '3' => ['az_lang', 'literature', 'history'],
    '4' => ['math', 'az_lang', 'english', 'russian'],
];
$subjectOrder = ['math', 'physics', 'chemistry', 'biology', 'az_lang', 'literature', 'history', 'english', 'russian'];
$subjectMeta = [];
foreach ($subjectOrder as $key) {
    $groups = [];
    foreach ($subjectGroups as $gk => $gSubs) {
        if (in_array($key, $gSubs, true)) $groups[] = $gk;
    }
    $subjectMeta[$key] = ['groups' => $groups, 'name' => $sTexts[$key]['name'], 'desc' => $sTexts[$key]['desc']];
}

$boardStudents = [
    ['rank' => 1, 'name' => 'Aynur Məmmədova', 'score' => '384 / 400', 'photo' => '../../assets/img/edu/students/student-5.jpg', 'quote' => 'board_q1'],
    ['rank' => 2, 'name' => 'Tural Rzayev', 'score' => '378 / 400', 'photo' => '../../assets/img/edu/students/student-6.jpg', 'quote' => 'board_q2'],
    ['rank' => 3, 'name' => 'Leyla Məmmədli', 'score' => '374 / 400', 'photo' => '../../assets/img/edu/students/student-3.jpg', 'quote' => 'board_q3'],
    ['rank' => 4, 'name' => 'Murad Kazımzadə', 'score' => '369 / 400', 'photo' => '../../assets/img/edu/students/student-2.jpg', 'quote' => 'board_q4'],
    ['rank' => 5, 'name' => 'Zeynəb Qasımova', 'score' => '365 / 400', 'photo' => '../../assets/img/edu/students/student-1.jpg', 'quote' => 'board_q5'],
    ['rank' => 6, 'name' => 'Rəvan Əliyev', 'score' => '361 / 400', 'photo' => '../../assets/img/edu/students/student-4.jpg', 'quote' => 'board_q6'],
];

$instructors = [
    ['name' => 'Rəşad Əliyev', 'role' => 'teacher_role_1', 'exp' => 18, 'photo' => '../../assets/img/edu/teachers/teacher-1.jpg', 'subjects' => ['math', 'physics']],
    ['name' => 'Lalə Əhmədova', 'role' => 'teacher_role_2', 'exp' => 12, 'photo' => '../../assets/img/edu/teachers/teacher-2.jpg', 'subjects' => ['az_lang', 'literature']],
    ['name' => 'Orxan Məmmədov', 'role' => 'teacher_role_3', 'exp' => 11, 'photo' => '../../assets/img/edu/teachers/teacher-3.jpg', 'subjects' => ['chemistry', 'biology']],
    ['name' => 'Aysel Quliyeva', 'role' => 'teacher_role_4', 'exp' => 10, 'photo' => '../../assets/img/edu/teachers/teacher-4.jpg', 'subjects' => ['english']],
    ['name' => 'Elçin Hüseynov', 'role' => 'teacher_role_5', 'exp' => 14, 'photo' => '../../assets/img/edu/teachers/teacher-5.jpg', 'subjects' => ['history']],
    ['name' => 'Nərgiz İsmayılova', 'role' => 'teacher_role_6', 'exp' => 8, 'photo' => '../../assets/img/edu/teachers/teacher-6.jpg', 'subjects' => ['russian']],
];

$bundles = [
    ['key' => 'bundle_1', 'featured' => false, 'old' => 580, 'new' => 540, 'save' => 40, 'features' => ['bundle_1_f1', 'bundle_1_f2', 'bundle_1_f3']],
    ['key' => 'bundle_2', 'featured' => true, 'old' => 1160, 'new' => 890, 'save' => 270, 'features' => ['bundle_2_f1', 'bundle_2_f2', 'bundle_2_f3', 'bundle_2_f4']],
    ['key' => 'bundle_3', 'featured' => false, 'old' => 2360, 'new' => 1490, 'save' => 870, 'features' => ['bundle_3_f1', 'bundle_3_f2', 'bundle_3_f3', 'bundle_3_f4']],
];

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
    .demo-back-btn { display: inline-flex; align-items: center; gap: 6px; color: var(--neon-cyan); font-weight: 600; }
    .demo-back-btn:hover { text-shadow: 0 0 10px var(--neon-cyan); }
    .navbar {
      max-width: 1240px;
      margin: 0 auto;
      padding: 18px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 18px;
    }
    .brand { display: flex; align-items: center; gap: 10px; font-family: var(--font-heading); font-weight: 800; font-size: 25px; color: #fff; }
    .brand svg { color: var(--neon-cyan); filter: drop-shadow(0 0 8px var(--neon-cyan)); }
    .nav-menu { display: flex; gap: 18px; list-style: none; font-size: 14px; font-weight: 600; }
    .nav-menu a { color: var(--text-muted); transition: color 0.2s; }
    .nav-menu a:hover { color: var(--neon-cyan); }
    .btn-nav-enroll {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 800;
      padding: 10px 22px;
      border-radius: 999px;
      box-shadow: 0 0 20px var(--neon-glow);
      transition: all 0.2s;
      white-space: nowrap;
    }
    .btn-nav-enroll:hover { transform: translateY(-2px); box-shadow: 0 0 30px var(--neon-cyan); }
    .container { max-width: 1240px; margin: 0 auto; padding: 0 24px; }
    .hero {
      margin: 16px auto 56px;
      background: linear-gradient(135deg, rgba(0, 36, 36, 0.85) 0%, rgba(0, 18, 18, 0.95) 100%);
      border: 1px solid var(--border-glass);
      border-radius: 28px;
      padding: 52px 46px;
      display: grid;
      grid-template-columns: 1.15fr 0.85fr;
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
      margin-bottom: 18px;
    }
    .hero h1 { font-family: var(--font-heading); font-size: clamp(32px, 4.7vw, 52px); line-height: 1.15; font-weight: 900; margin-bottom: 14px; }
    .hero h1 span { background: linear-gradient(90deg, #fff 0%, var(--neon-cyan) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .hero p { color: var(--text-muted); font-size: 16px; margin-bottom: 28px; max-width: 540px; }
    .hero-actions { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 34px; }
    .btn-hero-primary {
      background: linear-gradient(135deg, var(--neon-cyan), #00e5ff);
      color: #000;
      font-weight: 800;
      font-size: 15px;
      padding: 13px 30px;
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
      padding: 13px 26px;
      border-radius: 999px;
      transition: all 0.3s;
    }
    .btn-hero-outline:hover { background: rgba(0,255,255,0.15); border-color: var(--neon-cyan); }
    .hero-stats { display: flex; gap: 26px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.08); flex-wrap: wrap; }
    .hero-stat-num { font-size: 21px; font-weight: 800; color: var(--neon-cyan); font-family: var(--font-heading); }
    .hero-stat-label { font-size: 12px; color: var(--text-muted); }
    .hero-media { border-radius: 20px; overflow: hidden; border: 1px solid var(--border-glass); box-shadow: 0 15px 35px rgba(0,0,0,0.6); }
    .hero-media img { width: 100%; height: 320px; object-fit: cover; display: block; filter: brightness(0.9); }

    .section-head { text-align: center; margin-bottom: 32px; }
    .section-head h2 { font-family: var(--font-heading); font-size: 32px; font-weight: 800; color: #fff; }
    .section-head p { color: var(--text-muted); font-size: 15px; margin-top: 4px; }
    .sub-heading { font-family: var(--font-heading); font-size: 22px; font-weight: 800; margin: 6px 0 18px; display: flex; align-items: center; gap: 10px; }
    .sub-heading::before { content: ''; width: 5px; height: 22px; background: var(--neon-cyan); border-radius: 99px; display: inline-block; }

    /* Admission groups */
    .groups-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 42px; }
    .group-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; padding: 22px; display: flex; flex-direction: column; transition: all .25s; }
    .group-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,255,255,.12); }
    .group-top { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
    .group-badge { width: 40px; height: 40px; border-radius: 12px; background: rgba(0,255,255,.12); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-family: var(--font-heading); font-weight: 900; display: flex; align-items: center; justify-content: center; font-size: 17px; }
    .group-card h3 { font-family: var(--font-heading); font-size: 19px; font-weight: 800; }
    .group-desc { color: var(--text-muted); font-size: 13px; margin-bottom: 14px; }
    .group-subjects { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; flex: 1; align-content: flex-start; }
    .group-chip { font-size: 11px; font-weight: 700; color: #cbd5e1; background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08); padding: 4px 9px; border-radius: 999px; }
    .group-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; border-top: 1px solid rgba(255,255,255,.06); padding-top: 14px; }
    .group-price { font-family: var(--font-heading); font-weight: 900; font-size: 21px; color: #fff; }
    .group-price small { display: block; font-family: var(--font-body); color: var(--text-muted); font-size: 11px; font-weight: 500; }
    .btn-group { background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-weight: 700; padding: 8px 12px; border-radius: 10px; font-size: 12px; transition: all .2s; }
    .btn-group:hover { background: var(--neon-cyan); color: #000; }

    /* Subject cards */
    .subjects-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 72px; }
    .subject-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 18px; padding: 20px; display: flex; flex-direction: column; transition: all .25s; }
    .subject-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,255,255,.12); }
    .subject-head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
    .subject-icon { width: 44px; height: 44px; border-radius: 13px; background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .subject-icon svg { width: 23px; height: 23px; }
    .subject-card h3 { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .subject-badges { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 3px; }
    .subject-badge { font-size: 10px; font-weight: 800; color: var(--neon-cyan); border: 1px solid rgba(0,255,255,.25); background: rgba(0,255,255,.07); padding: 1px 7px; border-radius: 999px; }
    .subject-desc { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; flex: 1; }
    .subject-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 13px; border-top: 1px solid rgba(255,255,255,.06); }
    .subject-price { font-family: var(--font-heading); font-weight: 900; font-size: 21px; color: #fff; line-height: 1.1; }
    .subject-price small { display: block; font-family: var(--font-body); color: var(--text-muted); font-size: 10px; font-weight: 500; }
    .subject-links { display: flex; align-items: center; gap: 8px; }
    .btn-subject-exam { color: var(--neon-cyan); font-size: 12px; font-weight: 700; padding: 7px 4px; background: transparent; }
    .btn-subject-exam:hover { text-decoration: underline; }
    .btn-subject { background: var(--neon-cyan); color: #001a1a; font-weight: 800; padding: 8px 13px; border-radius: 9px; font-size: 12px; box-shadow: 0 0 12px var(--neon-glow); }
    .btn-subject:hover { transform: translateY(-1px); }

    /* Teachers */
    .instructors-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-bottom: 72px; }
    .instructor-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; overflow: hidden; transition: all .3s; display: flex; flex-direction: column; }
    .instructor-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,255,255,.12); }
    .instructor-photo { width: 100%; height: 230px; object-fit: cover; object-position: center 22%; display: block; }
    .instructor-body { padding: 18px 20px 20px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
    .instructor-name { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .instructor-role { color: var(--neon-cyan); font-size: 13px; font-weight: 700; }
    .instructor-exp { color: var(--text-muted); font-size: 12px; }
    .mentor-tags { margin-top: 8px; font-size: 12px; color: #cbd5e1; border-top: 1px solid rgba(255,255,255,.06); padding-top: 9px; line-height: 1.6; }

    /* Pricing */
    .pricing-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 72px; }
    .pricing-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 22px; padding: 32px 26px; display: flex; flex-direction: column; position: relative; transition: all 0.3s; }
    .pricing-card.featured { background: linear-gradient(180deg, #003636 0%, #002222 100%); border-color: var(--neon-cyan); box-shadow: 0 15px 40px rgba(0, 255, 255, 0.18); }
    .pricing-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--neon-cyan); color: #000; font-weight: 900; font-size: 11px; padding: 3px 12px; border-radius: 999px; white-space: nowrap; }
    .pricing-card h3 { font-family: var(--font-heading); font-size: 21px; font-weight: 800; color: #fff; margin-bottom: 10px; }
    .price-num { font-size: 40px; font-weight: 900; color: #fff; font-family: var(--font-heading); margin-bottom: 22px; }
    .price-features { list-style: none; margin-bottom: 28px; flex: 1; display: flex; flex-direction: column; gap: 11px; }
    .price-features li { display: flex; align-items: flex-start; gap: 8px; font-size: 13px; color: #cbd5e1; }
    .price-features svg { color: var(--emerald); flex-shrink: 0; margin-top: 3px; }
    .btn-plan { background: rgba(255,255,255,0.08); border: 1px solid var(--border-glass); color: #fff; font-weight: 800; padding: 11px; border-radius: 12px; text-align: center; transition: all 0.2s; display: block; width: 100%; }
    .pricing-card.featured .btn-plan, .btn-plan:hover { background: var(--neon-cyan); color: #000; border-color: var(--neon-cyan); box-shadow: 0 0 15px var(--neon-glow); }

    /* Bundles */
    .bundles-wrap { margin-bottom: 72px; }
    .bundles-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; align-items: stretch; }
    .bundle-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 22px; padding: 30px 24px; display: flex; flex-direction: column; position: relative; transition: all .3s; }
    .bundle-card.featured { background: linear-gradient(180deg, #003636 0%, #002222 100%); border-color: var(--neon-cyan); box-shadow: 0 15px 40px rgba(0,255,255,.18); }
    .bundle-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: linear-gradient(90deg, var(--amber), #fbbf24); color: #001a1a; font-weight: 900; font-size: 11px; padding: 4px 14px; border-radius: 999px; white-space: nowrap; letter-spacing: .5px; }
    .bundle-card h3 { font-family: var(--font-heading); font-size: 20px; font-weight: 800; margin-bottom: 4px; }
    .bundle-desc { color: var(--neon-cyan); font-size: 13px; font-weight: 700; margin-bottom: 14px; }
    .bundle-prices { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
    .bundle-new { font-family: var(--font-heading); font-size: 36px; font-weight: 900; color: #fff; }
    .bundle-old { color: var(--text-muted); text-decoration: line-through; font-size: 14px; }
    .bundle-save { display: inline-block; align-self: flex-start; background: rgba(16,185,129,.15); color: #34d399; border: 1px solid rgba(16,185,129,.35); font-size: 12px; font-weight: 800; padding: 3px 10px; border-radius: 999px; margin-bottom: 16px; }
    .bundle-features { list-style: none; display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px; flex: 1; }
    .bundle-features li { display: flex; gap: 8px; font-size: 13px; color: #cbd5e1; align-items: flex-start; }
    .bundle-features li::before { content: '✓'; color: var(--emerald); font-weight: 800; flex-shrink: 0; }
    .bundle-note { text-align: center; color: var(--text-muted); font-size: 13px; margin-top: 18px; }

    /* How + services */
    .how-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 28px; }
    .how-step { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; padding: 22px; position: relative; }
    .step-num { width: 36px; height: 36px; border-radius: 50%; background: var(--neon-cyan); color: #001a1a; font-family: var(--font-heading); font-weight: 900; font-size: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; box-shadow: 0 0 16px var(--neon-glow); }
    .how-step h3 { font-family: var(--font-heading); font-size: 16px; font-weight: 800; margin-bottom: 6px; }
    .how-step p { color: var(--text-muted); font-size: 13px; }
    .services-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 72px; }
    .service-card { background: linear-gradient(135deg, rgba(0,255,255,.07), rgba(0,39,39,.8)); border: 1px solid var(--border-glass); border-radius: 18px; padding: 20px; }
    .service-icon { width: 40px; height: 40px; border-radius: 11px; background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); display: flex; align-items: center; justify-content: center; margin-bottom: 10px; }
    .service-icon svg { width: 21px; height: 21px; }
    .service-card h3 { font-family: var(--font-heading); font-size: 15px; font-weight: 800; margin-bottom: 5px; }
    .service-card p { color: var(--text-muted); font-size: 13px; }

    /* Student board */
    .board-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-bottom: 72px; }
    .student-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; transition: all .3s; }
    .student-card:hover { border-color: var(--neon-cyan); transform: translateY(-4px); }
    .student-photo-wrap { position: relative; height: 220px; overflow: hidden; }
    .student-photo { width: 100%; height: 100%; object-fit: cover; object-position: center 20%; display: block; }
    .student-rank { position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #001a1a; font-weight: 900; font-size: 12px; padding: 4px 11px; border-radius: 999px; box-shadow: 0 4px 14px rgba(0,0,0,.4); }
    .student-score-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(0,20,20,.88); border: 1px solid var(--neon-cyan); color: var(--neon-cyan); font-weight: 800; font-size: 12px; padding: 5px 10px; border-radius: 10px; backdrop-filter: blur(6px); }
    .student-body { padding: 18px 20px 20px; display: flex; flex-direction: column; gap: 3px; flex: 1; }
    .student-name { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .student-uni { color: var(--neon-cyan); font-size: 12px; font-weight: 700; }
    .student-role { color: var(--text-muted); font-size: 12px; }
    .student-quote { margin-top: 9px; padding-top: 9px; border-top: 1px solid rgba(255,255,255,.06); color: #cbd5e1; font-size: 13px; font-style: italic; }

    /* Trial exam (compact) */
    .exam-wrap { background: linear-gradient(135deg, #002d2d 0%, #001919 100%); border: 1px solid var(--border-glass); border-radius: 26px; padding: 32px; margin-bottom: 72px; }
    .exam-wrap .section-head { margin-bottom: 22px; }
    .exam-subjects { display: grid; grid-template-columns: repeat(3, 1fr); gap: 11px; margin-bottom: 20px; }
    .exam-subject-card { background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 14px; padding: 12px 14px; text-align: left; color: #fff; transition: all .2s; display: flex; align-items: center; gap: 11px; }
    .exam-subject-card:hover, .exam-subject-card.active { border-color: var(--neon-cyan); box-shadow: 0 0 18px rgba(0,255,255,.16); }
    .exam-subject-card.active { background: rgba(0,255,255,.09); }
    .exam-subject-icon { width: 38px; height: 38px; border-radius: 11px; background: rgba(0,255,255,.1); border: 1px solid rgba(0,255,255,.2); color: var(--neon-cyan); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .exam-subject-icon svg { width: 20px; height: 20px; }
    .exam-subject-info { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
    .exam-subject-title { font-family: var(--font-heading); font-weight: 800; font-size: 14px; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .exam-subject-meta { font-size: 11px; color: var(--text-muted); }
    .exam-hidden { display: none !important; }
    .exam-reg, .exam-runner { background: rgba(0,18,18,.65); border: 1px solid var(--border-glass); border-radius: 18px; padding: 22px; }
    .exam-reg h3 { font-family: var(--font-heading); font-size: 18px; font-weight: 800; margin-bottom: 3px; }
    .exam-reg p { color: var(--text-muted); font-size: 13px; margin-bottom: 13px; }
    .exam-reg-selected { display: inline-block; background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-size: 12px; font-weight: 700; padding: 5px 11px; border-radius: 999px; margin-bottom: 13px; }
    .exam-reg-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; }
    .exam-field { display: flex; flex-direction: column; gap: 5px; }
    .exam-field label { font-size: 12px; font-weight: 700; color: #cbd5e1; }
    .exam-field input { background: rgba(0,18,18,.7); border: 1px solid var(--border-glass); padding: 10px 13px; border-radius: 10px; color: #fff; font-family: inherit; outline: none; min-width: 0; font-size: 14px; }
    .exam-field input:focus { border-color: var(--neon-cyan); box-shadow: 0 0 15px rgba(0,255,255,.25); }
    .exam-err { color: #fca5a5; font-size: 13px; margin-top: 9px; min-height: 16px; }
    .exam-runner-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .exam-run-subject { font-family: var(--font-heading); font-weight: 800; font-size: 17px; }
    .exam-run-info { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .exam-pill { background: rgba(0,255,255,.1); border: 1px solid var(--border-glass); color: var(--neon-cyan); font-weight: 800; font-size: 12px; padding: 6px 11px; border-radius: 999px; }
    .exam-pill.timer { color: #fff; min-width: 82px; text-align: center; }
    .exam-pill.timer.low { color: #fca5a5; border-color: #ef4444; }
    .exam-progress-bar { height: 6px; background: rgba(255,255,255,.08); border-radius: 999px; overflow: hidden; margin-bottom: 16px; }
    .exam-progress-fill { height: 100%; background: linear-gradient(90deg, var(--neon-cyan), #818cf8); border-radius: 999px; transition: width .25s; }
    .exam-question { font-family: var(--font-heading); font-size: 17px; font-weight: 800; line-height: 1.4; margin-bottom: 14px; }
    .exam-options { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 16px; }
    .exam-option { display: flex; align-items: center; gap: 9px; background: rgba(0,39,39,.7); border: 1px solid var(--border-glass); border-radius: 11px; padding: 10px 12px; color: #e2e8f0; font-size: 13px; cursor: pointer; transition: all .18s; text-align: left; }
    .exam-option:hover { border-color: var(--neon-cyan); }
    .exam-option.selected { border-color: var(--neon-cyan); background: rgba(0,255,255,.12); color: #fff; box-shadow: 0 0 14px rgba(0,255,255,.15); }
    .exam-option-letter { width: 24px; height: 24px; border-radius: 50%; border: 1px solid var(--border-glass); display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; flex-shrink: 0; }
    .exam-option.selected .exam-option-letter { background: var(--neon-cyan); color: #001a1a; border-color: var(--neon-cyan); }
    .exam-nav { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .exam-btn { border-radius: 11px; padding: 10px 20px; font-weight: 800; font-size: 13px; transition: all .2s; }
    .exam-btn-primary { background: var(--neon-cyan); color: #001a1a; box-shadow: 0 0 18px var(--neon-glow); }
    .exam-btn-primary:hover { transform: translateY(-2px); }
    .exam-btn-ghost { background: rgba(255,255,255,.06); border: 1px solid var(--border-glass); color: #fff; }
    .exam-btn-ghost:hover { border-color: var(--neon-cyan); }
    .exam-btn:disabled { opacity: .45; cursor: not-allowed; transform: none; }
    .result-head { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
    .result-head h3 { font-family: var(--font-heading); font-size: 22px; font-weight: 900; }
    .result-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
    .result-stat { background: rgba(0,39,39,.75); border: 1px solid var(--border-glass); border-radius: 15px; padding: 15px; text-align: center; }
    .result-stat-num { font-family: var(--font-heading); font-size: 27px; font-weight: 900; color: var(--neon-cyan); line-height: 1.1; }
    .result-stat-lbl { color: var(--text-muted); font-size: 11px; margin-top: 4px; }
    .review-title { font-family: var(--font-heading); font-size: 17px; font-weight: 800; margin-bottom: 12px; }
    .review-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px; }
    .review-item { background: rgba(0,39,39,.6); border: 1px solid var(--border-glass); border-left: 4px solid var(--emerald); border-radius: 11px; padding: 13px; }
    .review-item.wrong { border-left-color: #ef4444; }
    .review-q { font-weight: 700; font-size: 13px; margin-bottom: 6px; }
    .review-line { font-size: 12px; color: #cbd5e1; margin-bottom: 3px; }
    .review-line b { color: #fff; }
    .review-line.ok b { color: #34d399; }
    .review-line.bad b { color: #fca5a5; }
    .review-explain { margin-top: 7px; font-size: 12px; color: var(--text-muted); border-top: 1px dashed rgba(255,255,255,.1); padding-top: 7px; }
    .exam-board { background: rgba(0,18,18,.65); border: 1px solid var(--border-glass); border-radius: 18px; padding: 22px; margin-top: 20px; }
    .exam-board-head { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
    .exam-board-head h3 { font-family: var(--font-heading); font-size: 18px; font-weight: 800; }
    .exam-board-head span { color: var(--text-muted); font-size: 12px; }
    .lb-scroll { overflow-x: auto; }
    .leaderboard-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 500px; }
    .leaderboard-table th { text-align: left; color: var(--text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: .6px; padding: 9px 11px; border-bottom: 1px solid var(--border-glass); }
    .leaderboard-table td { padding: 10px 11px; border-bottom: 1px solid rgba(255,255,255,.05); color: #e2e8f0; }
    .leaderboard-table tr.me td { background: rgba(0,255,255,.08); color: #fff; font-weight: 700; }
    .lb-rank { display: inline-flex; width: 26px; height: 26px; border-radius: 50%; align-items: center; justify-content: center; background: rgba(255,255,255,.08); font-weight: 800; font-size: 11px; }
    .lb-rank.top1 { background: linear-gradient(135deg,#fbbf24,#f59e0b); color: #001a1a; }
    .lb-rank.top2 { background: #cbd5e1; color: #001a1a; }
    .lb-rank.top3 { background: #d97706; color: #fff; }
    .lb-empty { color: var(--text-muted); font-size: 13px; padding: 14px 0; }

    /* Enrollment */
    .enroll-section { background: linear-gradient(135deg, #002d2d 0%, #001919 100%); border: 1px solid var(--border-glass); border-radius: 24px; padding: 42px; display: grid; grid-template-columns: 1fr 1fr; gap: 36px; align-items: center; margin-bottom: 72px; }
    .enroll-section h2 { font-family: var(--font-heading); font-size: 30px; font-weight: 900; margin-bottom: 10px; }
    .enroll-sub { color: var(--text-muted); font-size: 14px; margin-bottom: 20px; }
    .enroll-benefits { display: flex; flex-direction: column; gap: 10px; font-size: 13px; color: #cbd5e1; }
    .enroll-benefits div { display: flex; align-items: center; gap: 8px; }
    .enroll-form { display: flex; flex-direction: column; gap: 14px; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    .form-group label { font-size: 12px; font-weight: 700; color: #cbd5e1; }
    .form-group input, .form-group select { background: rgba(0, 18, 18, 0.7); border: 1px solid var(--border-glass); padding: 11px 14px; border-radius: 10px; color: #fff; font-family: inherit; outline: none; font-size: 14px; }
    .form-group select option { background: #002424; color: #fff; }
    .form-group input:focus, .form-group select:focus { border-color: var(--neon-cyan); box-shadow: 0 0 15px rgba(0, 255, 255, 0.25); }
    .btn-submit-enroll { background: var(--neon-cyan); color: #000; font-weight: 900; padding: 13px; border-radius: 12px; margin-top: 6px; box-shadow: 0 0 20px var(--neon-glow); transition: all 0.2s; }
    .btn-submit-enroll:hover { transform: translateY(-2px); box-shadow: 0 0 30px var(--neon-cyan); }

    .float-wa { position: fixed; bottom: 24px; right: 24px; background: #25d366; color: #fff; width: 56px; height: 56px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4); z-index: 999; transition: all 0.3s; }
    .float-wa:hover { transform: scale(1.1); box-shadow: 0 10px 30px rgba(37, 211, 102, 0.7); }
    footer { background: #001111; border-top: 1px solid var(--border-glass); padding: 36px 24px 22px; text-align: center; }
    footer p { color: var(--text-muted); font-size: 13px; margin-bottom: 6px; }

    @media (max-width: 1080px) {
      .groups-grid { grid-template-columns: repeat(2, 1fr); }
      .subjects-grid, .instructors-grid { grid-template-columns: repeat(2, 1fr); }
      .services-grid, .how-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 900px) {
      .nav-menu { display: none; }
      .hero { grid-template-columns: 1fr; padding: 32px 22px; }
      .hero-media { display: none; }
      .pricing-grid, .bundles-grid, .board-grid { grid-template-columns: 1fr; }
      .enroll-section { grid-template-columns: 1fr; padding: 28px 20px; }
      .exam-wrap { padding: 24px 16px; }
      .exam-reg-form { grid-template-columns: 1fr; }
      .exam-options { grid-template-columns: 1fr; }
      .result-stats { grid-template-columns: repeat(2, 1fr); }
      .section-head h2 { font-size: 26px; }
    }
    @media (max-width: 640px) {
      .navbar { padding: 14px 16px; }
      .brand { font-size: 21px; }
      .btn-nav-enroll { padding: 8px 16px; font-size: 13px; }
      .container { padding: 0 16px; }
      .groups-grid, .subjects-grid, .instructors-grid, .services-grid, .how-grid { grid-template-columns: 1fr; }
      .exam-subjects { grid-template-columns: 1fr 1fr; }
      .exam-runner, .exam-reg, .exam-board { padding: 16px; }
      .exam-question { font-size: 15px; }
      .result-stat-num { font-size: 22px; }
      .hero-stats { gap: 18px; }
      .hero p { font-size: 14px; }
      .hero h1 { font-size: 30px; }
      .float-wa { width: 50px; height: 50px; bottom: 16px; right: 16px; }
    }
    @media (max-width: 400px) {
      .exam-subjects { grid-template-columns: 1fr; }
    }
  </style>
  <link rel="stylesheet" href="assets/demo-kit.css">
  <?= render_i18n_script() ?>
  <script defer src="../../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
</head>
<body data-dk-demo="education" data-dk-accent="#818cf8" data-dk-phone="994503936998" data-dk-sticky data-dk-action="submitEnroll" data-dk-sticky-label="<?= e($t['nav_enroll']) ?>">
  <script src="assets/demo-kit.js"></script>

<?php
$subjectIcons = [
    'math' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 7h8M8 11h2M12 11h2M16 11h.01M8 15h2M12 15h2M16 15h.01"/></svg>',
    'physics' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="2"/><ellipse cx="12" cy="12" rx="9" ry="4"/><ellipse cx="12" cy="12" rx="9" ry="4" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="9" ry="4" transform="rotate(120 12 12)"/></svg>',
    'chemistry' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3"/><path d="M8 15h8"/></svg>',
    'biology' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20c0-8 5-13 12-15-1 7-5 13-12 15Z"/><path d="M7 20c3-5 6-8 10-11"/></svg>',
    'az_lang' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6c-2-2-5-2-8-1v14c3-1 6-1 8 1 2-2 5-2 8-1V5c-3-1-6-1-8 1Z"/><path d="M12 6v14"/></svg>',
    'literature' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4c-6 1-11 5-14 11l-2 5 5-2c6-3 10-8 11-14Z"/><path d="M4 20 14 10"/></svg>',
    'history' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'english' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>',
    'russian' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-8 8H7l-4 2 1.5-4.5A8 8 0 1 1 21 12Z"/><path d="M8 11h8M8 15h5"/></svg>',
];
$romanGroups = ['1' => 'I', '2' => 'II', '3' => 'III', '4' => 'IV'];
$checkSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
?>

  <div class="sky-demo-bar">
    <div style="display: flex; align-items: center; gap: 8px;">
      <span class="demo-pill">DEMO</span>
      <span><?= e($t['banner_text']) ?></span>
    </div>
    <a href="../../index.php?lang=<?= e($lang) ?>" class="demo-back-btn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
      <?= e($t['back_to_sky']) ?>
    </a>
  </div>

  <header class="navbar">
    <a href="#" class="brand">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
      </svg>
      <?= e($t['brand_name']) ?>
    </a>
    <nav class="nav-menu">
      <a href="#subjects"><?= e($t['nav_subjects']) ?></a>
      <a href="#groups"><?= e($t['nav_groups']) ?></a>
      <a href="#mentors"><?= e($t['nav_mentors']) ?></a>
      <a href="#pricing"><?= e($t['nav_pricing']) ?></a>
      <a href="#exam"><?= e($t['nav_exam']) ?></a>
      <a href="#reviews"><?= e($t['nav_board']) ?></a>
    </nav>
    <a href="#enroll" class="btn-nav-enroll"><?= e($t['nav_enroll']) ?></a>
  </header>

  <main class="container">
    <section class="hero">
      <div>
        <span class="hero-tag">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          <?= e($t['hero_badge']) ?>
        </span>
        <h1><?= e($t['hero_title_1']) ?><br><span><?= e($t['hero_title_2']) ?></span></h1>
        <p><?= e($t['hero_desc']) ?></p>
        <div class="hero-actions">
          <a href="#subjects" class="btn-hero-primary">
            <?= e($t['hero_cta']) ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
          </a>
          <a href="#exam" class="btn-hero-outline"><?= e($t['hero_trial']) ?></a>
        </div>
        <div class="hero-stats">
          <div>
            <div class="hero-stat-num"><?= e($t['stat_students']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_students']) ?></div>
          </div>
          <div>
            <div class="hero-stat-num"><?= e($t['stat_rating']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_satisfaction']) ?></div>
          </div>
          <div>
            <div class="hero-stat-num"><?= e($t['stat_admitted']) ?></div>
            <div class="hero-stat-label"><?= e($t['stat_lbl_admitted']) ?></div>
          </div>
        </div>
      </div>
      <div class="hero-media">
        <img src="../../assets/img/edu/hero.jpg" alt="<?= e($t['hero_img_alt']) ?>" loading="eager">
      </div>
    </section>

    <section id="subjects">
      <div class="section-head">
        <h2><?= e($t['subjects_title']) ?></h2>
        <p><?= e($t['subjects_sub']) ?></p>
      </div>

      <h3 class="sub-heading" id="groups"><?= e($t['groups_heading']) ?></h3>
      <div class="groups-grid">
        <?php foreach ($subjectGroups as $gk => $gSubs): ?>
          <div class="group-card">
            <div class="group-top">
              <span class="group-badge"><?= e($romanGroups[$gk]) ?></span>
              <h3><?= e($t['group_' . $gk]) ?></h3>
            </div>
            <p class="group-desc"><?= e($t['group_' . $gk . '_desc']) ?></p>
            <div class="group-subjects">
              <?php foreach ($gSubs as $sk): ?>
                <span class="group-chip"><?= e($subjectMeta[$sk]['name']) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="group-foot">
              <div class="group-price">690 ₼<small><?= e($t['group_package']) ?></small></div>
              <button type="button" class="btn-group" onclick="submitBundle('<?= e($t['group_' . $gk]) ?> — 690 ₼')"><?= e($t['group_choose']) ?></button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <h3 class="sub-heading"><?= e($t['all_subjects_heading']) ?></h3>
      <div class="subjects-grid">
        <?php foreach ($subjectOrder as $sk): ?>
          <?php $sm = $subjectMeta[$sk]; ?>
          <div class="subject-card">
            <div class="subject-head">
              <span class="subject-icon"><?= $subjectIcons[$sk] ?></span>
              <div>
                <h3><?= e($sm['name']) ?></h3>
                <div class="subject-badges">
                  <?php foreach ($sm['groups'] as $g): ?>
                    <span class="subject-badge"><?= e($t['group_' . $g]) ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <p class="subject-desc"><?= e($sm['desc']) ?></p>
            <div class="subject-foot">
              <div class="subject-price">290 ₼<small><?= e($t['subject_price_note']) ?></small></div>
              <div class="subject-links">
                <button type="button" class="btn-subject-exam" onclick="pickExamSubject('<?= e($sk) ?>')"><?= e($t['subject_exam']) ?></button>
                <a href="#enroll" class="btn-subject"><?= e($t['subject_enroll']) ?></a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="mentors">
      <div class="section-head">
        <h2><?= e($t['mentors_title']) ?></h2>
        <p><?= e($t['mentors_sub']) ?></p>
      </div>
      <div class="instructors-grid">
        <?php foreach ($instructors as $ins): ?>
          <div class="instructor-card">
            <img class="instructor-photo" src="<?= e($ins['photo']) ?>" alt="<?= e($ins['name']) ?>" loading="lazy">
            <div class="instructor-body">
              <div class="instructor-name"><?= e($ins['name']) ?></div>
              <div class="instructor-role"><?= e($t[$ins['role']]) ?></div>
              <div class="instructor-exp"><?= e($ins['exp']) ?> <?= e($t['mentor_exp']) ?></div>
              <div class="mentor-tags"><strong><?= e($t['mentor_subjects']) ?>:</strong> <?php
                $insSubs = [];
                foreach ($ins['subjects'] as $isk) { $insSubs[] = $subjectMeta[$isk]['name']; }
                echo e(implode(' · ', $insSubs));
              ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="pricing">
      <div class="section-head">
        <h2><?= e($t['pricing_title']) ?></h2>
        <p><?= e($t['pricing_sub']) ?></p>
      </div>
      <div class="pricing-grid">
        <div class="pricing-card">
          <h3><?= e($t['plan_single']) ?></h3>
          <div class="price-num">290 ₼</div>
          <ul class="price-features">
            <li><?= $checkSvg ?><span><?= e($t['plan_single_f1']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_single_f2']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_single_f3']) ?></span></li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>
        <div class="pricing-card featured">
          <span class="pricing-badge"><?= e($t['plan_best']) ?></span>
          <h3><?= e($t['plan_group']) ?></h3>
          <div class="price-num" style="color:var(--neon-cyan);">690 ₼</div>
          <ul class="price-features">
            <li><?= $checkSvg ?><span><?= e($t['plan_group_f1']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_group_f2']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_group_f3']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_group_f4']) ?></span></li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>
        <div class="pricing-card">
          <h3><?= e($t['plan_vip']) ?></h3>
          <div class="price-num">1,200 ₼</div>
          <ul class="price-features">
            <li><?= $checkSvg ?><span><?= e($t['plan_vip_f1']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_vip_f2']) ?></span></li>
            <li><?= $checkSvg ?><span><?= e($t['plan_vip_f3']) ?></span></li>
          </ul>
          <a href="#enroll" class="btn-plan"><?= e($t['plan_choose']) ?></a>
        </div>
      </div>
    </section>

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
            <button type="button" class="btn-plan" onclick="submitBundle('<?= e($bName) ?> — <?= e($b['new']) ?> ₼')"><?= e($t['bundle_choose']) ?></button>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="bundle-note"><?= e($t['bundle_note']) ?></p>
    </section>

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
      <div class="section-head" style="margin-top:34px;">
        <h2><?= e($t['services_title']) ?></h2>
        <p><?= e($t['services_sub']) ?></p>
      </div>
      <div class="services-grid">
        <div class="service-card">
          <div class="service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <h3><?= e($t['svc_1_t']) ?></h3><p><?= e($t['svc_1_d']) ?></p>
        </div>
        <div class="service-card">
          <div class="service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg></div>
          <h3><?= e($t['svc_2_t']) ?></h3><p><?= e($t['svc_2_d']) ?></p>
        </div>
        <div class="service-card">
          <div class="service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
          <h3><?= e($t['svc_3_t']) ?></h3><p><?= e($t['svc_3_d']) ?></p>
        </div>
        <div class="service-card">
          <div class="service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg></div>
          <h3><?= e($t['svc_4_t']) ?></h3><p><?= e($t['svc_4_d']) ?></p>
        </div>
      </div>
    </section>

    <section id="reviews">
      <div class="section-head">
        <h2><?= e($t['board_title']) ?></h2>
        <p><?= e($t['board_sub']) ?></p>
      </div>
      <div class="board-grid">
        <?php foreach ($boardStudents as $bi => $st): ?>
          <div class="student-card">
            <div class="student-photo-wrap">
              <img class="student-photo" src="<?= e($st['photo']) ?>" alt="<?= e($st['name']) ?>" loading="lazy">
              <span class="student-rank">#<?= e($st['rank']) ?> <?= e($t['board_rank']) ?></span>
              <span class="student-score-badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="vertical-align:-2px;margin-right:3px"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4ZM7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3"/></svg><?= e($st['score']) ?> <?= e($t['board_score']) ?>
              </span>
            </div>
            <div class="student-body">
              <div class="student-name"><?= e($st['name']) ?></div>
              <div class="student-uni"><?= e($t['board_' . ($bi + 1) . '_uni']) ?></div>
              <div class="student-role"><?= e($t['board_' . ($bi + 1) . '_spec']) ?></div>
              <p class="student-quote"><?= e($t[$st['quote']]) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="exam">
      <div class="exam-wrap">
        <div class="section-head">
          <h2><?= e($t['exam_title']) ?></h2>
          <p><?= e($t['exam_sub']) ?></p>
        </div>

        <div class="exam-subjects" id="examSubjects">
          <?php foreach ($examSubjects as $key => $subj): ?>
            <?php $qCount = count($subj['questions']); ?>
            <button type="button" class="exam-subject-card" data-subject="<?= e($key) ?>" onclick="pickExamSubject('<?= e($key) ?>')">
              <span class="exam-subject-icon" aria-hidden="true"><?= $subjectIcons[$key] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>' ?></span>
              <span class="exam-subject-info">
                <span class="exam-subject-title"><?= e($t['exam_subj_' . $key]) ?></span>
                <span class="exam-subject-meta"><?= e($qCount) ?> <?= e($t['exam_questions']) ?> · <?= e($subj['minutes']) ?> <?= e($t['exam_minutes']) ?></span>
              </span>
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

    <section id="enroll" class="enroll-section">
      <div>
        <h2><?= e($t['form_title']) ?></h2>
        <p class="enroll-sub"><?= e($t['form_sub']) ?></p>
        <div class="enroll-benefits">
          <div>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--neon-cyan)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span><?= e($t['form_benefit_1']) ?></span>
          </div>
          <div>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--neon-cyan)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span><?= e($t['form_benefit_2']) ?></span>
          </div>
        </div>
      </div>

      <form class="enroll-form" id="enrollForm" onsubmit="event.preventDefault(); submitEnroll();">
        <div class="form-group">
          <label><?= e($t['form_name']) ?></label>
          <input type="text" placeholder="<?= e($t['form_name_ph']) ?>" required>
        </div>
        <div class="form-group">
          <label><?= e($t['form_phone']) ?></label>
          <input type="tel" placeholder="<?= e($t['form_phone_ph']) ?>" required>
        </div>
        <div class="form-group">
          <label><?= e($t['form_course']) ?></label>
          <select>
            <?php foreach ($subjectOrder as $sk): ?>
              <option><?= e($subjectMeta[$sk]['name']) ?> — 290 ₼</option>
            <?php endforeach; ?>
            <option><?= e($t['plan_group']) ?> — 690 ₼</option>
            <option><?= e($t['plan_vip']) ?> — 1,200 ₼</option>
            <?php foreach ($bundles as $b): ?>
              <option><?= e($t[$b['key'] . '_name']) ?> — <?= e($b['new']) ?> ₼</option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn-submit-enroll"><?= e($t['form_submit']) ?></button>
      </form>
    </section>
  </main>

  <a href="https://wa.me/994503936998?text=Salam%2C%20Sky%20EDU%20kurslari%20haqqinda%20melumat%20almaq%20isteyirem" target="_blank" class="float-wa" title="WhatsApp" aria-label="WhatsApp">
    <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor">
      <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 6.46 17.5 2 12.04 2M12.05 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 14.99 3.81 13.47 3.81 11.91C3.81 7.37 7.5 3.69 12.05 3.69C14.25 3.69 16.32 4.55 17.88 6.11C19.44 7.67 20.3 9.74 20.3 11.92C20.28 16.46 16.59 20.15 12.05 20.15Z"/>
    </svg>
  </a>

  <footer>
    <p><?= e($t['footer_desc']) ?></p>
    <p>&copy; <?= date('Y') ?> <?= e($t['brand_name']) ?> &bull; Powered by <span style="color:var(--neon-cyan); font-weight:700;">Skyweb.az</span> &bull; <?= e($t['all_rights']) ?></p>
  </footer>

  <script>
    function submitEnroll() {
      const selectEl = document.querySelector('#enrollForm select');
      const courseOpts = selectEl
        ? Array.from(selectEl.options).map(function (o) { const v = o.textContent.trim(); return { value: v, label: v }; })
        : [];
      DK.sheet({
        eyebrow: DK.pick('QEYDİYYAT', 'ENROLLMENT', 'ЗАПИСЬ НА КУРС', 'KAYIT'),
        title: DK.pick('Qeydiyyat', 'Enrollment', 'Записаться на курс', 'Kaydol'),
        sub: DK.pick('Yerinizi ayırın — menecer 1 iş günü ərzində sizinlə əlaqə saxlayacaq.',
                    'Reserve your seat — a manager will contact you within 1 business day.',
                    'Забронируйте место — менеджер свяжется с вами в течение 1 рабочего дня.',
                    'Yerinizi ayırın — yönetici 1 iş günü içinde sizinle iletişime geçecek.'),
        submitText: DK.pick('Qeydiyyatı tamamla', 'Complete enrollment', 'Завершить запись', 'Kaydı tamamla'),
        submitIcon: '💬',
        fields: [
          { name: 'course', label: DK.pick('Fənn və ya paket', 'Subject or package', 'Предмет или пакет', 'Ders veya paket'), type: 'select', required: true, options: courseOpts },
          { name: 'format', label: DK.pick('Format', 'Format', 'Формат', 'Format'), type: 'select', required: true,
            options: [DK.pick('Qrup dərsləri (ofisdə)', 'Group lessons (on-campus)', 'Групповые занятия (в офисе)', 'Grup dersleri (ofiste)'),
                      DK.pick('Onlayn canlı', 'Live online', 'Онлайн вживую', 'Canlı online'),
                      DK.pick('1-on-1 fərdi', '1-on-1 private', '1-на-1 индивидуально', 'Birebir özel')] },
          { name: 'name', label: DK.t.name, placeholder: DK.t.namePh, required: true },
          { name: 'phone', label: DK.t.phone, type: 'tel', placeholder: DK.t.phonePh, required: true },
          { name: 'note', label: DK.t.note, type: 'textarea', rows: 2, placeholder: DK.t.notePh }
        ]
      }).then(function (d) {
        if (!d) return;
        DK.toast(DK.pick('Qeydiyyat qəbul edildi!', 'Enrollment received!', 'Заявка принята!', 'Kayıt alındı!'));
        DK.wa('Salam! Sky EDU qeydiyyat:\nFənn/paket: ' + d.course +
          '\nFormat: ' + d.format + '\nAd: ' + d.name + '\nTel: +994 ' + DK.fmtPhone(d.phone) +
          (d.note ? '\nQeyd: ' + d.note : ''));
      });
    }

    function submitBundle(bundleName) {
      if (typeof DK === 'undefined' || !DK.sheet) {
        location.hash = '#enroll';
        return;
      }
      DK.sheet({
        eyebrow: DK.pick('QEYDİYYAT', 'ENROLLMENT', 'ЗАПИСЬ', 'KAYIT'),
        title: bundleName,
        sub: DK.pick('Paketi seçdiniz — menecer 15 dəqiqə ərzində sizinlə əlaqə saxlayacaq.',
          'You selected an offer — our manager will contact you within 15 minutes.',
          'Вы выбрали предложение — менеджер свяжется с вами в течение 15 минут.',
          'Teklifi seçtiniz — yönetici 15 dakika içinde sizinle iletişime geçecek.'),
        submitText: DK.pick('Sifarişi göndər', 'Send request', 'Отправить заявку', 'Talebi gönder'),
        submitIcon: '💬',
        fields: [
          { name: 'name', label: DK.t.name, placeholder: DK.t.namePh, required: true },
          { name: 'phone', label: DK.t.phone, type: 'tel', placeholder: DK.t.phonePh, required: true },
          { name: 'note', label: DK.t.note, type: 'textarea', rows: 2, placeholder: DK.t.notePh }
        ]
      }).then(function (d) {
        if (!d) return;
        DK.toast(DK.pick('Müraciətiniz qəbul edildi!', 'Request received!', 'Заявка принята!', 'Talebiniz alındı!'));
        DK.wa('Salam! Sky EDU paket müraciəti:\nPaket: ' + bundleName +
          '\nAd: ' + d.name + '\nTel: +994 ' + DK.fmtPhone(d.phone) +
          (d.note ? '\nQeyd: ' + d.note : ''));
      });
    }

    /* ===================== Sky EDU — Trial Exam + Leaderboard ===================== */
    const EDU_T = <?= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EDU_SUBJECTS = <?= json_encode($examClient, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EDU_BOARD = <?= json_encode($examBoardPublic, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EXAM_API = 'education-exam-api.php';
    const EXAM_CSRF = '<?= e(csrf_token()) ?>';

    const examState = {
      subject: 'math',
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
        runner.innerHTML = '<div style="text-align:center;padding:30px 10px;">' +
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

    document.addEventListener('DOMContentLoaded', function () {
      renderBoard(EDU_BOARD);
      setExamSubject('math', false);
    });
  </script>
</body>
</html>
