<?php
/**
 * Migration امن για سیستم سؤالات کلیدی.
 * قابل اجرای مکرر (idempotent). هیچ سوال یا تلاشی حذف نمیشود.
 * فقط key_position سوالات کلیدی تکراری را در محدوده (مرحله + پایه) بازنویسی میکند.
 */
define('ADMIN_ENTRY', true);
require_once __DIR__ . '/lib.php';
if (PHP_SAPI !== 'cli') require_admin();

$pdo = db();
$log = [];

/* 1) جدول سابقه */
$pdo->exec("CREATE TABLE IF NOT EXISTS student_key_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  student_id BIGINT UNSIGNED NOT NULL,
  stage_id INT UNSIGNED NOT NULL,
  question_id BIGINT UNSIGNED NOT NULL,
  attempt_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_skh_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  CONSTRAINT fk_skh_stage FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE,
  CONSTRAINT fk_skh_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
  UNIQUE KEY uq_skh_student_question (student_id, question_id),
  INDEX idx_skh_student_stage (student_id, stage_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$log[] = 'student_key_history ready';

/* 2) پر کردن سابقه از تلاشهای قبلی (بدون حذف یا تغییر تلاشها) */
try {
    $pdo->exec("INSERT IGNORE INTO student_key_history (student_id, stage_id, question_id, attempt_id, created_at)
                SELECT a.student_id, a.stage_id, akq.question_id, a.id, COALESCE(akq.created_at, a.started_at, NOW())
                FROM attempt_key_questions akq JOIN attempts a ON a.id = akq.attempt_id");
    $log[] = 'history backfilled';
} catch (Throwable $e) {
    $log[] = 'history backfill skipped: ' . $e->getMessage();
}

/* 3) پیدا و اصلاح key_position تکراری در محدوده (stage_id, grade) */
$pdo->beginTransaction();
try {
    $dupSql = "SELECT stage_id, grade, key_position, COUNT(*) c
               FROM questions
               WHERE is_key = 1 AND key_position IS NOT NULL
               GROUP BY stage_id, grade, key_position HAVING c > 1
               ORDER BY stage_id, grade, key_position";
    $dups = $pdo->query($dupSql)->fetchAll();
    $fixed = 0;
    $upd = $pdo->prepare('UPDATE questions SET key_position = ? WHERE id = ?');
    foreach ($dups as $d) {
        $st = $pdo->prepare('SELECT id FROM questions
                             WHERE is_key = 1 AND stage_id = ? AND grade = ? AND key_position = ?
                             ORDER BY id ASC');
        $st->execute([$d['stage_id'], $d['grade'], $d['key_position']]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        array_shift($ids); // اولی همان شماره قبلی را نگه میدارد
        $slot = (int)$d['key_position'];
        foreach ($ids as $qid) {
            do {
                $slot++;
                $chk = $pdo->prepare('SELECT 1 FROM questions WHERE is_key=1 AND stage_id=? AND grade=? AND key_position=? AND id<>?');
                $chk->execute([$d['stage_id'], $d['grade'], $slot, $qid]);
            } while ($chk->fetch());
            $upd->execute([$slot, $qid]);
            $fixed++;
        }
    }
    $pdo->commit();
    $log[] = "duplicate key_position rows fixed: $fixed";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $log[] = 'data repair failed: ' . $e->getMessage();
}

/* 4) اضافه کردن شاخص یکتایی (اگر قبلاً نباشد) */
$hasIndex = false;
foreach ($pdo->query("SHOW INDEX FROM questions WHERE Key_name = 'uq_question_key_pos'") as $r) $hasIndex = true;
if (!$hasIndex) {
    try {
        $pdo->exec('ALTER TABLE questions ADD UNIQUE KEY uq_question_key_pos (stage_id, grade, key_position)');
        $log[] = 'unique index uq_question_key_pos added';
    } catch (Throwable $e) {
        $log[] = 'index add failed: ' . $e->getMessage();
    }
} else {
    $log[] = 'unique index already exists';
}

foreach ($log as $line) echo $line . "\n";
