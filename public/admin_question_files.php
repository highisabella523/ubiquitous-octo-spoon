<?php
/* فایلهای بانک سؤال، فقط برای ادمین */
define('ADMIN_ENTRY', true);
require_once __DIR__ . '/lib.php';
require_admin();

$action = (string)get('file', 'template');
$dir = __DIR__ . '/_private/downloads/';

if ($action === 'export') {
    $headers = [
        'id', 'stage_id', 'topic', 'category', 'grade', 'module', 'question_text',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation',
        'is_key', 'is_iq', 'key_position', 'key_digit', 'sort_order', 'is_active'
    ];
    $tmp = fopen('php://temp', 'w+');
    fwrite($tmp, "\xEF\xBB\xBF");
    fputcsv($tmp, $headers);
    $st = db()->query('SELECT * FROM questions ORDER BY stage_id, grade, is_key DESC, id');
    foreach ($st->fetchAll() as $q) {
        fputcsv($tmp, [
            $q['id'], $q['stage_id'], $q['topic'], $q['category'], $q['grade'], $q['module'] ?? '',
            $q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'],
            $q['correct_option'], $q['explanation'], (int)$q['is_key'], (int)$q['is_iq'],
            $q['key_position'] ?? '', $q['key_digit'] ?? '', $q['sort_order'], (int)$q['is_active']
        ]);
    }
    rewind($tmp);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="questions_export_' . date('Ymd_His') . '.csv"');
    header('X-Content-Type-Options: nosniff');
    fpassthru($tmp);
    fclose($tmp);
    exit;
}

$map = [
    'template' => ['questions_template.csv', 'questions_template.csv', 'text/csv'],
    'readme'   => ['questions_README.txt', 'questions_README.txt', 'text/plain'],
];
if (!isset($map[$action])) { http_response_code(404); exit; }
$file = $dir . $map[$action][0];
if (!is_file($file)) { http_response_code(404); exit; }
header('Content-Type: ' . $map[$action][2] . '; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $map[$action][1] . '"');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
