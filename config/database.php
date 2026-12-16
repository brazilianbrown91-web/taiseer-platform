<?php
/**
 * طبقة الاتصال بقاعدة البيانات
 * نمط Singleton: اتصال واحد فقط طوال الطلب، مهما استدعينا Database::get().
 * نستخدم PDO مع Prepared Statements للحماية من حقن SQL.
 */
require_once __DIR__ . '/config.php';

class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            // نفس الكود يعمل مع MySQL و PostgreSQL، الفرق فقط في نص الاتصال (DSN).
            // يمكن كتابة أكثر من خادم مفصولة بفاصلة: نجرّبها بالترتيب ونستخدم أول خادم يتصل.
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // أي خطأ يرمي استثناء
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // النتائج كمصفوفات بأسماء الأعمدة
                PDO::ATTR_EMULATE_PREPARES   => false,                  // استعلامات مُعدّة حقيقية
            ];
            try {
                $lastError = null;
                foreach (array_map('trim', explode(',', DB_HOST)) as $host) {
                    if (DB_DRIVER === 'pgsql') {
                        $ssl = in_array($host, ['localhost', '127.0.0.1'], true) ? '' : ';sslmode=require';
                        $dsn = 'pgsql:host=' . $host . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';connect_timeout=6' . $ssl;
                    } else {
                        $dsn = 'mysql:host=' . $host . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                    }
                    try {
                        self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                        break;
                    } catch (PDOException $e) {
                        $lastError = $e;
                    }
                }
                if (self::$pdo === null) {
                    throw $lastError;
                }
                if (DB_DRIVER === 'pgsql') {
                    // نفس توقيت مكة، والجداول داخل مخطط المنصة
                    self::$pdo->exec("SET TIME ZONE 'Asia/Riyadh'");
                    self::$pdo->exec('SET search_path TO ' . preg_replace('/[^a-z_]/', '', DB_SCHEMA));
                }
            } catch (PDOException $e) {
                // نسجل الخطأ الحقيقي في السجل ولا نعرضه للمستخدم (إخفاء التفاصيل التقنية)
                error_log('DB connection failed: ' . $e->getMessage());
                http_response_code(500);
                exit('تعذر الاتصال بقاعدة البيانات. تأكد أن خادم قاعدة البيانات يعمل وأن قاعدة البيانات taiseer مستوردة.');
            }
        }
        return self::$pdo;
    }
}
