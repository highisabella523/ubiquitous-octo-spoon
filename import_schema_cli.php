<?php
/* موقت: وارد کردن شمای اولیه به MySQL داخلی سرویس. فقط وقتی IMPORT_SCHEMA=1 است. */
require __DIR__ . '/public/config.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]
);

$sql = file_get_contents(__DIR__ . '/public/schema.sql');
if ($sql === false) { fwrite(STDERR, "cannot read schema.sql\n"); exit(1); }

$ok = 0;
foreach (preg_split('/;\s*\n/', $sql) as $chunk) {
    $lines = [];
    foreach (explode("\n", $chunk) as $line) {
        $t = trim($line);
        if ($t === '' || strpos($t, '--') === 0) continue;
        $lines[] = $line;
    }
    $stmt = trim(implode("\n", $lines));
    if ($stmt === '') continue;
    $pdo->exec($stmt);
    $ok++;
}
echo "SCHEMA IMPORT OK ($ok statements)\n";
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo 'tables: ' . implode(', ', $tables) . "\n";
