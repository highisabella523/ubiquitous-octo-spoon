<?php
/* پنل مدیریت */

function admin_login_card($error = '')
{
    ?>
    <!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">
    <base href="<?= e(base_href()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود管理者 | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css?v=35"></head>
    <body class="page-auth">
    <div class="container">
      <div class="card form-card narrow admin-login">
        <span class="eyebrow">دسترسی محدود</span>
        <h1>ورود مدیر سامانه</h1>
        <p class="muted">این بخش مخصوص دبیرخانه مسابقه است.</p>
        <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(admin_url('login')) ?>">
          <?= csrf_input() ?>
          <label>نام کاربری<input type="text" name="username" required autofocus autocomplete="username"></label>
          <label>رمز عبور<input type="password" name="password" required autocomplete="current-password"></label>
          <label>کد دسترسی دومرحلهای<input type="text" name="access_code" inputmode="numeric" maxlength="12" required autocomplete="off" placeholder="کد امنیتی ادمین"></label>
          <button class="btn btn-primary btn-block" type="submit">ورود</button>
        </form>
        <p class="center small muted mt"><a href="<?= e(url('home')) ?>">بازگشت به سایت</a></p>
      </div>
    </div>
    </body></html>
    <?php
}

function page_admin_login()
{
    if (admin_user()) redirect(admin_url('dashboard'));
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $since = date('Y-m-d H:i:s', time() - 900);
        $st = db()->prepare('SELECT COUNT(*) AS c FROM events WHERE type = ? AND ip = ? AND created_at > ?');
        $st->execute(['admin_fail', client_ip(), $since]);
        $maxFail = meltdown_active() ? 3 : 10;
        if ((int)$st->fetch()['c'] >= $maxFail) {
            $error = 'تلاش‌های ناموفق زیاد است. ۱۵ دقیقه بعد دوباره تلاش کنید.';
        } else {
            $username = (string)post('username');
            $password = (string)post('password');
            $q = db()->prepare('SELECT * FROM admins WHERE username = ?');
            $q->execute([$username]);
            $admin = $q->fetch();
            $accessCode = (string)post('access_code');
            if ($admin && password_verify($password, $admin['password_hash'])
                && defined('ADMIN_2FA_HASH') && password_verify($accessCode, ADMIN_2FA_HASH)) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                guard_set_admin_cookie((int)$admin['id']);
                add_event('admin_login', null, $username);
                redirect(admin_url('dashboard'));
            }
            add_event('admin_fail', null, substr($username, 0, 40));
            $error = 'نام کاربری یا رمز عبور صحیح نیست.';
        }
    }
    admin_login_card($error);
}

function page_admin_logout()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)post('csrf'))) redirect(admin_url('dashboard'));
    session_regenerate_id(true);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    guard_clear_admin_cookie();
    redirect(admin_url('login'));
}

function page_admin_dashboard()
{
    $students = (int)db()->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $submitted = (int)db()->query("SELECT COUNT(*) FROM attempts WHERE status = 'submitted'")->fetchColumn();
    $started = (int)db()->query('SELECT COUNT(*) FROM attempts')->fetchColumn();
    $activeQ = (int)db()->query('SELECT COUNT(*) FROM questions WHERE is_active = 1')->fetchColumn();
    $reveals = (int)db()->query('SELECT COUNT(*) FROM key_reveals')->fetchColumn();
    $blocked = (int)db()->query('SELECT COUNT(*) FROM students WHERE is_blocked = 1')->fetchColumn();
    $today = date('Y-m-d');
    $st = db()->prepare('SELECT COUNT(*) AS c FROM students WHERE created_at >= ?');
    $st->execute([$today . ' 00:00:00']);
    $todayCount = (int)$st->fetch()['c'];
    guard_tables();
    try { $abuseUnread = (int)db()->query('SELECT COUNT(*) FROM abuse_events WHERE is_read = 0')->fetchColumn(); }
    catch (Throwable $e) { $abuseUnread = 0; }

    $perStage = [];
    foreach (db()->query("SELECT stage_id, COUNT(*) AS c, AVG(score) AS s FROM attempts WHERE status = 'submitted' GROUP BY stage_id") as $row) {
        $perStage[(int)$row['stage_id']] = $row;
    }
    $recent = db()->query('SELECT * FROM students ORDER BY id DESC LIMIT 8')->fetchAll();
    $events = db()->query('SELECT * FROM events ORDER BY id DESC LIMIT 12')->fetchAll();

    admin_head('داشبورد', 'dashboard');
    ?>
    <div class="dash-head">
      <div><span class="eyebrow">دبیرخانه</span><h1>داشبورد مدیریت</h1></div>
      <div class="userchip"><a class="btn btn-sm btn-ghost" href="<?= e(url('home')) ?>" target="_blank">مشاهده سایت</a></div>
    </div>

    <div class="metrics">
      <div class="metric"><span>هنرجویان ثبت‌نام‌شده</span><b><?= fa($students) ?></b><small>امروز: <?= fa($todayCount) ?></small></div>
      <div class="metric"><span>نوبت‌های تکمیل‌شده</span><b><?= fa($submitted) ?></b><small>از <?= fa($started) ?> نوبت آغازشده</small></div>
      <div class="metric"><span>سؤالات فعال</span><b><?= fa($activeQ) ?></b><small>در بانک سؤال</small></div>
      <div class="metric"><span>کلیدساز</span><b><?= fa($reveals) ?></b><small>رقم فروخته‌شده</small></div>
      <div class="metric"><span>اعلان سوءاستفاده</span><b><?= fa($abuseUnread) ?></b><small><a href="<?= e(admin_url('notifications')) ?>">خوانده‌نشده‌ها</a></small></div>
    </div>

    <div class="grid cols-2">
      <section class="card">
        <h2>وضعیت مراحل</h2>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>مرحله</th><th>وضعیت</th><th>ثبت‌شده</th><th>میانگین</th></tr></thead>
            <tbody>
            <?php foreach (stages(false) as $stage): $row = $perStage[(int)$stage['id']] ?? null; ?>
              <tr>
                <td><b><?= e($stage['title']) ?></b><small class="muted block">مرحله <?= fa($stage['stage_no']) ?> · سهم <?= num($stage['weight']) ?></small></td>
                <td><?= (int)$stage['is_published'] ? '<span class="badge badge-success">منتشرشده</span>' : '<span class="badge">پیش‌نویس</span>' ?></td>
                <td><?= $row ? fa($row['c']) : '—' ?></td>
                <td><?= $row ? num($row['s'], 2) : '—' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <a class="btn btn-sm btn-ghost mt" href="<?= e(admin_url('stages')) ?>">مدیریت مراحل</a>
      </section>

      <section class="card">
        <h2>آخرین ثبت‌نام‌ها</h2>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>نام</th><th>استان</th><th>پایه</th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $s): ?>
              <tr>
                <td><a href="<?= e(admin_url('participant', ['id' => $s['id']])) ?>"><?= e($s['full_name']) ?></a></td>
                <td><?= e($s['province']) ?></td>
                <td><?= fa($s['grade']) ?></td>
                <td class="muted"><?= jdate($s['created_at'], true) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="4" class="muted">هنوز ثبت‌نامی انجام نشده است.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="grid cols-2 mt">
      <section class="card">
        <h2>رخدادهای اخیر</h2>
        <ul class="event-list">
          <?php foreach ($events as $ev): ?>
            <li>
              <span class="badge"><?= e($ev['type']) ?></span>
              <span class="muted small"><?= jdate($ev['created_at'], true) ?></span>
              <span class="small"><?= e($ev['meta']) ?></span>
            </li>
          <?php endforeach; ?>
          <?php if (!$events): ?><li class="muted">رخدادی ثبت نشده است.</li><?php endif; ?>
        </ul>
      </section>
      <section class="card">
        <h2>وضعیت سامانه</h2>
        <dl class="kv">
          <div><dt>نسخه PHP</dt><dd dir="ltr"><?= e(PHP_VERSION) ?></dd></div>
          <div><dt>ثبت‌نام</dt><dd><?= (int)setting('registration_open', '1') ? 'باز' : 'بسته' ?></dd></div>
          <div><dt>اجرای مراحل</dt><dd><?= (int)setting('stages_open', '1') ? 'فعال' : 'متوقف' ?></dd></div>
          <div><dt>هنرجویان مسدود</dt><dd><?= fa($blocked) ?></dd></div>
          <div><dt>تاریخ امروز</dt><dd><?= jdate(now()) ?></dd></div>
        </dl>
        <a class="btn btn-sm btn-ghost mt" href="<?= e(admin_url('settings')) ?>">تنظیمات مسابقه</a>
      </section>
    </div>
    <?php
    admin_foot();
}

function page_admin_stages()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $id = int_post('id');
        $stage = stage_by_id($id);
        if (!$stage) {
            flash('مرحله یافت نشد.', 'error');
            redirect(admin_url('stages'));
        }
        $title = trim((string)post('title'));
        $subtitle = trim((string)post('subtitle'));
        $intro = (string)post('intro');
        $weight = max(0, min(100, (float)post('weight')));
        $minutes = max(1, min(240, int_post('minutes')));
        $count = max(1, min(100, int_post('question_count')));
        $keyCount = max(1, min(20, int_post('key_question_count')));
        $check = int_post('check_digit') === 1 ? 1 : 0;
        $published = int_post('is_published') === 1 ? 1 : 0;

        if ($title === '' || mb_strlen($subtitle) < 3) {
            flash('عنوان و زیرعنوان مرحله را کامل کنید.', 'error');
        } else {
            db()->prepare('UPDATE stages SET title = ?, subtitle = ?, intro = ?, weight = ?, time_limit_sec = ?, question_count = ?, key_question_count = ?, check_digit = ?, is_published = ? WHERE id = ?')
                ->execute([$title, $subtitle, $intro, $weight, $minutes * 60, $count, $keyCount, $check, $published, $id]);
            flash('تنظیمات مرحله ذخیره شد.', 'success');
            add_event('admin_stage_update', null, 'stage=' . $stage['stage_no']);
        }
        redirect(admin_url('stages'));
    }

    admin_head('مدیریت مراحل', 'stages');
    ?>
    <div class="page-head"><span class="eyebrow">ساختار مسابقه</span><h1>مراحل</h1>
      <p class="lead">این فهرست ترتیب و قواعد هر مرحله را تعیین می‌کند. تغییر وزن مرحله روی نمرات ثبت‌شده قبلی اثر ندارد.</p>
    </div>

    <?php foreach (stages(false) as $stage):
        $keys = key_questions($stage['id']);
        $qcount = (int)db()->query('SELECT COUNT(*) FROM questions WHERE stage_id = ' . (int)$stage['id'] . ' AND is_active = 1')->fetchColumn();
        ?>
      <details class="card stage-admin" <?= (int)$stage['is_published'] === 0 ? 'open' : '' ?>>
        <summary>
          <span class="stage-number"><?= fa($stage['stage_no']) ?></span>
          <span class="summary-title"><?= e($stage['title']) ?></span>
          <span class="badge <?= (int)$stage['is_published'] ? 'badge-success' : '' ?>"><?= (int)$stage['is_published'] ? 'منتشرشده' : 'پیش‌نویس' ?></span>
          <span class="muted small"><?= fa($qcount) ?> سؤال · <?= fa(count($keys)) ?> کلید</span>
        </summary>
        <form method="post" action="<?= e(admin_url('stages')) ?>" class="form-grid">
          <?= csrf_input() ?>
          <input type="hidden" name="id" value="<?= (int)$stage['id'] ?>">
          <label>عنوان<input type="text" name="title" value="<?= e($stage['title']) ?>" required></label>
          <label>زیرعنوان<input type="text" name="subtitle" value="<?= e($stage['subtitle']) ?>" required></label>
          <label class="full">معرفی مرحله (متن ساده یا HTML محدود)
            <textarea name="intro" rows="3"><?= e($stage['intro']) ?></textarea>
          </label>
          <label>سهم امتیاز<input type="number" name="weight" value="<?= e($stage['weight']) ?>" min="0" max="100" step="0.5"></label>
          <label>زمان (دقیقه)<input type="number" name="minutes" value="<?= (int)round($stage['time_limit_sec'] / 60) ?>" min="1" max="240"></label>
          <label>تعداد پرسش هر نوبت<input type="number" name="question_count" value="<?= (int)$stage['question_count'] ?>" min="1" max="100"></label>
          <label>تعداد سوال کلیدی برای هر هنرجو<input type="number" name="key_question_count" value="<?= (int)($stage['key_question_count'] ?? 2) ?>" min="1" max="20"><small class="muted block">سوال‌های کلیدی تصادفیاً برای هر هنرجو انتخاب و نمایش داده می‌شوند.</small></label>
          <label>رقم کنترل
            <select name="check_digit">
              <option value="1" <?= (int)$stage['check_digit'] === 1 ? 'selected' : '' ?>>فعال (یک رقم اضافه)</option>
              <option value="0" <?= (int)$stage['check_digit'] === 0 ? 'selected' : '' ?>>غیرفعال</option>
            </select>
          </label>
          <label>انتشار
            <select name="is_published">
              <option value="1" <?= (int)$stage['is_published'] === 1 ? 'selected' : '' ?>>منتشرشده</option>
              <option value="0" <?= (int)$stage['is_published'] === 0 ? 'selected' : '' ?>>پیش‌نویس</option>
            </select>
          </label>
          <div class="full form-actions">
            <button class="btn btn-primary" type="submit">ذخیره مرحله</button>
            <a class="btn btn-ghost" href="<?= e(admin_url('questions', ['stage' => $stage['id']])) ?>">بانک سؤال این مرحله</a>
          </div>
        </form>
        <?php if ($keys): ?>
          <p class="muted small">ارقام کلید این مرحله به ترتیب: <?php foreach ($keys as $k) echo '<b>' . fa($k['key_position']) . '</b> (رقم ' . fa($k['key_digit']) . ') '; ?></p>
        <?php else: ?>
          <p class="muted small">این مرحله پرسش کلیدی ندارد؛ مرحله بعد با کلید آن باز نمی‌شود.</p>
        <?php endif; ?>
      </details>
    <?php endforeach; ?>
    <?php
    admin_foot();
}

function page_admin_questions()
{
    $stageId = (int)get('stage', 0);
    $search = trim((string)get('q', ''));
    $where = ['1=1'];
    $args = [];
    if ($stageId > 0) {
        $where[] = 'q.stage_id = ?';
        $args[] = $stageId;
    }
    if ($search !== '') {
        $where[] = '(q.question_text LIKE ? OR q.topic LIKE ?)';
        $args[] = '%' . $search . '%';
        $args[] = '%' . $search . '%';
    }
    $sql = 'SELECT q.*, s.title AS stage_title, s.stage_no
            FROM questions q JOIN stages s ON s.id = q.stage_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY s.stage_no ASC, q.is_key DESC, q.key_position ASC, q.id DESC LIMIT 200';
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll();

    admin_head('بانک سؤال', 'questions');
    ?>
    <div class="dash-head">
      <div><span class="eyebrow">بانک سؤال</span><h1>سؤالات</h1></div>
      <a class="btn btn-ghost" href="<?= e(base_href() . 'import_questions.php') ?>">ورود گروهی CSV</a>
      <a class="btn btn-ghost" href="<?= e(base_href() . 'admin_question_files.php?file=export') ?>">خروجی تمام سوالات</a>
      <a class="btn btn-primary" href="<?= e(admin_url('question', ['stage' => $stageId])) ?>">افزودن سؤال</a>
    </div>

    <form method="get" action="<?= e(admin_url()) ?>" class="filters">
      <input type="hidden" name="page" value="questions">
      <label>مرحله
        <select name="stage">
          <option value="0">همه مراحل</option>
          <?php foreach (stages(false) as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $stageId === (int)$s['id'] ? 'selected' : '' ?>>مرحله <?= fa($s['stage_no']) ?> · <?= e($s['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>جستجو<input type="text" name="q" value="<?= e($search) ?>" placeholder="متن سؤال یا موضوع"></label>
      <button class="btn btn-primary" type="submit">فیلتر</button>
    </form>

    <div class="card table-card">
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>مرحله</th><th>موضوع</th><th>دسته‌بندی</th><th>پایه</th><th>متن</th><th>پاسخ</th><th>کلید</th><th>هوش</th><th>وضعیت</th><th>عملیات</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $q): ?>
            <tr>
              <td><?= fa($q['stage_no']) ?></td>
              <td><?= e($q['topic']) ?></td>
              <td class="muted small"><?= e($q['category'] ?? 'عمومی') ?></td>
              <td><?= in_array((int)($q['grade'] ?? 0), [10,11,12], true) ? fa($q['grade']) : '—' ?></td>
              <td class="wrap-cell"><?= e(mb_substr(strip_tags($q['question_text']), 0, 90)) ?></td>
              <td><b><?= e($q['correct_option']) ?></b></td>
              <td><?= (int)$q['is_key'] ? '<span class="badge badge-key">' . fa($q['key_position']) . ' · رقم ' . fa($q['key_digit']) . '</span>' : '—' ?></td>
              <td><?= (int)$q['is_iq'] ? '<span class="badge badge-warning">چالش هوش</span>' : '—' ?></td>
              <td><?= (int)$q['is_active'] ? '<span class="badge badge-success">فعال</span>' : '<span class="badge">غیرفعال</span>' ?></td>
              <td class="nowrap">
                <a href="<?= e(admin_url('question', ['id' => $q['id']])) ?>">ویرایش</a>
                <form method="post" action="<?= e(admin_url('question_toggle')) ?>" class="inline-form" style="display:inline">
                  <?= csrf_input() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                  <button class="link-button" type="submit"><?= (int)$q['is_active'] ? 'غیرفعال' : 'فعال' ?></button>
                </form>
                <form method="post" action="<?= e(admin_url('question_delete')) ?>" class="inline-form" style="display:inline" data-confirm="این سؤال حذف یا غیرفعال شود؟">
                  <?= csrf_input() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                  <button class="link-button danger" type="submit">حذف</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="9" class="muted">سؤالی یافت نشد.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
    admin_foot();
}

function page_admin_question()
{
    $id = (int)get('id', int_post('id', 0));
    $question = null;
    if ($id > 0) {
        $st = db()->prepare('SELECT * FROM questions WHERE id = ?');
        $st->execute([$id]);
        $question = $st->fetch();
        if (!$question) {
            flash('سؤال یافت نشد.', 'error');
            redirect(admin_url('questions'));
        }
    }

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $stageId = int_post('stage_id');
        $stage = stage_by_id($stageId);
        $data = [
            'stage_id'      => $stageId,
            'topic'         => trim((string)post('topic')),
            'category'      => trim((string)post('category')),
            'grade'         => int_post('grade', 0),
            'question_text' => trim((string)post('question_text')),
            'option_a'      => trim((string)post('option_a')),
            'option_b'      => trim((string)post('option_b')),
            'option_c'      => trim((string)post('option_c')),
            'option_d'      => trim((string)post('option_d')),
            'correct_option'=> strtoupper((string)post('correct_option')),
            'explanation'   => trim((string)post('explanation')),
            'is_key'        => int_post('is_key') === 1 ? 1 : 0,
            'is_iq'         => int_post('is_iq') === 1 ? 1 : 0,
            'key_position'  => int_post('key_position'),
            'key_digit'     => int_post('key_digit', -1),
            'sort_order'    => int_post('sort_order'),
        ];
        if (!$stage) $errors[] = 'مرحله معتبر نیست.';
        if ($data['topic'] === '') $errors[] = 'موضوع سؤال را وارد کنید.';
        if (!in_array($data['grade'], [10, 11, 12], true)) $errors[] = 'پایه تحصیلی را انتخاب کنید.';
        if ($data['question_text'] === '') $errors[] = 'متن سؤال را وارد کنید.';
        foreach (['a', 'b', 'c', 'd'] as $l) {
            if ($data['option_' . $l] === '') $errors[] = 'گزینه ' . strtoupper($l) . ' را کامل کنید.';
        }
        if (!in_array($data['correct_option'], ['A', 'B', 'C', 'D'], true)) $errors[] = 'پاسخ صحیح را انتخاب کنید.';
        if ($data['is_key'] === 1) {
            if ($data['key_position'] < 1 || $data['key_position'] > 20) $errors[] = 'شماره ترتیب کلید باید بین ۱ تا ۲۰ باشد.';
            if ($data['key_digit'] < 0 || $data['key_digit'] > 9) $errors[] = 'رقم کلید باید یک عدد بین ۰ تا ۹ باشد.';
            if (!$errors) {
                $dup = db()->prepare('SELECT id FROM questions WHERE stage_id = ? AND grade = ? AND is_key = 1 AND key_position = ? AND id <> ?');
                $dup->execute([$stageId, $data['grade'], $data['key_position'], $id]);
                $conflictIds = $dup->fetchAll(PDO::FETCH_COLUMN);
                if ($conflictIds) {
                    $unchanged = $id > 0 && $question
                        && (int)$question['stage_id'] === $stageId
                        && (int)$question['grade'] === $data['grade']
                        && (int)$question['key_position'] === $data['key_position'];
                    if ($unchanged) {
                        /* داده قدیمی تکراری: ردیفهای رقیب را به شماره آزاد بعدی منتقل کن */
                        $repair = db()->prepare('UPDATE questions SET key_position = ? WHERE id = ?');
                        foreach ($conflictIds as $cid) {
                            $free = next_free_key_position($stageId, $data['grade'], (int)$cid, $data['key_position']);
                            if ($free > 0) $repair->execute([$free, (int)$cid]);
                        }
                    } else {
                        $errors[] = 'این شماره ترتیب کلید قبلاً برای سؤال دیگری استفاده شده است.';
                    }
                }
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $sql = 'UPDATE questions SET stage_id=?, topic=?, category=?, grade=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, is_key=?, is_iq=?, key_position=?, key_digit=?, sort_order=? WHERE id=?';
                db()->prepare($sql)->execute([
                    $data['stage_id'], $data['topic'], $data['category'], $data['grade'], $data['question_text'], $data['option_a'], $data['option_b'],
                    $data['option_c'], $data['option_d'], $data['correct_option'], $data['explanation'], $data['is_key'],
                    $data['is_iq'], $data['is_key'] ? $data['key_position'] : null, $data['is_key'] ? $data['key_digit'] : null,
                    $data['sort_order'], $id,
                ]);
                flash('سؤال به‌روزرسانی شد.', 'success');
            } else {
                $sql = 'INSERT INTO questions (stage_id, topic, category, grade, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, is_key, is_iq, key_position, key_digit, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)';
                db()->prepare($sql)->execute([
                    $data['stage_id'], $data['topic'], $data['category'], $data['grade'], $data['question_text'], $data['option_a'], $data['option_b'],
                    $data['option_c'], $data['option_d'], $data['correct_option'], $data['explanation'], $data['is_key'],
                    $data['is_iq'], $data['is_key'] ? $data['key_position'] : null, $data['is_key'] ? $data['key_digit'] : null,
                    $data['sort_order'],
                ]);
                flash('سؤال جدید ثبت شد.', 'success');
            }
            redirect(admin_url('questions', ['stage' => $stageId]));
        }
    }

    $stageId = $question ? (int)$question['stage_id'] : (int)get('stage', 0);
    $v = $question ?: [
        'topic' => '', 'category' => 'عمومی', 'grade' => 0, 'question_text' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '',
        'correct_option' => 'A', 'explanation' => '', 'is_key' => 0, 'is_iq' => 0, 'key_position' => 0, 'key_digit' => 0, 'sort_order' => 0,
    ];

    admin_head($question ? 'ویرایش سؤال' : 'افزودن سؤال', 'questions');
    ?>
    <div class="page-head">
      <a class="back-link" href="<?= e(admin_url('questions')) ?>">→ بازگشت به بانک سؤال</a>
      <h1><?= $question ? 'ویرایش سؤال' : 'سؤال جدید' ?></h1>
    </div>
    <?php if ($errors): ?>
      <div class="flash flash-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(admin_url('question', $id ? ['id' => $id] : [])) ?>" class="card form-grid">
      <?= csrf_input() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <label>مرحله
        <select name="stage_id" required>
          <?php foreach (stages(false) as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $stageId === (int)$s['id'] ? 'selected' : '' ?>>مرحله <?= fa($s['stage_no']) ?> · <?= e($s['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>موضوع
        <input type="text" name="topic" value="<?= e($v['topic']) ?>" placeholder="مثلاً: ثبت سند" required>
      </label>
      <label>دسته‌بندی
        <input type="text" name="category" value="<?= e($v['category'] ?? 'عمومی') ?>" placeholder="مثلاً: Reviews, تراز, ССР" required>
      </label>
      <label>پایه تحصیلی
        <select name="grade" required>
          <option value="">انتخاب کنید</option>
          <?php foreach ([10 => 'دهم', 11 => 'یازدهم', 12 => 'دوازدهم'] as $g => $label): ?>
            <option value="<?= $g ?>" <?= (int)($v['grade'] ?? 0) === $g ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="full">متن سؤال (HTML محدود مانند جدول مجاز است)
        <textarea name="question_text" rows="5" required><?= e($v['question_text']) ?></textarea>
      </label>
      <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
        <label>گزینه <?= strtoupper($l) ?>
          <input type="text" name="option_<?= $l ?>" value="<?= e($v['option_' . $l]) ?>" required>
        </label>
      <?php endforeach; ?>
      <label>پاسخ صحیح
        <select name="correct_option">
          <?php foreach (['A', 'B', 'C', 'D'] as $l): ?>
            <option value="<?= $l ?>" <?= $v['correct_option'] === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>ترتیب نمایش<input type="number" name="sort_order" value="<?= (int)$v['sort_order'] ?>" min="0" max="999"></label>
      <label class="full">توضیح پاسخ (در کارنامه نمایش داده می‌شود)
        <textarea name="explanation" rows="3"><?= e($v['explanation']) ?></textarea>
      </label>

      <fieldset class="full fieldset">
        <legend>ویژگی‌های خاص سؤال</legend>
        <p class="muted small">می‌توانید این سوال را به عنوان «کلید» (برای ساخت کد مرحله بعد) و/یا «چالش هوش» (برای تست IQ و賞 بونس) označ کنید.</p>
        <div class="form-grid">
          <label>کلیدی است؟ (ساخت کد مرحله بعد)
            <select name="is_key">
              <option value="0" <?= (int)$v['is_key'] === 0 ? 'selected' : '' ?>>خیر</option>
              <option value="1" <?= (int)$v['is_key'] === 1 ? 'selected' : '' ?>>بله</option>
            </select>
          </label>
          <label>چالش هوش است؟ (test IQ و بونس)
            <select name="is_iq">
              <option value="0" <?= (int)$v['is_iq'] === 0 ? 'selected' : '' ?>>خیر</option>
              <option value="1" <?= (int)$v['is_iq'] === 1 ? 'selected' : '' ?>>بله</option>
            </select>
          </label>
          <label>ترتیب در کلید<input type="number" name="key_position" value="<?= (int)$v['key_position'] ?>" min="0" max="20"></label>
          <label>رقم کلید (۰ تا ۹)<input type="number" name="key_digit" value="<?= (int)$v['key_digit'] ?>" min="0" max="9"></label>
        </div>
      </fieldset>

      <div class="full form-actions">
        <button class="btn btn-primary" type="submit">ذخیره سؤال</button>
        <a class="btn btn-ghost" href="<?= e(admin_url('questions')) ?>">انصراف</a>
      </div>
    </form>
    <?php
    admin_foot();
}

function page_admin_question_toggle()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)post('csrf'))) redirect(admin_url('questions'));
    $id = int_post('id');
    $st = db()->prepare('SELECT is_active FROM questions WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if ($row) {
        db()->prepare('UPDATE questions SET is_active = ? WHERE id = ?')->execute([(int)$row['is_active'] === 1 ? 0 : 1, $id]);
        flash('وضعیت سؤال تغییر کرد.', 'success');
    }
    redirect(admin_url('questions'));
}

function page_admin_question_delete()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)post('csrf'))) redirect(admin_url('questions'));
    $id = int_post('id');
    $st = db()->prepare('SELECT COUNT(*) AS c FROM answers WHERE question_id = ?');
    $st->execute([$id]);
    if ((int)$st->fetch()['c'] > 0) {
        db()->prepare('UPDATE questions SET is_active = 0 WHERE id = ?')->execute([$id]);
        flash('این سؤال در نوبت‌های ثبت‌شده استفاده شده است؛ به‌جای حذف، غیرفعال شد.', 'warning');
    } else {
        db()->prepare('DELETE FROM questions WHERE id = ?')->execute([$id]);
        flash('سؤال حذف شد.', 'success');
    }
    redirect(admin_url('questions'));
}

function page_admin_participants()
{
    $q = trim((string)get('q', ''));
    $grade = (int)get('grade', 0);
    $province = (string)get('province', '');
    $pageNo = max(1, (int)get('p', 1));
    $per = 25;

    $where = ['1=1'];
    $args = [];
    if ($q !== '') {
        $where[] = '(s.full_name LIKE ? OR s.national_code LIKE ? OR s.mobile LIKE ? OR s.school_name LIKE ?)';
        for ($i = 0; $i < 4; $i++) $args[] = '%' . $q . '%';
    }
    if (in_array($grade, [10, 11, 12], true)) {
        $where[] = 's.grade = ?';
        $args[] = $grade;
    }
    if ($province !== '' && in_array($province, provinces(), true)) {
        $where[] = 's.province = ?';
        $args[] = $province;
    }
    $cond = implode(' AND ', $where);

    $st = db()->prepare('SELECT COUNT(*) AS c FROM students s WHERE ' . $cond);
    $st->execute($args);
    $total = (int)$st->fetch()['c'];
    $pages = max(1, (int)ceil($total / $per));
    if ($pageNo > $pages) $pageNo = $pages;
    $offset = ($pageNo - 1) * $per;

    $sql = 'SELECT s.*,
              (SELECT COALESCE(SUM(a.score),0) FROM attempts a WHERE a.student_id = s.id AND a.status = \'submitted\') AS raw,
              (SELECT COUNT(*) FROM attempts a WHERE a.student_id = s.id AND a.status = \'submitted\') AS done,
              (SELECT COALESCE(SUM(r.points),0) FROM key_reveals r WHERE r.student_id = s.id) AS pen
            FROM students s WHERE ' . $cond . '
            ORDER BY s.id DESC LIMIT ' . $per . ' OFFSET ' . $offset;
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll();

    admin_head('شرکت‌کنندگان', 'participants');
    ?>
    <div class="dash-head">
      <div><span class="eyebrow">شرکت‌کنندگان</span><h1>هنرجویان (<?= fa($total) ?>)</h1></div>
      <a class="btn btn-primary" href="<?= e(admin_url('export')) ?>">خروجی CSV</a>
    </div>

    <form method="get" action="<?= e(admin_url()) ?>" class="filters">
      <input type="hidden" name="page" value="participants">
      <label>جستجو<input type="text" name="q" value="<?= e($q) ?>" placeholder="نام، کد ملی، همراه یا هنرستان"></label>
      <label>پایه
        <select name="grade">
          <option value="0">همه</option>
          <?php foreach ([10, 11, 12] as $g): ?><option value="<?= $g ?>" <?= $grade === $g ? 'selected' : '' ?>><?= fa($g) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>استان
        <select name="province">
          <option value="">همه</option>
          <?php foreach (provinces() as $p): ?><option value="<?= e($p) ?>" <?= $province === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn-primary" type="submit">فیلتر</button>
    </form>

    <div class="card table-card">
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>نام</th><th>کد ملی</th><th>پایه</th><th>استان</th><th>هنرستان</th><th>مراحل</th><th>امتیاز</th><th>وضعیت</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><a href="<?= e(admin_url('participant', ['id' => $r['id']])) ?>"><?= e($r['full_name']) ?></a></td>
              <td dir="ltr"><?= e($r['national_code']) ?></td>
              <td><?= fa($r['grade']) ?></td>
              <td><?= e($r['province']) ?></td>
              <td class="muted"><?= e($r['school_name']) ?></td>
              <td><?= fa($r['done']) ?></td>
              <td><b><?= num(max(0, (float)$r['raw'] - (float)$r['pen']), 2) ?></b></td>
              <td><?= (int)$r['is_blocked'] ? '<span class="badge badge-danger">مسدود</span>' : '<span class="badge badge-success">فعال</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="8" class="muted">نتیجه‌ای یافت نشد.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($pages > 1): ?>
        <div class="pager">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a class="<?= $i === $pageNo ? 'is-active' : '' ?>" href="<?= e(admin_url('participants', ['q' => $q, 'grade' => $grade, 'province' => $province, 'p' => $i])) ?>"><?= fa($i) ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php
    admin_foot();
}

function page_admin_participant()
{
    $id = (int)get('id');
    $st = db()->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) {
        flash('شرکت‌کننده یافت نشد.', 'error');
        redirect(admin_url('participants'));
    }
    $attempts = attempts_of($id);
    $summary = student_summary($id);
    $rank = $summary['stages'] > 0 ? student_rank($id) : null;
    $reveals = db()->prepare('SELECT * FROM key_reveals WHERE student_id = ? ORDER BY id ASC');
    $reveals->execute([$id]);
    $revealRows = $reveals->fetchAll();
    $events = db()->prepare('SELECT * FROM events WHERE student_id = ? ORDER BY id DESC LIMIT 30');
    $events->execute([$id]);
    $eventRows = $events->fetchAll();

    admin_head('پرونده شرکت‌کننده', 'participants');
    ?>
    <div class="page-head">
      <a class="back-link" href="<?= e(admin_url('participants')) ?>">→ بازگشت به فهرست</a>
      <h1><?= e($s['full_name']) ?></h1>
      <p class="lead"><?= e($s['school_name']) ?> · پایه <?= fa($s['grade']) ?> · <?= e($s['province']) ?> · <?= e($s['district']) ?></p>
    </div>

    <div class="metrics">
      <div class="metric"><span>امتیاز کل</span><b><?= num($summary['total'], 2) ?></b><small>کسر کلیدساز: <?= num($summary['penalty'], 2) ?></small></div>
      <div class="metric"><span>رتبه کشوری</span><b><?= $rank ? fa($rank) : '—' ?></b></div>
      <div class="metric"><span>مراحل ثبت‌شده</span><b><?= fa($summary['stages']) ?></b></div>
      <div class="metric"><span>وضعیت حساب</span><b><?= (int)$s['is_blocked'] ? 'مسدود' : 'فعال' ?></b></div>
    </div>

    <div class="grid cols-2">
      <section class="card">
        <h2>اطلاعات فردی</h2>
        <dl class="kv">
          <div><dt>کد ملی</dt><dd dir="ltr"><?= e($s['national_code']) ?></dd></div>
          <div><dt>همراه</dt><dd dir="ltr"><?= e($s['mobile']) ?></dd></div>
          <div><dt>تاریخ ثبت‌نام</dt><dd><?= jdate($s['created_at'], true) ?></dd></div>
          <div><dt>آخرین ورود</dt><dd><?= $s['last_login_at'] ? jdate($s['last_login_at'], true) : '—' ?></dd></div>
        </dl>
        <div class="actions">
          <form method="post" action="<?= e(admin_url('participant_action')) ?>" data-confirm="وضعیت دسترسی این هنرجو تغییر کند؟">
            <?= csrf_input() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="block">
            <input type="hidden" name="value" value="<?= (int)$s['is_blocked'] ? 0 : 1 ?>">
            <button class="btn btn-sm <?= (int)$s['is_blocked'] ? 'btn-primary' : 'btn-ghost' ?>" type="submit"><?= (int)$s['is_blocked'] ? 'رفع مسدودی' : 'مسدود کردن' ?></button>
          </form>
          <form method="post" action="<?= e(admin_url('participant_action')) ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="suspend">
            <input type="number" name="days" value="7" min="1" max="365" style="width:70px;display:inline-block">
            <button class="btn btn-sm btn-gold" type="submit">تعلیق محدود (روز)</button>
          </form>
          <?php if (!empty($s['suspend_until'])): ?>
            <form method="post" action="<?= e(admin_url('participant_action')) ?>">
              <?= csrf_input() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="action" value="unsuspend">
              <button class="btn btn-sm btn-ghost" type="submit">رفع تعلیق</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(admin_url('participant_action')) ?>" data-confirm="این شرکتکننده و تمام دادههایش حذف شود؟ این عمل غیرقابل بازگشت است.">
            <?= csrf_input() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="delete">
            <button class="btn btn-sm btn-danger" type="submit">حذف شرکتکننده</button>
          </form>
        </div>
      </section>

      <section class="card">
        <h2>نوبت‌های مرحله</h2>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>مرحله</th><th>وضعیت</th><th>امتیاز</th><th>زمان</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach (stages(false) as $stage): $att = $attempts[(int)$stage['id']] ?? null; ?>
              <tr>
                <td><?= fa($stage['stage_no']) ?></td>
                <td><?= $att ? e($att['status']) : '—' ?></td>
                <td><?= $att ? num($att['score'], 2) : '—' ?></td>
                <td><?= $att && $att['status'] === 'submitted' ? fa(gmdate('i:s', (int)$att['duration_sec'])) : '—' ?></td>
                <td>
                  <?php if ($att): ?>
                    <form method="post" action="<?= e(admin_url('participant_action')) ?>" data-confirm="نوبت این مرحله حذف شود؟ پاسخ‌ها از بین می‌روند.">
                      <?= csrf_input() ?>
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="action" value="reset_stage">
                      <input type="hidden" name="stage_id" value="<?= (int)$stage['id'] ?>">
                      <button class="link-danger" type="submit">حذف نوبت</button>
                    </form>
                  <?php else: ?>—<?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="grid cols-2 mt">
      <section class="card">
        <h2>کلیدها</h2>
        <?php
        $any = false;
        foreach (stages(false) as $stage):
            if (!stage_has_keys($stage)) continue;
            $any = true;
            $ks = key_state($s, $stage);
            ?>
            <div class="key-admin-row">
              <b>مرحله <?= fa($stage['stage_no']) ?>:</b>
              <span class="muted">کلید: </span>
              <?php foreach ($ks['slots'] as $slot): ?>
                <span class="mini-slot <?= $slot['digit'] !== null ? '' : 'is-empty' ?>"><?= $slot['digit'] !== null ? fa($slot['digit']) : '?' ?></span>
              <?php endforeach; ?>
              <?php if ($ks['check'] !== null): ?><span class="mini-slot check"><?= fa($ks['check']) ?></span><?php endif; ?>
              <span class="muted small">کد کامل: <b dir="ltr"><?= $ks['code'] ? e($ks['code']) : '—' ?></b></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$any): ?><p class="muted">این مسابقه کلید فعالی ندارد.</p><?php endif; ?>
        <?php if ($revealRows): ?>
          <p class="muted small mt">ارقام خریداری‌شده از کلیدساز: <?= fa(count($revealRows)) ?> مورد</p>
        <?php endif; ?>
      </section>

      <section class="card">
        <h2>رخدادهای اخیر</h2>
        <ul class="event-list">
          <?php foreach ($eventRows as $ev): ?>
            <li><span class="badge"><?= e($ev['type']) ?></span><span class="muted small"><?= jdate($ev['created_at'], true) ?></span><span class="small"><?= e($ev['meta']) ?></span></li>
          <?php endforeach; ?>
          <?php if (!$eventRows): ?><li class="muted">رخدادی ثبت نشده است.</li><?php endif; ?>
        </ul>
      </section>
    </div>
    <?php
    admin_foot();
}

function page_admin_participant_action()
{
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(admin_url('participants'));
    require_csrf();
    $id = int_post('id');
    $action = (string)post('action');
    $st = db()->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) redirect(admin_url('participants'));

    if ($action === 'block') {
        $value = int_post('value') === 1 ? 1 : 0;
        db()->prepare('UPDATE students SET is_blocked = ? WHERE id = ?')->execute([$value, $id]);
        add_event('admin_block', $id, 'value=' . $value);
        flash($value ? 'دسترسی هنرجو مسدود شد.' : 'مسدودی هنرجو برداشته شد.', 'success');
    } elseif ($action === 'reset_stage') {
        $stage = stage_by_id(int_post('stage_id'));
        if ($stage) {
            $att = attempt_of($id, $stage['id']);
            if ($att) db()->prepare('DELETE FROM attempts WHERE id = ?')->execute([(int)$att['id']]);
            /* ابطال گواهی پس از تغییر نتایج */
            db()->prepare('UPDATE issued_certificates SET revoked_at = ? WHERE student_id = ? AND revoked_at IS NULL')->execute([now(), $id]);
            db()->prepare('DELETE FROM key_reveals WHERE student_id = ? AND source_stage_id = ?')->execute([$id, (int)$stage['id']]);
            $next = next_stage($stage);
            if ($next) db()->prepare('DELETE FROM unlocks WHERE student_id = ? AND stage_id = ?')->execute([$id, (int)$next['id']]);
            add_event('admin_reset_stage', $id, 'stage=' . $stage['stage_no']);
            flash('نوبت مرحله حذف شد. هنرجو می‌تواند دوباره شرکت کند.', 'success');
        }
    } elseif ($action === 'reset_unlock') {
        $stage = stage_by_id(int_post('stage_id'));
        if ($stage) {
            db()->prepare('DELETE FROM unlocks WHERE student_id = ? AND stage_id = ?')->execute([$id, (int)$stage['id']]);
            flash('قفل مرحله بازنشانی شد.', 'success');
        }
    } elseif ($action === 'suspend') {
        $days = max(1, min(365, int_post('days')));
        $until = date('Y-m-d H:i:s', time() + $days * 86400);
        db()->prepare('UPDATE students SET suspend_until = ? WHERE id = ?')->execute([$until, $id]);
        add_event('admin_suspend', $id, 'days=' . $days);
        flash('شرکتکننده به مدت ' . fa($days) . ' روز تعلیق شد.', 'success');
    } elseif ($action === 'unsuspend') {
        db()->prepare('UPDATE students SET suspend_until = NULL WHERE id = ?')->execute([$id]);
        flash('تعلیق شرکتکننده برداشته شد.', 'success');
    } elseif ($action === 'delete') {
        $pdo = db();
        foreach (['answers' => 'attempt_id', 'attempt_key_questions' => 'attempt_id'] as $tbl => $col) {
            $pdo->prepare("DELETE FROM $tbl WHERE $col IN (SELECT id FROM attempts WHERE student_id = ?)")->execute([$id]);
        }
        foreach (['attempts', 'unlocks', 'key_reveals', 'otp_codes', 'device_fingerprints'] as $tbl) {
            $pdo->prepare("DELETE FROM $tbl WHERE student_id = ?")->execute([$id]);
        }
        $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
        add_event('admin_delete_student', $id, '');
        flash('شرکتکننده حذف شد.', 'success');
        redirect(admin_url('participants'));
    }
    redirect(admin_url('participant', ['id' => $id]));
}

function page_admin_export()
{
    require_admin();
    $rows = standings([], 0);
    $stages = stages(true);
    $students = [];
    foreach (db()->query('SELECT * FROM students ORDER BY id ASC') as $s) $students[(int)$s['id']] = $s;

    $attemptMap = [];
    foreach (db()->query("SELECT * FROM attempts WHERE status = 'submitted'") as $a) {
        $attemptMap[(int)$a['student_id']][(int)$a['stage_id']] = $a;
    }

    if (defined('TEST_MODE')) return $rows;

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="majz-results-' . date('Ymd-Hi') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    $head = ['ردیف', 'رتبه', 'نام', 'کد ملی', 'پایه', 'استان', 'ناحیه', 'هنرستان', 'همراه', 'مراحل ثبت‌شده', 'کسر کلیدساز', 'امتیاز کل'];
    foreach ($stages as $stage) $head[] = $stage['title'] . ' (امتیاز)';
    fputcsv($out, array_map('csv_cell', $head));

    $rankMap = [];
    foreach ($rows as $r) $rankMap[(int)$r['id']] = $r['rank'];
    $i = 0;
    foreach ($students as $id => $s) {
        $i++;
        $line = [
            $i,
            $rankMap[$id] ?? '',
            $s['full_name'],
            $s['national_code'],
            $s['grade'],
            $s['province'],
            $s['district'],
            $s['school_name'],
            $s['mobile'],
            isset($attemptMap[$id]) ? count($attemptMap[$id]) : 0,
            penalty_of($id),
            isset($rankMap[$id]) ? student_summary($id)['total'] : 0,
        ];
        foreach ($stages as $stage) {
            $line[] = isset($attemptMap[$id][(int)$stage['id']]) ? $attemptMap[$id][(int)$stage['id']]['score'] : '';
        }
        fputcsv($out, array_map('csv_cell', $line));
    }
    fclose($out);
    exit;
}

function page_admin_settings()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $keys = ['registration_open', 'stages_open', 'leaderboard_mode', 'leaderboard_names', 'notice', 'show_correct_answers', 'admin_test_mode', 'cert_min_percent', 'meltdown_mode', 'stage_time_1', 'stage_time_2', 'stage_time_3'];
        foreach ($keys as $k) {
            if ($k === 'show_correct_answers' || $k === 'admin_test_mode' || $k === 'meltdown_mode') {
                setting_set($k, post($k, '0') === '1' ? '1' : '0');
            } elseif ($k === 'cert_min_percent') {
                $v = max(0, min(100, (int)post($k, 70)));
                setting_set($k, (string)$v);
            } elseif (strpos($k, 'stage_time_') === 0 && isset($_POST[$k])) {
                $minutes = max(1, min(240, (int)$_POST[$k]));
                setting_set($k, (string)$minutes);
                $stageNo = (int)substr($k, strlen('stage_time_'));
                $pdo = db();
                $stg = $pdo->prepare('SELECT id FROM stages WHERE stage_no = ?');
                $stg->execute([$stageNo]);
                if ($row = $stg->fetch()) {
                    $pdo->prepare('UPDATE stages SET time_limit_sec = ? WHERE id = ?')->execute([$minutes * 60, (int)$row['id']]);
                }
            } elseif (isset($_POST[$k])) {
                setting_set($k, (string)$_POST[$k]);
            }
        }
        flash('تنظیمات ذخیره شد.', 'success');
        add_event('admin_settings', null, '');
        redirect(admin_url('settings'));
    }

    admin_head('تنظیمات', 'settings');
    ?>
    <div class="page-head"><span class="eyebrow">کنترل مسابقه</span><h1>تنظیمات</h1></div>
    <form method="post" action="<?= e(admin_url('settings')) ?>" class="card form-grid">
      <?= csrf_input() ?>
      <label>زمان مرحله اول (دقیقه)
        <input type="number" name="stage_time_1" min="1" max="240" value="<?= (int)setting('stage_time_1', 12) ?>">
      </label>
      <label>زمان مرحله دوم (دقیقه)
        <input type="number" name="stage_time_2" min="1" max="240" value="<?= (int)setting('stage_time_2', 15) ?>">
      </label>
      <label>زمان مرحله سوم (دقیقه)
        <input type="number" name="stage_time_3" min="1" max="240" value="<?= (int)setting('stage_time_3', 15) ?>">
      </label>
      <label>ثبت‌نام
        <select name="registration_open">
          <option value="1" <?= (int)setting('registration_open', '1') === 1 ? 'selected' : '' ?>>باز</option>
          <option value="0" <?= (int)setting('registration_open', '1') === 0 ? 'selected' : '' ?>>بسته</option>
        </select>
      </label>
      <label>اجرای مراحل
        <select name="stages_open">
          <option value="1" <?= (int)setting('stages_open', '1') === 1 ? 'selected' : '' ?>>فعال</option>
          <option value="0" <?= (int)setting('stages_open', '1') === 0 ? 'selected' : '' ?>>متوقف</option>
        </select>
      </label>
      <label>نمایش پاسخ‌های صحیح در مرور مرحله
        <select name="show_correct_answers">
          <option value="1" <?= (string)setting('show_correct_answers', '1') === '1' ? 'selected' : '' ?>>فعال</option>
          <option value="0" <?= (string)setting('show_correct_answers', '1') === '0' ? 'selected' : '' ?>>غیرفعال</option>
        </select>
      </label>
      <label>حالت آزمون مدیر (تست مود)
        <select name="admin_test_mode">
          <option value="0" <?= (string)setting('admin_test_mode', '0') === '0' ? 'selected' : '' ?>>خاموش</option>
          <option value="1" <?= (string)setting('admin_test_mode', '0') === '1' ? 'selected' : '' ?>>روشن (برای تست مدیر)</option>
        </select>
      </label>
      <label>حالت Meltdown (Scram)
        <select name="meltdown_mode">
          <option value="0" <?= (string)setting('meltdown_mode', '0') === '0' ? 'selected' : '' ?>>خاموش</option>
          <option value="1" <?= (string)setting('meltdown_mode', '0') === '1' ? 'selected' : '' ?>>روشن — فقط سایت هنرجویان از کار میافتد</option>
        </select>
      </label>
      <label>حداقل درصد برای دریافت گواهی
        <input type="number" name="cert_min_percent" min="0" max="100" value="<?= e((int)setting('cert_min_percent', '70')) ?>">
      </label>
      <label>نمایش رتبه‌بندی
        <select name="leaderboard_mode">
          <option value="live" <?= setting('leaderboard_mode', 'live') === 'live' ? 'selected' : '' ?>>همیشه نمایش داده شود</option>
          <option value="hidden" <?= setting('leaderboard_mode', 'live') === 'hidden' ? 'selected' : '' ?>>فقط برای هنرجویان واردشده</option>
        </select>
      </label>
      <label>نمایش نام‌ها
        <select name="leaderboard_names">
          <option value="masked" <?= setting('leaderboard_names', 'masked') === 'masked' ? 'selected' : '' ?>>نیمه‌مخفی (مثلاً علی ر.)</option>
          <option value="full" <?= setting('leaderboard_names', 'masked') === 'full' ? 'selected' : '' ?>>نام کامل</option>
        </select>
      </label>
      <label class="full">اطلاعیه صفحه اصلی
        <textarea name="notice" rows="3" placeholder="مثلاً: مرحله اول از ۱ آذر آغاز می‌شود."><?= e(setting('notice', '')) ?></textarea>
      </label>
      <div class="full notice">نکته: در حالت آزمون مدیر، نمایش پاسخ‌های صحیح برای مدیر همیشه فعال است و بازدید برای بررسی/تست انجام می‌شود. برای مسابقه واقعی حالت آزمون را خاموش کنید.</div>
      <div class="full form-actions"><button class="btn btn-primary" type="submit">ذخیره تنظیمات</button></div>
    </form>
    <?php
    admin_foot();
}

function page_admin_certificate()
{
    $defaults = cert_defaults();

    $saveUpload = function ($field, $prefix) {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || (int)$_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
        $f = $_FILES[$field];
        if ((int)$f['error'] !== UPLOAD_ERR_OK) return null;
        if ((int)$f['size'] > 2 * 1024 * 1024) return null;
        $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        // SVG حذف شد: می‌تواند حاوی اسکریپت/XSS باشد. فقط تصاویر شطرنجی مجازاند.
        $allowed = ['png','jpg','jpeg','webp'];
        if (!in_array($ext, $allowed, true)) return null;
        $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) : '';
        $mimeOk = ['image/png','image/jpeg','image/webp'];
        if ($mime && !in_array($mime, $mimeOk, true)) return null;
        if (@getimagesize($f['tmp_name']) === false) return null; /* جلوگیری از فایل several_polyglot */
        $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dir = PRIVATE_DIR . '/uploads'; /* خارج از ریشه وب */
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $dest = $dir . '/' . $name;
        if (@move_uploaded_file($f['tmp_name'], $dest)) {
            return '_asset/' . $name; /* از طریق اسکریپت سرو میشود */
        }
        return null;
    };

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        foreach ($defaults as $key => $default) {
            if (!isset($_POST['cert_' . $key])) continue;
            $val = trim((string)$_POST['cert_' . $key]);
            setting_set('cert_' . $key, $val === '' ? $default : $val);
        }
        // uploads: logo, stamp, signature
        $logo = $saveUpload('cert_logo_file', 'logo');
        $stamp = $saveUpload('cert_stamp_file', 'stamp');
        $sign = $saveUpload('cert_signature_file', 'sign');
        if ($logo) setting_set('cert_logo_path', $logo);
        if ($stamp) setting_set('cert_stamp_path', $stamp);
        if ($sign) setting_set('cert_signature_path', $sign);
        if (post('clear_logo', '') === '1') setting_set('cert_logo_path', '');
        if (post('clear_stamp', '') === '1') setting_set('cert_stamp_path', '');
        if (post('clear_signature', '') === '1') setting_set('cert_signature_path', '');

        flash('تنظیمات گواهی و فایل‌های تصویری ذخیره شد.', 'success');
        add_event('admin_certificate', null, '');
        redirect(admin_url('certificate'));
    }

    $logoPath = site_logo_url();
    $stampPath = cert_asset_url('cert_stamp_path');
    $signPath = cert_asset_url('cert_signature_path');

    admin_head('گواهی و برند', 'certificate');
    ?>
    <div class="page-head"><span class="eyebrow">هویت بصری و گواهی</span><h1>گواهی الکترونیکی، لوگو، مهر و امضا</h1>
      <p class="lead">لوگو، تصویر مهر و تصویر امضا را بارگذاری کنید. متن‌های گواهی نیز از این بخش قابل ویرایش است. برای لوگوی پیش‌فرض، گزینه حذف لوگو سفارشی را بزنید.</p>
    </div>
    <form method="post" action="<?= e(admin_url('certificate')) ?>" class="card form-grid" enctype="multipart/form-data">
      <?= csrf_input() ?>

      <div class="full"><h2 style="font-size:18px;margin:6px 0 0">تصاویر و هویت بصری</h2></div>
      <label class="full">لوگو (برای سایت و گواهی)
        <input type="file" name="cert_logo_file" accept=".png,.jpg,.jpeg,.webp,image/*">
        <?php if ($logoPath): ?><div class="asset-preview"><img src="<?= e($logoPath) ?>" alt="لوگو" style="max-height:64px"></div><?php endif; ?>
        <label class="inline-check"><input type="checkbox" name="clear_logo" value="1"> بازگشت به لوگوی پیش‌فرض</label>
      </label>
      <label>تصویر مهر (برای گواهی)
        <input type="file" name="cert_stamp_file" accept=".png,.jpg,.jpeg,.webp,image/*">
        <?php if ($stampPath): ?><div class="asset-preview"><img src="<?= e($stampPath) ?>" alt="مهر" style="max-height:70px"></div><?php endif; ?>
        <label class="inline-check"><input type="checkbox" name="clear_stamp" value="1"> حذف مهر</label>
      </label>
      <label>تصویر امضا (برای گواهی)
        <input type="file" name="cert_signature_file" accept=".png,.jpg,.jpeg,.webp,image/*">
        <?php if ($signPath): ?><div class="asset-preview"><img src="<?= e($signPath) ?>" alt="امضا" style="max-height:60px"></div><?php endif; ?>
        <label class="inline-check"><input type="checkbox" name="clear_signature" value="1"> حذف امضا</label>
      </label>

      <div class="full"><h2 style="font-size:18px;margin:14px 0 0">سربرگ و متن گواهی</h2></div>
      <label>نام مسابقه <input type="text" name="cert_brand" value="<?= e(setting('cert_brand', $defaults['brand'])) ?>"></label>
      <label>زیرعنوان سربرگ <input type="text" name="cert_brand_sub" value="<?= e(setting('cert_brand_sub', $defaults['brand_sub'])) ?>"></label>
      <label>برچسب گوشه سربرگ <input type="text" name="cert_chip" value="<?= e(setting('cert_chip', $defaults['chip'])) ?>"></label>
      <label>عنوان کوچک بالای گواهی <input type="text" name="cert_kicker" value="<?= e(setting('cert_kicker', $defaults['kicker'])) ?>"></label>
      <label class="full">عنوان اصلی گواهی <input type="text" name="cert_title" value="<?= e(setting('cert_title', $defaults['title'])) ?>"></label>
      <label class="full">خط بالای نام هنرجو <input type="text" name="cert_lead" value="<?= e(setting('cert_lead', $defaults['lead'])) ?>"></label>
      <label class="full">متن بدنه گواهی
        <textarea name="cert_body" rows="5"><?= e(setting('cert_body', $defaults['body'])) ?></textarea>
        <small class="muted">جای‌نگهدارها: {name} {grade} {school} {province} {stages} {score} {percent}</small>
      </label>

      <div class="full"><h2 style="font-size:18px;margin:14px 0 0">برچسب‌ها و امضا</h2></div>
      <label>برچسب امتیاز کل <input type="text" name="cert_stat_score" value="<?= e(setting('cert_stat_score', $defaults['stat_score'])) ?>"></label>
      <label>برچسب رتبه کشوری <input type="text" name="cert_stat_rank" value="<?= e(setting('cert_stat_rank', $defaults['stat_rank'])) ?>"></label>
      <label>برچسب تاریخ صدور <input type="text" name="cert_stat_date" value="<?= e(setting('cert_stat_date', $defaults['stat_date'])) ?>"></label>
      <label>برچسب کد استعلام <input type="text" name="cert_code_label" value="<?= e(setting('cert_code_label', $defaults['code_label'])) ?>"></label>
      <label>عنوان امضاکننده <input type="text" name="cert_sign_dept" value="<?= e(setting('cert_sign_dept', $defaults['sign_dept'])) ?>"></label>
      <label>یادداشت پایین گواهی <input type="text" name="cert_sign_note" value="<?= e(setting('cert_sign_note', $defaults['sign_note'])) ?>"></label>

      <div class="full form-actions"><button class="btn btn-primary" type="submit">ذخیره تنظیمات گواهی و برند</button></div>
    </form>
    <?php
    admin_foot();
}

function page_admin_password()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $admin = admin_user();
        $current = (string)post('current');
        $new = (string)post('new');
        $repeat = (string)post('repeat');
        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            flash('رمز فعلی صحیح نیست.', 'error');
        } elseif (mb_strlen($new) < 12 || !preg_match('/[a-zA-Z]/', $new) || !preg_match('/\d/', $new)) {
            flash('رمز جدید باید حداقل ۱۲ کاراکتر و شامل حروف و اعداد باشد.', 'error');
        } elseif ($new !== $repeat) {
            flash('تکرار رمز جدید مطابقت ندارد.', 'error');
        } else {
            db()->prepare('UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$admin['id']]);
            add_event('admin_password', null, $admin['username']);
            flash('رمز عبور تغییر کرد.', 'success');
        }
        redirect(admin_url('password'));
    }

    admin_head('تغییر رمز', 'password');
    ?>
    <div class="page-head"><span class="eyebrow">امنیت</span><h1>تغییر رمز مدیر</h1>
      <p class="lead">رمز پیش‌فرض را پیش از انتشار عمومی تغییر دهید.</p>
    </div>
    <form method="post" action="<?= e(admin_url('password')) ?>" class="card form-card narrow">
      <?= csrf_input() ?>
      <label>رمز فعلی<input type="password" name="current" required autocomplete="current-password"></label>
      <label>رمز جدید<input type="password" name="new" required autocomplete="new-password"></label>
      <label>تکرار رمز جدید<input type="password" name="repeat" required autocomplete="new-password"></label>
      <button class="btn btn-primary btn-block" type="submit">ذخیره رمز</button>
    </form>
    <?php
    admin_foot();
}


/* ------------------------------------------------------------------ *
 *  مدیریت خطاها (کدهای 400+) — پیامها در دیتابیس و قابل ویرایشاند
 * ------------------------------------------------------------------ */
function page_admin_errors()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $code = int_post('code');
        if ($code < 400 || $code > 599) {
            flash('کد خطا معتبر نیست.', 'error');
            redirect(admin_url('errors'));
        }
        $title = trim((string)post('title'));
        $message = trim((string)post('message'));
        $active = int_post('active') === 1 ? 1 : 0;
        if ($title === '' || $message === '') {
            flash('عنوان و پیام خطا را کامل کنید.', 'error');
            redirect(admin_url('errors'));
        }
        $exists = db()->prepare('SELECT code FROM error_messages WHERE code = ?');
        $exists->execute([$code]);
        if ($exists->fetch()) {
            db()->prepare('UPDATE error_messages SET title=?, message=?, active=?, updated_at=NOW() WHERE code=?')
                ->execute([$title, $message, $active, $code]);
        } else {
            db()->prepare('INSERT INTO error_messages (code, title, message, active, updated_at) VALUES (?,?,?,?,NOW())')
                ->execute([$code, $title, $message, $active]);
        }
        add_event('admin_error_update', null, 'code=' . $code);
        flash('پیام خطا ذخیره شد.', 'success');
        redirect(admin_url('errors'));
    }

    // همگامسازی:self کدهای پیشفرض که هنوز در دیتابیس نیستند (بدون حذف تغییرات کاربر)
    error_defaults();
    $defaults = error_defaults();
    $st = db()->prepare('INSERT IGNORE INTO error_messages (code, title, message, active) VALUES (?,?,?,1)');
    foreach ($defaults as $code => $v) $st->execute([$code, $v[0], $v[1]]);

    $rows = db()->query('SELECT * FROM error_messages ORDER BY code ASC')->fetchAll();

    admin_head('مدیریت خطاها', 'errors');
    ?>
    <div class="page-head"><span class="eyebrow">پیامهای سامانه</span><h1>مدیریت خطاها</h1>
      <p class="lead">کدهای خطا از ۴۰۰ شروع میشوند. پیامهای این بخش به کاربر نمایش داده میشوند و میتوانید آنها را ویرایش کنید. جزئیات فنی هرگز نمایش داده نمیشوند.</p>
    </div>

    <div class="grid cols-2">
      <section class="card">
        <h2>ویرایش پیام خطا</h2>
        <?php if (empty($rows)): ?><p class="muted">هیچ خطایی تعریف نشده است.</p><?php endif; ?>
        <div class="error-edit-list">
          <?php foreach ($rows as $r): ?>
            <details class="error-item">
              <summary>
                <span class="error-badge">ERR-<?= (int)$r['code'] ?></span>
                <b><?= e($r['title']) ?></b>
                <?= (int)$r['active'] ? '<span class="badge badge-success">فعال</span>' : '<span class="badge">غیرفعال</span>' ?>
              </summary>
              <form method="post" action="<?= e(admin_url('errors')) ?>" class="form-grid">
                <?= csrf_input() ?>
                <input type="hidden" name="code" value="<?= (int)$r['code'] ?>">
                <label class="full">عنوان<input type="text" name="title" value="<?= e($r['title']) ?>" required></label>
                <label class="full">پیام نمایشی<input type="text" name="message" value="<?= e($r['message']) ?>" required></label>
                <label>وضعیت
                  <select name="active">
                    <option value="1" <?= (int)$r['active'] === 1 ? 'selected' : '' ?>>فعال</option>
                    <option value="0" <?= (int)$r['active'] === 0 ? 'selected' : '' ?>>غیرفعال (استفاده از پیام پیشفرض)</option>
                  </select>
                </label>
                <div class="full form-actions"><button class="btn btn-primary btn-sm" type="submit">ذخیره</button></div>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="card">
        <h2>افزودن خطای جدید</h2>
        <p class="muted small">برای افزودن کد دلخواه (بین ۴۰۰ تا ۵۹۹)، عنوان و پیام آن را وارد کنید.</p>
        <form method="post" action="<?= e(admin_url('errors')) ?>" class="form-grid">
          <?= csrf_input() ?>
          <label>کد خطا<input type="number" name="code" min="400" max="599" value="400" required></label>
          <label>عنوان<input type="text" name="title" placeholder="مثلاً: خطای بارگذاری" required></label>
          <label class="full">پیام نمایشی<input type="text" name="message" placeholder="پیامی که کاربر میبیند" required></label>
          <input type="hidden" name="active" value="1">
          <div class="full form-actions"><button class="btn btn-primary btn-sm" type="submit">افزودن</button></div>
        </form>
      </section>
    </div>
    <?php
    admin_foot();
}

/* ------------------------------------------------------------------ *
 *  سهمیه سوال بهازای دسته در هر مرحله
 * ------------------------------------------------------------------ */
function page_admin_quotas()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $stageId = int_post('stage_id');
        if (!stage_by_id($stageId)) {
            flash('مرحله معتبر نیست.', 'error');
            redirect(admin_url('quotas'));
        }
        $counts = post('quota');
        if (!is_array($counts)) $counts = [];
        $stmt = db()->prepare('INSERT INTO stage_category_quota (stage_id, category, question_count, created_at)
                               VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE question_count=VALUES(question_count)');
        foreach ($counts as $cat => $cnt) {
            $cat = trim((string)$cat);
            if ($cat === '') continue;
            $stmt->execute([$stageId, $cat, max(0, min(100, (int)$cnt))]);
        }
        add_event('admin_quota_update', null, 'stage=' . $stageId);
        flash('سهمیه دستهها ذخیره شد.', 'success');
        redirect(admin_url('quotas', ['stage' => $stageId]));
    }

    $stageId = (int)get('stage', 0);
    $stages = stages(false);
    if ($stageId === 0 && $stages) $stageId = (int)$stages[0]['id'];

    // دستههای موجود (از تمام سوالات)
    $cats = db()->query('SELECT DISTINCT category FROM questions WHERE category <> "" ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
    $quotaRows = [];
    $st = db()->prepare('SELECT category, question_count FROM stage_category_quota WHERE stage_id=?');
    $st->execute([$stageId]);
    foreach ($st->fetchAll() as $r) $quotaRows[$r['category']] = (int)$r['question_count'];

    admin_head('سهمیه دستهها', 'quotas');
    ?>
    <div class="page-head"><span class="eyebrow">تنظیم آزمون</span><h1>سهمیه سوال از هر دسته</h1>
      <p class="lead">برای هر مرحله مشخص کنید از هر دسته چند سوال (غیر از سوالات کلیدی) نمایش داده شود. مابقی تا تعداد کل پرسشها بهصورت تصادفی تکمیل میشود.</p>
    </div>

    <form method="get" action="<?= e(admin_url()) ?>" class="filters">
      <input type="hidden" name="page" value="quotas">
      <label>مرحله
        <select id="admin-stage-select" name="stage">
          <?php foreach ($stages as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $stageId === (int)$s['id'] ? 'selected' : '' ?>>مرحله <?= fa($s['stage_no']) ?> · <?= e($s['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>

    <?php if ($stageId > 0): ?>
    <form method="post" action="<?= e(admin_url('quotas')) ?>" class="card form-card">
      <?= csrf_input() ?>
      <input type="hidden" name="stage_id" value="<?= $stageId ?>">
      <h2>دستهبندیها</h2>
      <?php if (!$cats): ?><p class="muted">هیچ دستهای یافت نشد. ابتدا به سوالات دسته بدهید.</p><?php endif; ?>
      <div class="quota-grid">
        <?php foreach ($cats as $cat): ?>
          <label><?= e($cat) ?>
            <input type="number" name="quota[<?= e($cat) ?>]" min="0" max="100" value="<?= (int)($quotaRows[$cat] ?? 0) ?>">
            <small class="muted block">سهمیه فعلی: <?= (int)($quotaRows[$cat] ?? 0) ?></small>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="form-actions" style="margin-top:18px">
        <button class="btn btn-primary" type="submit">ذخیره سهمیهها</button>
      </div>
    </form>
    <?php endif; ?>
    <?php
    admin_foot();
}

/* ------------------------------------------------------------------ *
 *  اعلان‌ها: رخدادهای Abuse (کپچای ناموفق / مسدودی ۴۲۹)
 * ------------------------------------------------------------------ */
function page_admin_notifications()
{
    guard_tables();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $action = (string)post('action');
        if ($action === 'read_all') {
            db()->exec('UPDATE abuse_events SET is_read = 1 WHERE is_read = 0');
            add_event('admin_abuse_read_all', null, '');
            flash('همهٔ اعلان‌ها خوانده‌شده علامت خوردند.', 'success');
        } elseif ($action === 'read_one') {
            $id = int_post('id');
            db()->prepare('UPDATE abuse_events SET is_read = 1 WHERE id = ?')->execute([$id]);
            flash('اعلان خوانده‌شده علامت خورد.', 'success');
        }
        redirect(admin_url('notifications'));
    }

    $filter = (string)get('status', 'all');
    $where = $filter === 'unread' ? 'WHERE a.is_read = 0' : '';
    $rows = db()->query('SELECT a.*, s.full_name AS student_name, s.national_code AS student_code
                          FROM abuse_events a
                          LEFT JOIN students s ON s.id = a.student_id
                          ' . $where . ' ORDER BY a.id DESC LIMIT 200')->fetchAll();
    $unread = (int)db()->query('SELECT COUNT(*) FROM abuse_events WHERE is_read = 0')->fetchColumn();
    $total = (int)db()->query('SELECT COUNT(*) FROM abuse_events')->fetchColumn();

    $typeLabels = [
        'blocked_429' => 'مسدودی ۸ دقیقه‌ای (۴۲۹)',
        'captcha_failed' => 'کپچای نادرست',
        'rate_limit' => 'عبور از سقف درخواست',
        'geo_block' => 'ورود خارج از ایران',
    ];

    admin_head('اعلان‌ها', 'notifications');
    ?>
    <div class="page-head"><span class="eyebrow">گارد امنیتی</span><h1>اعلان‌های سوءاستفاده (Abuse)</h1>
      <p class="lead">اینجا درخواست‌های مشکوک ثبت می‌شود: آی‌پی‌های خارج از ایران که بدون حل کپچا وارد می‌شوند،
      کسانی که سقف ۱۰ درخواست در ۳ دقیقه (ایران: ۴۰ درخواست) را رد می‌کنند و پاسخ‌های نادرست مکرر به کپچا که به مسدودی ۴۲۹ هشت‌دقیقه‌ای می‌رسد.</p>
    </div>

    <div class="metrics">
      <div class="metric"><span>خوانده‌نشده</span><b><?= fa($unread) ?></b><small>نیاز به بررسی</small></div>
      <div class="metric"><span>مجموع رویدادها</span><b><?= fa($total) ?></b><small>در همهٔ زمان‌ها</small></div>
    </div>

    <section class="card">
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:1rem">
        <a class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_url('notifications')) ?>">همه</a>
        <a class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_url('notifications', ['status' => 'unread'])) ?>">خوانده‌نشده‌ها</a>
        <?php if ($unread > 0): ?>
        <form method="post" action="<?= e(admin_url('notifications')) ?>" style="display:inline">
          <?= csrf_input() ?><input type="hidden" name="action" value="read_all">
          <button class="btn btn-sm btn-ghost" type="submit">همه خوانده شود</button>
        </form>
        <?php endif; ?>
      </div>

      <?php if (!$rows): ?>
        <p class="muted">فعلاً هیچ رویداد سوءاستفاده‌ای ثبت نشده است.</p>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>زمان</th><th>آی‌پی</th><th>کشور</th><th>نوع</th><th>کاربر</th><th>جزئیات</th><th>وضعیت</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['created_at'] ? fa($r['created_at']) : '—') ?></td>
              <td dir="ltr"><?= e($r['ip']) ?></td>
              <td><?= e($r['country'] ?: '—') ?></td>
              <td><?= e($typeLabels[(string)$r['type']] ?? $r['type']) ?></td>
              <td><?= $r['student_name'] ? e($r['student_name']) . '<small class="muted block">' . fa($r['student_code'] ?? '') . '</small>' : '—' ?></td>
              <td><?= e($r['detail'] ?: '—') ?></td>
              <td><?= (int)$r['is_read'] ? '<span class="badge">خوانده شد</span>' : '<span class="badge badge-warning">جدید</span>' ?></td>
              <td>
                <?php if (!(int)$r['is_read']): ?>
                <form method="post" action="<?= e(admin_url('notifications')) ?>" style="display:inline">
                  <?= csrf_input() ?><input type="hidden" name="action" value="read_one"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-ghost" type="submit">علامت خوانده</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>
    <?php
    admin_foot();
}