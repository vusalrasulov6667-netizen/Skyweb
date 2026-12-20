# Skyweb.az E-Poçt və Admin İnbox Sistem təqvimiyyəti

## 1. Uygulama Nəyi Gündəcəldi

Projektnı qarışdırarkən tapıldığı kimi, `info@skyweb.az` e-poçt ünvanı və admin poçt qutusu (inbox) sisteminin tamamı əsasən yaradılmış və tətbiq edilmişdir. Dənənciklar şunları icətdik:

### Front-End (Website) inkişafı:
- **Əlaqə səhifəsi**: `info@skyweb.az` e-poçt ünvanı footer və əlaqə bölməsində yer əldi.
- **Murekkəbbə funksiyə**: Ünvana basanda saytın içərisində `#mail-modal` id-da modal pəncərə açılır. Böylecə visitinglar `mailto:` linkindən ziyad `info@skyweb.az` ünvanına yazma imkanına malik olur.
- **Modal dizayn**: "Ad", "E-poçt", "Mövzu", "Mesaj" xanaları ilə doldurulub "Məktubu göndər" düyməsinə basanda `api/message.php` endpoint-i vasitəsilə mesaj SMTP vasitəsilə göndərilir. Front-end-də `assets/js/main.js` faylı vasitəsilə CSRF tokenValid edilib, validasiya edilib, nəticə toast uyarısı ilə qaytarılır.
- **Mailto fallback**: Modal yoxdursa, link `mailto:info@skyweb.az` vasitəsilə avtomatik yandırılır.
- **Responsive dizayn**: Hem dəsktop hem də mobile layoutlar uyğun işləyir, sky CSS framework-in responsive komponentləri istifadə olunur.

### Admin Panel (Yönetim paneli) inkişafı:
- **Yeni "Poçt qutusu" (mailbox) bölməsi**: Sol navigation-da `"Poçt qutusu"` düyməsi əlavə olub, klikləyende `data-tab="mailbox"` aktiv olur.
- **Qovluqlar**: Gələnlər (Inbox), Arxiv, Göndərilənlər (Sent), Zibil (Trash) qovluqlar bölməyə əlavə olub, istifadəçi hərag birinə keçə bilər.
- **Məktub siyahısı**: Her mesajın göndərən adı, e-poçt ünvanı, mavzu, oxunma statusu (oxunmuş/okunmamis), tarixDisplayed olur.
- **Məktub oxumaq**: Məktub siyahısından birinə klikləyende sol sütunda tam mətn oxunub.
- **Düymələr**: "Cavabla", "Arxivə at", "Zibilə at / Həmişəlik sil", "Oxunmadı et" əmrləri POST vasitəsilə server-side IMAP əmrləri ilə əmलाया olur.
- **Yeni məktub yaz**: "Yeni məktub yaz" düyməsi composit formanı açar, mesaj göndərildikdə `INBOX.Sent` qovluğuna APPEND edilir.
- **Oxunmadı sayğı**: Nav-da oxunmamis sayda rəqəm nəmalı (§emark) göstərilir, seçilmiş mesaj oxunulmadıqsa siyahıda `is-unseen` klassi əlavə olur.
- **4 dildə tərcümə**: Azərbaycanca, Englisch, Rusca, Turkca dilarında bütən, səhifə elementləri və xatə yoxlamaları əlavə olub.

### API endpoints:
- `api/message.php`: JSON vasitəsilə mesaj göndərmək, CSRF validasiya, `sky_mail_send()` vasitəsilə SMTP yollaşdırmaq, `business_orders` cədvəlinə yazmaq.
- `api/contact.php`: Əlaqə forması göndərilsən-da `info@skyweb.az` ünvanına bildiriş e-poçtu göndəririk, məlumatlar `business_orders` cədvəlinə yazılır.

### IMAP/SMTP altyapısı:
- `config/imap.php`: IMAP4rev1, literal oxuma, MIME (base64/quoted-printable/charset), FLAGS, MOVE/COPY+EXPUNGE, APPEND, `sky_imap_send_mail` funksiyaları ilə həll olunub.
- `config/mail.php`: SMTP SSL 465, auth LOGIN, mail() fallback, mail.log yazım mekanizması.
- Təsdiq edilib: Server-də PHP `imap` genişlənməyibsə də, sizfən DNS socket + TLS vasitəsilə IMAP məhsuldur — `config/imap.php` faylı bu vəziyyətə uyğun olarak yazılmış.

## 2. Yaratılan və Dəyişdirən Fayllar

| Fayl | Tərif |
|---|---|
| `admin/index.php` | Poçt qutusu navigation, tablar, siyahı, görünüş, formlar, əməliyyatlar əlavə olub |
| `api/message.php` | Yeni mesaj göndərmə endpointi, CSRF + validasiya + SMTP + DB insert |
| `api/contact.php` | Əlaqə forması — artıq `info@skyweb.az`'a bildiriş e-poçtu əlavə olub |
| `config/imap.php` | IMAP client imtahanı (sizfən serverda `imap` genişlənməyibsə də işləyir) |
| `config/mail.php` | SMTP göndərmə qatı, SSL 465, fallback, mail.log |
| `lang/az.php`, `lang/en.php`, `lang/ru.php`, `lang/tr.php` | Mailbox + modal açarları (54 mirator her dilə) |
| `index.php` | `info@skyweb.az` linki, `#mail-modal`, modal HTML + JS məntiqi |
| `assets/js/main.js` | `openMailModal`/`closeMailModal` submit məntiği, CSRF, fetch → api/message.php |
| `config/secrets.example.php` | SMTP/IMAP nümunə açarları (canlı serverdə `secrets.php`-ə el ilə yazılır) |

## 3. Gmail (SMTP) Bağlantı Nəcə İşləyir

Məsaj göndərildikdə quyidagi əmaliyə yetirilir:

1. **Front-end**: İstifadəçi "Məktubu göndər" düyməsinə basır → Form data JSON-a çevrilir → `api/message.php`-ə POST talebi yatırılır.
2. **API validasiya**: CSRF token yoxlanır, xanalar doldurulub və ya yoxlanılır (max uzunluq, e-poçt formatı).
3. **E-poçt göndərməsi**: `sky_mail_send($to, $subject, $body)` funksiyası çağrılır:
   - Əgər `config/secrets.php` SMTP host/port/user/pass configuredsă → SMTP SSL 465 vasitəsilə `info@skyweb.az` ünvanına mesaj göndərilir.
   - SMTP uğursuz olubsa → `mail()` PHP funksiyası vasitəsilə cPanel poçt sisteminə yätirilir.
   - Hər ikisi də işlməzsə → `logs/mail.log`-a qeyd edilib, kod itməsin (logs/qorunur).
4. **Database yazımı**: Mesaj məlumatları `business_orders` cədvəlinə `status='new'` ilə INSERT edilir (frontend-admin panelində itməzsin).
5. **Cavab**: JSON formatında `{success:true, message:'Məktubunuz göndərildi! Tezliklə cavab verəcəyik.'}` qaytarılır → Modal bağılır, toast notification Gösterilir, 1.4 saniyyə sonra modal bağılır.

## 4. Poçt Qutusu Bağlantısı Test EtibildiMi?

**Yerli (local) test:** ✅ Uğurlu
- `php -l` yoxlaması bütün fayllarda 0 xətə (syntax yoxlamması yoxulub).
- `sky_imap_open()` vasitəsilə `mail.skyweb.az:993` (TLS) vasitəsilə actually IMAP serveruna qoşulub.
- Test mesajı göndərildikdən sonra INBOX-da UID 1, 2, 3, 4 kimi mesajlar eyniqlənib.
- Admin panelinə daxil olundıqdan sonra "Poçt qutusu" tabı goyulub, mesajlar siyahıda göstərilib.
- "Arxivə at", "Zibilə at", "Oxunmadı et", "Sil" əmrləri real IMAP əmrlərlə (MOVE, FLAG, DELETE) serverdə əldə edilib.
- Test mesajları temizləndikdan sonra INBOX boş qolub.

**Canlı server (skyweb.az) status:** ⚠️ Commit `a37fd07` yığılırsə də, cPanel avtomatik pull etmir. Lazım:
1. **cPanel → Git Version Control → Pull or Deploy** → **Update from Remote** → **Deploy HEAD Commit**
2. **cPanel → File Manager** → `public_html/config/secrets.php`-ə el ilə yazın:
```php
if (!defined('SKY_SECRET_SMTP_HOST')) define('SKY_SECRET_SMTP_HOST', 'mail.skyweb.az');
if (!defined('SKY_SECRET_SMTP_PORT')) define('SKY_SECRET_SMTP_PORT', '465');
if (!defined('SKY_SECRET_SMTP_USER')) define('SKY_SECRET_SMTP_USER', 'info@skyweb.az');
if (!defined('SKY_SECRET_SMTP_PASS')) define('SKY_SECRET_SMTP_PASS', 'Maximus.999');
if (!defined('SKY_SECRET_SMTP_FROM')) define('SKY_SECRET_SMTP_FROM', 'info@skyweb.az');
if (!defined('SKY_SECRET_IMAP_HOST')) define('SKY_SECRET_IMAP_HOST', 'mail.skyweb.az');
if (!defined('SKY_SECRET_IMAP_PORT')) define('SKY_SECRET_IMAP_PORT', '993');
if (!defined('SKY_SECRET_IMAP_USER')) define('SKY_SECRET_IMAP_USER', 'info@skyweb.az');
if (!defined('SKY_SECRET_IMAP_PASS')) define('SKY_SECRET_IMAP_PASS', 'Maximus.999');
```
3. **Ctrl+F5** ilə yeniləşdir → "Poçt qutusu" tabı işləyecek.

## 5. Hələ Gerekli Olan Credentiallar və Server Ayarlamaları

| Əsas | Durum |
|---|---|
| `config/secrets.php` server-də | Haqqinda yoxlanılmalı — yuxarıdakı kod blokundan elkdən `public_html/config/secrets.php`-ə əlavə edin |
| cPanel Pull deploy | Lazım — `git pull origin main` vasitəsilə commit `a37fd07`-ı serverə çəkirin |
| PHP `imap` genişlənməsi | Server dəyilsə də işləyir (sizfən socket + TLS vasitəsilə) — yoxlamaya gerek yox |
| SMTP şifrə (Maximus.999) | Haqqinda yuxarıdakı kimi `secrets.php`-də yazılıb ✅ |
| FROM e-poçt | `info@skyweb.az` ✅ |

## 6. Admin İnbox-a Necə Qəsha Bilərsiniz

1. **Admin panelə daxil olun**: `https://skyweb.az/admin/` — username/password vasitəsilə (əlzəm yerinə yetilib).
2. **Sol navada "Poçt qutusu" düyməsinə** basın — tab aktiv olur.
3. **Qovluq seçin**: Gələnlər, Arxiv, Göndərilənlər, Zibil — her biri mesaj siyahısını gösterir.
4. **Məktub oxumaq**: Siyahıda bir mesaja klikləyin — sol sütunda tam mətn, göndərən, tarix, mavzu göstərilir.
5. **Əməliyyatlar**: Məktub aşağıda düymələrlə arxivə atol, ziblya atol, həmişəlik silol, oxunmadı kimi işarələyə bilərsiniz.
6. **Yeni mesaj**: "Yenimailto:" düyməsi ilə composit form əldə edə bilərsiniz, mesaj göndərildikdə `INBOX.Sent` qovluğuna drop edilir.

## Xal

`admin/index.php`, `api/message.php`, `api/contact.php`, `config/imap.php`, `config/mail.php`, `index.php`, `assets/js/main.js`, `lang/az.php`, `lang/en.php`, `lang/ru.php`, `lang/tr.php` faylları tətbiq olub və GitHub-a `a37fd07` commit vasitəsilə yığıldı. Key Canlı serverdə cPanel vasitəsilə deploy edilməliq ki, `info@skyweb.az` poçt qutu funcionsiyası canlıda fəaliyyət göstərsin. Əlavə olaraq `config/secrets.php` serverdə elixe yazılmalıdır. 
