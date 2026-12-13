/* موقت: اجرای ایمپورت شِما فقط وقتی IMPORT_SCHEMA=1 */
const { spawnSync } = require('child_process');
const path = require('path');
if (process.env.IMPORT_SCHEMA !== '1') process.exit(0);
const php = path.join(__dirname, 'bin', 'php');
const r = spawnSync(php, [path.join(__dirname, 'import_schema_cli.php')], { stdio: 'inherit', env: process.env });
process.exit(r.status || 0);
