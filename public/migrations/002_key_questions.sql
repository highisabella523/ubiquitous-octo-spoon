-- ============================================================
-- Migration 002 — اصلاح سیستم سؤالات کلیدی
-- امن، idempotent و بدون حذف اطلاعات قبلی
-- ============================================================

-- 1) سابقه سؤالات کلیدی هر هنرجو (برای جلوگیری از تکرار تا حد امکان)
CREATE TABLE IF NOT EXISTS student_key_history (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) شاخص یکتایی شماره ترتیب کلید در محدوده (مرحله + پایه)
--    NOTE: قبل از اجرای این دستور باید data repair توسط migrate_key_questions.php انجام شود
--    تا شمارههای تکراری پاک شوند. MySQL چندین NULL را مجاز میداند، بنابراین سوالات
--    غیرکلیدی که key_position=NULL دارند مشکلی ایجاد نمیکنند.
ALTER TABLE questions ADD UNIQUE KEY uq_question_key_pos (stage_id, grade, key_position);
