<?php
define('ADMIN_ENTRY', true);
require_once __DIR__ . '/lib.php';
require_admin();

$errors = [];
$report = '';
$expected = [
    'id', 'stage_id', 'topic', 'category', 'grade', 'module', 'question_text',
    'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation',
    'is_key', 'is_iq', 'key_position', 'key_digit', 'sort_order', 'is_active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (empty($_FILES['csv']) || (int)$_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'فایل CSV را انتخاب کنید.';
    } else {
        $fh = fopen($_FILES['csv']['tmp_name'], 'rb');
        if (!$fh) {
            $errors[] = 'فایل قابل خواندن نیست.';
        } else {
            $head = fgetcsv($fh);
            if (!empty($head[0])) $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
            $head = array_map(function ($h) { return strtolower(trim((string)$h)); }, $head);
            if ($head !== $expected) {
                $errors[] = 'سرستونها با الگو مطابقت ندارند. ترتیب ستونها را تغییر ندهید.';
            } else {
                $ins = 0; $upd = 0; $line = 1;
                $pdo = db();
                while (($row = fgetcsv($fh)) !== false && $line <= 500) {
                    $line++;
                    if (count($row) === 1 && trim((string)$row[0]) === '') continue;
                    $r = array_pad(array_slice($row, 0, count($expected)), 0, '');
                    $v = [];
                    foreach ($expected as $i => $k) $v[$k] = trim((string)($r[$i] ?? ''));

                    $id = (int)($v['id'] ?? 0);
                    $stage = (int)($v['stage_id'] ?? 0);
                    $grade = (int)($v['grade'] ?? 0);
                    $correct = strtoupper((string)($v['correct_option'] ?? ''));
                    $rowErrors = [];
                    if (!stage_by_id($stage)) $rowErrors[] = 'مرحله نامعتبر';
                    if (!in_array($grade, [10, 11, 12], true)) $rowErrors[] = 'پایه نامعتبر';
                    if ($v['question_text'] === '') $rowErrors[] = 'متن خالی';
                    foreach (['option_a','option_b','option_c','option_d'] as $ok) {
                        if ($v[$ok] === '') $rowErrors[] = 'گزینه خالی';
                    }
                    if (!in_array($correct, ['A','B','C','D'], true)) $rowErrors[] = 'پاسخ نامعتبر';
                    if ($rowErrors) {
                        $errors[] = 'ردیف ' . $line . ': ' . implode(', ', $rowErrors);
                        continue;
                    }

                    $isKey = ((int)($v['is_key'] ?? 0) === 1) ? 1 : 0;
                    $seenKeyPos = $seenKeyPos ?? [];
                    if ($isKey) {
                        $kp = (int)($v['key_position'] ?? 0);
                        $kk = $stage . ':' . $grade . ':' . $kp;
                        if (isset($seenKeyPos[$kk])) { $errors[] = 'ردیف ' . $line . ': شماره ترتیب کلید تکراری در فایل'; continue; }
                        $chk = $pdo->prepare('SELECT id FROM questions WHERE stage_id=? AND grade=? AND is_key=1 AND key_position=? AND id<>?');
                        $chk->execute([$stage, $grade, $kp, $id]);
                        if ($chk->fetch()) { $errors[] = 'ردیف ' . $line . ': شماره ترتیب کلید قبلاً استفاده شده است'; continue; }
                        $seenKeyPos[$kk] = true;
                    }
                    $isIq = ((int)($v['is_iq'] ?? 0) === 1) ? 1 : 0;
                    $keyPos = $isKey ? max(1, min(20, (int)($v['key_position'] ?? 0))) : null;
                    $keyDigit = $isKey ? max(0, min(9, (int)($v['key_digit'] ?? -1))) : null;

                    $data = [
                        $stage, $v['topic'], $v['category'], $grade, $v['module'],
                        $v['question_text'], $v['option_a'], $v['option_b'], $v['option_c'], $v['option_d'],
                        $correct, $v['explanation'], $isKey, $isIq, $keyPos, $keyDigit,
                        max(0, min(999, (int)($v['sort_order'] ?? 0))), ((int)($v['is_active'] ?? 1) === 0 ? 0 : 1)
                    ];
                    if ($id > 0) {
                        $exists = $pdo->prepare('SELECT id FROM questions WHERE id = ?');
                        $exists->execute([$id]);
                        if (!$exists->fetch()) { $errors[] = 'ردیف ' . $line . ': شناسه سوال وجود ندارد'; continue; }
                        array_push($data, $id);
                        $pdo->prepare('UPDATE questions SET stage_id=?, topic=?, category=?, grade=?, module=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, is_key=?, is_iq=?, key_position=?, key_digit=?, sort_order=?, is_active=? WHERE id=?')->execute($data);
                        $upd++;
                    } else {
                        $pdo->prepare('INSERT INTO questions (stage_id, topic, category, grade, module, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, is_key, is_iq, key_position, key_digit, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($data);
                        $ins++;
                    }
                }
                fclose($fh);
                $report = "$ins سوال اضافه شد، $upd سوال بهروزرسانی شد.";
            }
        }
    }
}
admin_head('وارد کردن سوالات', 'questions');
?>
<div class="page-head">
  <span class="eyebrow">بانک سؤال</span>
  <h1>وارد کردن سوالات از CSV</h1>
  <p class="lead"><a href="admin_question_files.php?file=template">دانلود الگوی اکسل (CSV)</a> · <a href="admin_question_files.php?file=readme">راهنمای ستونها</a> · <a href="admin_question_files.php?file=export">خروجی تمام سوالات</a></p>
</div>
<?php if ($errors): ?>
  <div class="flash flash-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($report !== ''): ?><div class="flash flash-success"><?= e($report) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card form-card narrow">
  <?= csrf_input() ?>
  <label>فایل CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
  <button class="btn btn-primary" type="submit">وارد کردن</button>
</form>
<?php admin_foot(); ?>
