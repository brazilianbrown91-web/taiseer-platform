-- =====================================================================
-- منصة تيسير - قاعدة البيانات
-- الاستيراد: phpMyAdmin → Import → اختر هذا الملف → Go
-- ينشئ قاعدة البيانات taiseer و 5 جداول وبيانات تجريبية للعرض
-- =====================================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS taiseer;
CREATE DATABASE taiseer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE taiseer;

-- ---------------------------------------------------------------------
-- 1) المستخدمون: جدول واحد لكل الأنواع (حاج / جهة / مسؤول)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(150) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    phone          VARCHAR(20)  NULL,
    nationality    VARCHAR(80)  NULL,
    password_hash  VARCHAR(255) NOT NULL,             -- bcrypt، لا نخزن كلمة المرور نفسها أبداً
    user_type      ENUM('hajj','org','admin') NOT NULL DEFAULT 'hajj',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,   -- 0 = حساب موقوف
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) الجهات: كل جهة مرتبطة بحساب مستخدم واحد (علاقة 1 إلى 1)
-- ---------------------------------------------------------------------
CREATE TABLE organizations (
    org_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL UNIQUE,
    org_name        VARCHAR(200) NOT NULL,
    org_type        ENUM('charity','government','health','other') NOT NULL DEFAULT 'charity',
    license_number  VARCHAR(100) NOT NULL,
    description     TEXT         NULL,
    address         VARCHAR(300) NULL,
    contact_phone   VARCHAR(20)  NULL,
    status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_org_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) الخدمات: كل خدمة تتبع جهة واحدة (علاقة 1 إلى متعدد)
-- ---------------------------------------------------------------------
CREATE TABLE services (
    service_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    org_id            INT UNSIGNED NOT NULL,
    service_name      VARCHAR(200) NOT NULL,
    category          ENUM('health','transport','food','guide','other') NOT NULL,
    description       TEXT         NOT NULL,
    location          VARCHAR(300) NOT NULL,
    available_from    DATETIME     NOT NULL,
    available_to      DATETIME     NOT NULL,
    max_capacity      INT UNSIGNED NOT NULL,
    current_bookings  INT UNSIGNED NOT NULL DEFAULT 0, -- المقاعد المحجوزة (قيد المراجعة + مؤكد + مكتمل)
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_service_org FOREIGN KEY (org_id) REFERENCES organizations(org_id) ON DELETE CASCADE,
    CONSTRAINT chk_capacity CHECK (current_bookings <= max_capacity),
    CONSTRAINT chk_dates CHECK (available_to > available_from),
    INDEX idx_services_category (category),
    INDEX idx_services_active (is_active)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) الحجوزات: تربط الحاج بالخدمة (علاقة متعدد إلى متعدد عبر جدول وسيط)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    booking_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id              INT UNSIGNED NOT NULL,
    service_id           INT UNSIGNED NOT NULL,
    status               ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
    notes                VARCHAR(500) NULL,
    cancellation_reason  VARCHAR(500) NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_user    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE CASCADE,
    INDEX idx_bookings_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5) الإشعارات: رسائل داخل المنصة عند تغير حالة الحجز أو اعتماد الجهة
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    notification_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    message          VARCHAR(300) NOT NULL,
    link             VARCHAR(200) NULL,
    is_read          TINYINT(1)   NOT NULL DEFAULT 0,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_notifications_unread (user_id, is_read)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6) الجلسات: تُستخدم فقط عند تفعيل حفظ الجلسات في القاعدة (TAISEER_SESSION_DRIVER=db)
-- ---------------------------------------------------------------------
CREATE TABLE sessions (
    session_id  VARCHAR(128) PRIMARY KEY,
    data        TEXT         NOT NULL,
    updated_at  INT UNSIGNED NOT NULL,
    INDEX idx_sessions_updated (updated_at)
) ENGINE=InnoDB;

-- =====================================================================
-- بيانات تجريبية (أسماء الجهات والأشخاص هنا وهمية للعرض فقط)
-- كلمات المرور: admin123 / org12345 / hajj12345
-- =====================================================================
INSERT INTO users (user_id, full_name, email, phone, nationality, password_hash, user_type) VALUES
(1, 'مسؤول المنصة',          'admin@taiseer.test',  '0500000001', 'سعودي',  '$2y$10$8oHZuxwUUtLu4qrGIIs/uee561oCrHpWstYAWtbI6W/.s00eYIvzW', 'admin'),
(2, 'جمعية ضيافة الخيرية',    'diyafa@taiseer.test', '0500000002', NULL,     '$2y$10$/QbygbyfzNHq8oq0cyJOEOrC/fhHkSGkmcMbmYqGveBAAbW3K.rbS',   'org'),
(3, 'مركز الدليل التطوعي',    'daleel@taiseer.test', '0500000003', NULL,     '$2y$10$/QbygbyfzNHq8oq0cyJOEOrC/fhHkSGkmcMbmYqGveBAAbW3K.rbS',   'org'),
(4, 'مبادرة سقيا الطريق',     'suqya@taiseer.test',  '0500000004', NULL,     '$2y$10$/QbygbyfzNHq8oq0cyJOEOrC/fhHkSGkmcMbmYqGveBAAbW3K.rbS',   'org'),
(5, 'أحمد عبدالله',           'hajj@taiseer.test',   '0500000005', 'مصري',   '$2y$10$2UN2b2Eb.rq8NQ8zjpCneO021r9A0hMO5stgwvtQTVYZg5xxDW9Lm',  'hajj'),
(6, 'Yusuf Rahman',           'yusuf@taiseer.test',  '0500000006', 'إندونيسي', '$2y$10$2UN2b2Eb.rq8NQ8zjpCneO021r9A0hMO5stgwvtQTVYZg5xxDW9Lm', 'hajj');

INSERT INTO organizations (org_id, user_id, org_name, org_type, license_number, description, address, contact_phone, status) VALUES
(1, 2, 'جمعية ضيافة الخيرية', 'charity', 'LIC-1001', 'جمعية تقدم وجبات وخدمات نقل مجانية لضيوف الرحمن خلال موسم الحج.', 'مكة المكرمة - العزيزية', '0125550001', 'approved'),
(2, 3, 'مركز الدليل التطوعي', 'other',   'LIC-1002', 'متطوعون يقدمون الإرشاد والترجمة بأكثر من 8 لغات في المشاعر المقدسة.', 'مكة المكرمة - الششة',    '0125550002', 'approved'),
(3, 4, 'مبادرة سقيا الطريق',  'charity', 'LIC-1003', 'مبادرة لتوزيع المياه والمظلات على طرق المشاة.',                     'مكة المكرمة - منى',      '0125550003', 'pending');

INSERT INTO services (service_id, org_id, service_name, category, description, location, available_from, available_to, max_capacity, current_bookings) VALUES
(1, 1, 'وجبة إفطار يومية',            'food',      'وجبة إفطار متكاملة تقدم يومياً بعد صلاة الفجر لضيوف الرحمن.',              'مخيم الجمعية - منى، شارع 15',   DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 5 HOUR,  DATE_ADD(CURDATE(), INTERVAL 20 DAY) + INTERVAL 8 HOUR,  150, 2),
(2, 1, 'نقل كبار السن إلى الحرم',     'transport', 'حافلات مكيفة لنقل كبار السن وذوي الإعاقة من السكن إلى الحرم والعودة.',    'نقطة التجمع - العزيزية',        DATE_ADD(CURDATE(), INTERVAL 7 DAY)  + INTERVAL 14 HOUR, DATE_ADD(CURDATE(), INTERVAL 25 DAY) + INTERVAL 22 HOUR, 40,  1),
(3, 1, 'فحص ضغط وسكر مجاني',          'health',    'عيادة متنقلة لقياس الضغط والسكر وتقديم الإرشادات الصحية الأولية.',        'العيادة المتنقلة - مزدلفة',     DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 9 HOUR,  DATE_ADD(CURDATE(), INTERVAL 18 DAY) + INTERVAL 17 HOUR, 60,  0),
(4, 2, 'مرشد مناسك بلغتك',            'guide',     'مرشد يرافق مجموعتك في المشاعر ويشرح المناسك بالعربية أو الإنجليزية أو الأردية أو الإندونيسية.', 'مكتب المركز - الششة', DATE_ADD(CURDATE(), INTERVAL 8 DAY)  + INTERVAL 8 HOUR,  DATE_ADD(CURDATE(), INTERVAL 22 DAY) + INTERVAL 20 HOUR, 25,  1),
(5, 2, 'ترجمة فورية في المستشفيات',   'guide',     'مترجم متطوع يرافق الحاج في المراجعات الطبية لتسهيل التواصل مع الطاقم الطبي.', 'مستشفيات مكة المكرمة',         DATE_ADD(CURDATE(), INTERVAL 5 DAY)  + INTERVAL 8 HOUR,  DATE_ADD(CURDATE(), INTERVAL 30 DAY) + INTERVAL 23 HOUR, 30,  0),
(6, 2, 'جولة تعريفية بمكة المكرمة',   'other',     'جولة إرشادية للمعالم الإسلامية في مكة المكرمة مع شرح تاريخي مبسط.',        'بوابة المركز - الششة',          DATE_ADD(CURDATE(), INTERVAL 3 DAY)  + INTERVAL 16 HOUR, DATE_ADD(CURDATE(), INTERVAL 4 DAY)  + INTERVAL 19 HOUR, 20,  0);

INSERT INTO bookings (user_id, service_id, status, notes) VALUES
(5, 1, 'confirmed', 'شخصان'),
(5, 4, 'pending',   'أفضل مرشد يتكلم العربية'),
(6, 1, 'pending',   NULL),
(6, 2, 'confirmed', 'كرسي متحرك');

INSERT INTO notifications (user_id, message, link) VALUES
(5, 'تم تأكيد حجزك في خدمة: وجبة إفطار يومية', 'hajj/bookings.php'),
(2, 'طلب حجز جديد على خدمة: وجبة إفطار يومية', 'organization/bookings.php');
