<?php
/**
 * حفظ الجلسات في قاعدة البيانات بدل ملفات الخادم.
 * لماذا؟ على Vercel كل طلب قد يعمل على خادم مختلف، فملف الجلسة لا يكون موجوداً في الطلب التالي.
 * عند حفظها في جدول sessions تبقى الجلسة مشتركة بين كل الخوادم.
 */
class DbSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $stmt = db()->prepare('SELECT data FROM sessions WHERE session_id = ? AND updated_at > ?');
        $stmt->execute([$id, time() - SESSION_TIMEOUT]);
        return (string) ($stmt->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        // حذف ثم إضافة داخل معاملة: يعمل بنفس الشكل في MySQL و PostgreSQL
        $pdo = db();
        $own = !$pdo->inTransaction();
        if ($own) { $pdo->beginTransaction(); }
        $pdo->prepare('DELETE FROM sessions WHERE session_id = ?')->execute([$id]);
        $pdo->prepare('INSERT INTO sessions (session_id, data, updated_at) VALUES (?, ?, ?)')->execute([$id, $data, time()]);
        return $own ? $pdo->commit() : true;
    }

    public function destroy(string $id): bool
    {
        return db()->prepare('DELETE FROM sessions WHERE session_id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = db()->prepare('DELETE FROM sessions WHERE updated_at < ?');
        $stmt->execute([time() - $max_lifetime]);
        return $stmt->rowCount();
    }
}
