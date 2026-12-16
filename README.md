# منصة تيسير | Taiseer Platform

منصة ويب تربط الحجاج بالجهات غير الربحية في مكة المكرمة: الجهات تعرض خدماتها المجانية، والحاج يحجز ويتابع حالة طلبه، ومسؤول المنصة يعتمد الجهات ويدير الحسابات.

A web platform connecting Hajj pilgrims with non-profit service providers in Makkah. Organizations publish free services, pilgrims book and track them, and an admin approves organizations and manages accounts.

**Stack:** PHP 8 · MySQL · HTML · CSS · JavaScript · PDO

![Home](screenshots/01_home.png)

---

## التشغيل على جهازك (XAMPP)

### 1) ثبّت XAMPP
- حمّله من الموقع الرسمي: https://www.apachefriends.org
- ثبّته بالإعدادات الافتراضية (المسار على ويندوز: `C:\xampp`).

### 2) شغّل الخدمات
- افتح **XAMPP Control Panel**.
- اضغط **Start** جنب **Apache** وجنب **MySQL** (لازم يصيرون أخضر).

### 3) انسخ المشروع
- انسخ مجلد `taiseer` كامل داخل: `C:\xampp\htdocs\`
- يصير المسار: `C:\xampp\htdocs\taiseer\index.php`

### 4) أنشئ قاعدة البيانات
- افتح المتصفح على: http://localhost/phpmyadmin
- من الأعلى اختر **Import** ← **Choose File** ← اختر `taiseer/database/taiseer.sql` ← اضغط **Import** (أو Go) تحت.
- بتظهر قاعدة بيانات اسمها `taiseer` فيها 5 جداول.

### 5) افتح الموقع
http://localhost/taiseer

### حسابات تجريبية

| النوع | البريد | كلمة المرور |
| --- | --- | --- |
| حاج | hajj@taiseer.test | hajj12345 |
| جهة | diyafa@taiseer.test | org12345 |
| مسؤول | admin@taiseer.test | admin123 |

> إذا غيّرت اسم المجلد عن `taiseer`، عدّل `BASE_URL` في `config/config.php`.
> إذا عندك كلمة مرور لـ MySQL، عدّل `DB_PASS` في نفس الملف.

### مشاكل شائعة

| المشكلة | الحل |
| --- | --- |
| MySQL ما يشتغل في XAMPP | غالباً البورت 3306 مستخدم من برنامج ثاني. أغلق أي MySQL آخر أو غيّر البورت من Config. |
| "تعذر الاتصال بقاعدة البيانات" | تأكد أن MySQL أخضر وأنك استوردت `taiseer.sql`. |
| الصفحة بدون تنسيق | تأكد أن المجلد اسمه `taiseer` بالضبط، أو عدّل `BASE_URL`. |
| النص العربي يظهر رموزاً غريبة | احذف قاعدة البيانات وأعد استيراد الملف من phpMyAdmin. |

---

## المميزات

- **الحاج:** تصفح الخدمات وبحث وتصفية، تفاصيل الخدمة مع المقاعد المتبقية، حجز مع ملاحظة، حجوزاتي والإلغاء، الإشعارات.
- **الجهة:** تسجيل الجهة (تنتظر اعتماد المسؤول)، إضافة وتعديل وإيقاف الخدمات، قبول ورفض طلبات الحجز وتسجيل الإكمال، ملف الجهة، إحصائيات وإشغال كل خدمة.
- **المسؤول:** اعتماد ورفض الجهات، إيقاف وتفعيل الحسابات، إيقاف الخدمات المخالفة، لوحة إحصائيات.

## الأمان

- كلمات المرور مشفرة بـ bcrypt (`password_hash` / `password_verify`).
- كل الاستعلامات Prepared Statements عبر PDO (حماية من SQL Injection).
- كل مخرجات المستخدم تمر عبر `htmlspecialchars` (حماية من XSS).
- رمز CSRF في كل نموذج POST.
- `session_regenerate_id` بعد الدخول، وانتهاء الجلسة بعد 30 دقيقة.
- التحقق من الصلاحية في كل صفحة، وشرط الملكية في كل تعديل.
- الحجز داخل Transaction مع `SELECT ... FOR UPDATE` لمنع تجاوز عدد المقاعد.

## هيكل المشروع

```
taiseer/
├── index.php, services.php, service.php, notifications.php
├── config/         إعدادات الاتصال + فئة Database (Singleton + PDO)
├── includes/       الدوال المشتركة + رأس وتذييل الصفحات + بطاقة الخدمة
├── auth/           login, register, logout
├── hajj/           dashboard, bookings, book, cancel
├── organization/   dashboard, services, service_form, bookings, profile
├── admin/          dashboard, organizations, users, services
├── assets/         css/style.css, js/app.js
├── database/       taiseer.sql
└── screenshots/    صور الواجهات
```

## Screenshots

| | |
| --- | --- |
| ![Services](screenshots/02_services.png) | ![Service](screenshots/03_service_details.png) |
| ![Pilgrim dashboard](screenshots/05_hajj_dashboard.png) | ![My bookings](screenshots/06_hajj_bookings.png) |
| ![Organization dashboard](screenshots/08_org_dashboard.png) | ![Booking requests](screenshots/09_org_bookings.png) |
| ![Admin dashboard](screenshots/11_admin_dashboard.png) | ![Organizations](screenshots/12_admin_organizations.png) |

---

مشروع تخرج دبلوم البرمجة وعلوم الحاسب · جامعة أم القرى · 2025–2026

---

## النسخة المنشورة على الإنترنت

- **الرابط:** https://taiseer-ten.vercel.app
- **الاستضافة:** Vercel (تشغيل PHP عبر `vercel-php`، الموجّه في `api/index.php`، والإعداد في `vercel.json`)
- **قاعدة البيانات:** PostgreSQL على Supabase (الملف `database/taiseer_postgres.sql`)
- **الجلسات:** تُحفظ في جدول `sessions` لأن كل طلب على Vercel قد يعمل على خادم مختلف

نفس الكود يعمل محلياً على XAMPP مع MySQL بدون أي تعديل، والفرق كله في متغيرات البيئة:

| المتغير | المحلي (XAMPP) | المنشور (Vercel) |
|---|---|---|
| `TAISEER_DB_DRIVER` | `mysql` (افتراضي) | `pgsql` |
| `TAISEER_DB_HOST` | `localhost` | خادم Supabase Pooler |
| `TAISEER_SESSION_DRIVER` | `files` (افتراضي) | `db` |
