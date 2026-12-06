<?php
/**
 * SkyGym — məşq proqramları və hərəkət kitabxanası.
 * Hər hərəkətin 4 dildə adı, hədəf əzələsi və qısa texnika qeydi var.
 * demo-fitness.php bu faylı oxuyub animasiyalı kartlar kimi göstərir.
 */

$ex = [
    'squat' => [
        'anim' => 'squat',
        'sets' => 4, 'reps' => 10,
        'name' => ['az' => 'Çömbəlmə (ştanga ilə)', 'en' => 'Back squat', 'ru' => 'Приседания со штангой', 'tr' => 'Bar squat'],
        'muscle' => ['az' => 'Ayaq və oturaq əzələləri', 'en' => 'Quads and glutes', 'ru' => 'Ноги и ягодицы', 'tr' => 'Bacak ve kalça'],
        'cue' => [
            'az' => 'Dizlər barmaqlar istiqamətində, kürək düz qalır.',
            'en' => 'Knees follow the toes, back stays straight.',
            'ru' => 'Колени по направлению носков, спина прямая.',
            'tr' => 'Dizler ayak parmakları yönünde, sırt düz kalır.',
        ],
    ],
    'deadlift' => [
        'anim' => 'deadlift',
        'sets' => 4, 'reps' => 8,
        'name' => ['az' => 'Ölü çəkmə', 'en' => 'Deadlift', 'ru' => 'Становая тяга', 'tr' => 'Deadlift'],
        'muscle' => ['az' => 'Bel, oturaq və arxa bud', 'en' => 'Back, glutes, hamstrings', 'ru' => 'Спина, ягодицы, бицепс бедра', 'tr' => 'Sırt, kalça, arka bacak'],
        'cue' => [
            'az' => 'Ştanganı bədənə yaxın saxla, beli bükmə.',
            'en' => 'Keep the bar close, do not round the lower back.',
            'ru' => 'Держите штангу близко, не округляйте поясницу.',
            'tr' => 'Barı vücuda yakın tut, beli bükme.',
        ],
    ],
    'lunge' => [
        'anim' => 'lunge',
        'sets' => 3, 'reps' => 12,
        'name' => ['az' => 'Addım atma (lunge)', 'en' => 'Walking lunge', 'ru' => 'Выпад', 'tr' => 'Hamle'],
        'muscle' => ['az' => 'Ayaq və balans', 'en' => 'Legs and balance', 'ru' => 'Ноги и баланс', 'tr' => 'Bacak ve denge'],
        'cue' => [
            'az' => 'Ön diz 90 dərəcə, arxa diz demək olar ki, yerə.',
            'en' => 'Front knee at 90 degrees, back knee close to the floor.',
            'ru' => 'Переднее колено 90 градусов, заднее почти у пола.',
            'tr' => 'Ön diz 90 derece, arka diz neredeyse yere.',
        ],
    ],
    'pushup' => [
        'anim' => 'pushup',
        'sets' => 3, 'reps' => 12,
        'name' => ['az' => 'Yerdən qalxma', 'en' => 'Push-up', 'ru' => 'Отжимания', 'tr' => 'Şınav'],
        'muscle' => ['az' => 'Sinə, çiyin, qol', 'en' => 'Chest, shoulders, arms', 'ru' => 'Грудь, плечи, руки', 'tr' => 'Göğüs, omuz, kol'],
        'cue' => [
            'az' => 'Bədən bir xəttdə, qarın gərgin.',
            'en' => 'Body in one line, core tight.',
            'ru' => 'Тело одной линией, пресс напряжён.',
            'tr' => 'Vücut tek hizada, karın sıkı.',
        ],
    ],
    'plank' => [
        'anim' => 'plank',
        'sets' => 3, 'reps' => 45,
        'name' => ['az' => 'Plank (45 saniyə)', 'en' => 'Plank (45 seconds)', 'ru' => 'Планка (45 секунд)', 'tr' => 'Plank (45 saniye)'],
        'muscle' => ['az' => 'Qarın və bel', 'en' => 'Core and lower back', 'ru' => 'Пресс и поясница', 'tr' => 'Karın ve bel'],
        'cue' => [
            'az' => 'Omba yuxarı qalxmasın, nəfəs sakit olsun.',
            'en' => 'Do not let the hips rise, keep breathing calmly.',
            'ru' => 'Не поднимайте таз, дышите спокойно.',
            'tr' => 'Kalça yukarı kalkmasın, sakin nefes al.',
        ],
    ],
    'pullup' => [
        'anim' => 'pullup',
        'sets' => 4, 'reps' => 6,
        'name' => ['az' => 'Turnikdə çəkilmə', 'en' => 'Pull-up', 'ru' => 'Подтягивания', 'tr' => 'Barfiks'],
        'muscle' => ['az' => 'Kürək və qol', 'en' => 'Lats and arms', 'ru' => 'Широчайшие и руки', 'tr' => 'Sırt kanadı ve kol'],
        'cue' => [
            'az' => 'Çiyinləri aşağı sal, sinəni turnikə apar.',
            'en' => 'Pull the shoulders down, chest towards the bar.',
            'ru' => 'Опустите плечи, тяните грудь к перекладине.',
            'tr' => 'Omuzları aşağı çek, göğsü bara götür.',
        ],
    ],
    'press' => [
        'anim' => 'press',
        'sets' => 4, 'reps' => 10,
        'name' => ['az' => 'Çiyinə qaldırma', 'en' => 'Shoulder press', 'ru' => 'Жим над головой', 'tr' => 'Omuz press'],
        'muscle' => ['az' => 'Çiyin və triceps', 'en' => 'Shoulders and triceps', 'ru' => 'Плечи и трицепс', 'tr' => 'Omuz ve triceps'],
        'cue' => [
            'az' => 'Qarnı gərgin saxla, qolları tam aç.',
            'en' => 'Keep the core tight, lock the arms at the top.',
            'ru' => 'Держите пресс в напряжении, выпрямляйте руки.',
            'tr' => 'Karın sıkı, kolları tam aç.',
        ],
    ],
    'row' => [
        'anim' => 'row',
        'sets' => 4, 'reps' => 12,
        'name' => ['az' => 'Bədən əyik çəkmə', 'en' => 'Bent-over row', 'ru' => 'Тяга в наклоне', 'tr' => 'Eğilerek çekiş'],
        'muscle' => ['az' => 'Üst kürək və biceps', 'en' => 'Upper back and biceps', 'ru' => 'Верх спины и бицепс', 'tr' => 'Üst sırt ve biceps'],
        'cue' => [
            'az' => 'Dirsəkləri bədənə yaxın çək, kürəyi sıx.',
            'en' => 'Pull the elbows close to the body, squeeze the back.',
            'ru' => 'Тяните локти к корпусу, сводите лопатки.',
            'tr' => 'Dirsekleri vücuda yakın çek, sırtı sık.',
        ],
    ],
    'curl' => [
        'anim' => 'curl',
        'sets' => 3, 'reps' => 12,
        'name' => ['az' => 'Qol bükülməsi', 'en' => 'Biceps curl', 'ru' => 'Подъём на бицепс', 'tr' => 'Biceps curl'],
        'muscle' => ['az' => 'Biceps', 'en' => 'Biceps', 'ru' => 'Бицепс', 'tr' => 'Biceps'],
        'cue' => [
            'az' => 'Dirsək hərəkətsiz, yalnız qol işləyir.',
            'en' => 'Elbow stays still, only the forearm moves.',
            'ru' => 'Локоть неподвижен, работает только предплечье.',
            'tr' => 'Dirsek sabit, sadece ön kol çalışır.',
        ],
    ],
    'crunch' => [
        'anim' => 'crunch',
        'sets' => 3, 'reps' => 20,
        'name' => ['az' => 'Qarın qaldırma', 'en' => 'Crunch', 'ru' => 'Скручивания', 'tr' => 'Mekik'],
        'muscle' => ['az' => 'Qarın əzələləri', 'en' => 'Abs', 'ru' => 'Пресс', 'tr' => 'Karın'],
        'cue' => [
            'az' => 'Boyunu çəkmə, qarnı sıxaraq qalx.',
            'en' => 'Do not pull the neck, lift by squeezing the abs.',
            'ru' => 'Не тяните шею, поднимайтесь за счёт пресса.',
            'tr' => 'Boyunu çekme, karın sıkarak kalk.',
        ],
    ],
];

return [
    'exercises' => $ex,
    'programs' => [
        '1' => [
            'title' => ['az' => '1 günlük — bütün bədən', 'en' => '1 day — full body', 'ru' => '1 день — всё тело', 'tr' => '1 gün — tüm vücut'],
            'note' => [
                'az' => 'Həftədə 2–3 dəfə. Yeni başlayanlar üçün ən uyğun variant.',
                'en' => '2–3 times a week. The best option for beginners.',
                'ru' => '2–3 раза в неделю. Лучший вариант для начинающих.',
                'tr' => 'Haftada 2–3 kez. Yeni başlayanlar için en uygun seçenek.',
            ],
            'days' => [
                ['name' => ['az' => 'Bütün bədən', 'en' => 'Full body', 'ru' => 'Всё тело', 'tr' => 'Tüm vücut'],
                 'ex' => ['squat', 'pushup', 'row', 'plank', 'curl']],
            ],
        ],
        '2' => [
            'title' => ['az' => '2 günlük — yuxarı / aşağı', 'en' => '2 days — upper / lower', 'ru' => '2 дня — верх / низ', 'tr' => '2 gün — üst / alt'],
            'note' => [
                'az' => 'Bir gün yuxarı bədən, bir gün ayaq. Aralarda istirahət.',
                'en' => 'One day upper body, one day legs. Rest in between.',
                'ru' => 'Один день верх тела, один день ноги. Между ними отдых.',
                'tr' => 'Bir gün üst vücut, bir gün bacak. Arada dinlenme.',
            ],
            'days' => [
                ['name' => ['az' => 'Yuxarı bədən', 'en' => 'Upper body', 'ru' => 'Верх тела', 'tr' => 'Üst vücut'],
                 'ex' => ['pushup', 'row', 'press', 'curl', 'plank']],
                ['name' => ['az' => 'Aşağı bədən', 'en' => 'Lower body', 'ru' => 'Низ тела', 'tr' => 'Alt vücut'],
                 'ex' => ['squat', 'deadlift', 'lunge', 'crunch']],
            ],
        ],
        '3' => [
            'title' => ['az' => '3 günlük — itmə / çəkmə / ayaq', 'en' => '3 days — push / pull / legs', 'ru' => '3 дня — жим / тяга / ноги', 'tr' => '3 gün — itiş / çekiş / bacak'],
            'note' => [
                'az' => 'Böyümək istəyənlər üçün klassik bölgü. Hər əzələ həftədə bir dəfə yüklənir.',
                'en' => 'The classic split for building muscle. Each group is trained once a week.',
                'ru' => 'Классическое разделение для роста мышц. Каждая группа — раз в неделю.',
                'tr' => 'Kas gelişimi için klasik bölünme. Her bölge haftada bir kez.',
            ],
            'days' => [
                ['name' => ['az' => 'İtmə', 'en' => 'Push', 'ru' => 'Жим', 'tr' => 'İtiş'],
                 'ex' => ['pushup', 'press', 'plank']],
                ['name' => ['az' => 'Çəkmə', 'en' => 'Pull', 'ru' => 'Тяга', 'tr' => 'Çekiş'],
                 'ex' => ['pullup', 'row', 'curl']],
                ['name' => ['az' => 'Ayaq', 'en' => 'Legs', 'ru' => 'Ноги', 'tr' => 'Bacak'],
                 'ex' => ['squat', 'deadlift', 'lunge']],
            ],
        ],
        '5' => [
            'title' => ['az' => '5 günlük — hədəfli bölgü', 'en' => '5 days — targeted split', 'ru' => '5 дней — прицельное разделение', 'tr' => '5 gün — hedefli bölünme'],
            'note' => [
                'az' => 'Hər gün bir bölgə. Təcrübəli idmançılar üçün.',
                'en' => 'One area per day. For experienced athletes.',
                'ru' => 'Одна зона в день. Для опытных спортсменов.',
                'tr' => 'Her gün bir bölge. Deneyimli sporcular için.',
            ],
            'days' => [
                ['name' => ['az' => 'Sinə və qol', 'en' => 'Chest and arms', 'ru' => 'Грудь и руки', 'tr' => 'Göğüs ve kol'],
                 'ex' => ['pushup', 'press', 'curl']],
                ['name' => ['az' => 'Ayaq', 'en' => 'Legs', 'ru' => 'Ноги', 'tr' => 'Bacak'],
                 'ex' => ['squat', 'lunge', 'deadlift']],
                ['name' => ['az' => 'Sırt', 'en' => 'Back', 'ru' => 'Спина', 'tr' => 'Sırt'],
                 'ex' => ['pullup', 'row']],
                ['name' => ['az' => 'Çiyin və qarın', 'en' => 'Shoulders and core', 'ru' => 'Плечи и пресс', 'tr' => 'Omuz ve karın'],
                 'ex' => ['press', 'plank', 'crunch']],
                ['name' => ['az' => 'Bütün bədən', 'en' => 'Full body', 'ru' => 'Всё тело', 'tr' => 'Tüm vücut'],
                 'ex' => ['squat', 'pushup', 'row', 'crunch']],
            ],
        ],
    ],
];
