<?php
/* صفحات هنرجو: پنل، اجرای مرحله، کارت کلید، قفل، کارنامه و گواهی */

function latin_digits($value)
{
    return strtr((string)$value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function published_progress($studentId)
{
    $all = stages(true);
    $attempts = attempts_of($studentId);
    $done = 0;
    foreach ($all as $st) {
        if (isset($attempts[(int)$st['id']]) && $attempts[(int)$st['id']]['status'] === 'submitted') $done++;
    }
    return ['total' => count($all), 'done' => $done, 'all_done' => count($all) > 0 && $done === count($all)];
}

function page_dashboard()
{
    $s = require_student();
    $attempts = attempts_of($s['id']);
    $unlocks = unlocks_of($s['id']);
    $summary = student_summary((int)$s['id']);
    $progress = published_progress((int)$s['id']);
    $rank = $summary['stages'] > 0 ? student_rank((int)$s['id']) : null;
    $published = stages(true);

    // بستن نوبت‌هایی که زمانشان تمام شده است
    foreach ($published as $stage) {
        $att = $attempts[(int)$stage['id']] ?? null;
        if ($att && $att['status'] === 'in_progress' && remaining_seconds($att) === 0) {
            finalize_attempt((int)$att['id']);
        }
    }
    $attempts = attempts_of($s['id']);

    layout_head('مراحل من', 'dashboard', 'page-dashboard');
    ?>
    <div class="dash-head">
      <div>
        <span class="eyebrow">پنل هنرجو</span>
        <h1>سلام، <?= e($s['full_name']) ?></h1>
        <p class="muted"><?= e($s['school_name']) ?> · پایه <?= fa($s['grade']) ?> · <?= e($s['province']) ?></p>
      </div>
      <div class="dash-progress">
        <div class="progress-label"><span>پیشرفت مسابقه</span><b><?= fa($progress['done']) ?> از <?= fa($progress['total']) ?></b></div>
        <div class="progressbar"><i style="width:<?= $progress['total'] ? (int)round($progress['done'] / $progress['total'] * 100) : 0 ?>%"></i></div>
      </div>
    </div>

    <div class="metrics">
      <div class="metric"><span>امتیاز کل</span><b><?= num($summary['total'], 2) ?></b><small>از <?= num(array_sum(array_column($published, 'weight'))) ?></small></div>
      <div class="metric"><span>رتبه کشوری</span><b><?= $rank ? fa($rank) : '—' ?></b><small><?= $summary['stages'] ? 'بر اساس مراحل ثبت‌شده' : 'هنوز شروع نکرده‌اید' ?></small></div>
      <div class="metric"><span>مراحل تکمیل‌شده</span><b><?= fa($progress['done']) ?></b><small>از <?= fa($progress['total']) ?> مرحله</small></div>
      <div class="metric"><span>کسر ارقام خریداری‌شده</span><b><?= num($summary['penalty'], 2) ?></b><small>بابت نمایش رقم‌های قفل کارت کلید</small></div>
    </div>

    <div class="section-head right">
      <h2>مراحل مسابقه</h2>
      <p>برای ورود به هر مرحله باید قفل آن را با کلید مرحله قبل باز کنید.</p>
    </div>

    <div class="stage-list">
      <?php if (!$published): ?>
        <div class="empty">هنوز مرحله‌ای منتشر نشده است.</div>
      <?php endif; ?>
      <?php foreach ($published as $stage):
          $att = $attempts[(int)$stage['id']] ?? null;
          $open = stage_is_unlocked($stage, $attempts, $unlocks);
          $prev = previous_stage($stage);
          $state = 'locked';
          if ($att && $att['status'] === 'submitted') $state = 'done';
          elseif ($att && $att['status'] === 'in_progress') $state = 'active';
          elseif ($open) $state = 'open';
          ?>
        <article class="stage-card state-<?= $state ?>">
          <div class="stage-side">
            <span class="stage-number"><?= fa($stage['stage_no']) ?></span>
            <?php if ($state === 'locked'): ?><span class="lock-dot" title="قفل" aria-label="قفل"></span><?php endif; ?>
          </div>
          <div class="stage-body">
            <div class="stage-title-row">
              <h3><?= e($stage['title']) ?></h3>
              <?php if ($state === 'done'): ?><span class="badge badge-success">تکمیل‌شده</span><?php endif; ?>
              <?php if ($state === 'active'): ?><span class="badge badge-warning">در حال اجرا</span><?php endif; ?>
              <?php if ($state === 'locked'): ?><span class="badge">قفل</span><?php endif; ?>
            </div>
            <p class="muted"><?= e($stage['subtitle']) ?></p>
            <div class="stage-meta">
              <span><?= fa((int)round($stage['time_limit_sec'] / 60)) ?> دقیقه</span>
              <span><?= fa($stage['question_count']) ?> پرسش</span>
              <span>سهم امتیاز: <?= num($stage['weight']) ?></span>
              <?php if (stage_has_keys($stage)): ?><span class="key-meta">دارای کلید مرحله بعد</span><?php endif; ?>
            </div>

            <?php if ($state === 'done'): ?>
              <div class="stage-score">
                <b><?= num($att['score'], 2) ?></b><small>از <?= num($stage['weight']) ?> امتیاز</small>
              </div>
              <div class="stage-actions">
                <a class="btn btn-sm btn-ghost" href="<?= e(url('review', ['stage' => $stage['id']])) ?>">کارنامه و پاسخ‌ها</a>
                <?php if (stage_has_keys($stage)): ?>
                  <a class="btn btn-sm btn-primary" href="<?= e(url('key', ['stage' => $stage['id']])) ?>">کارت کلید</a>
                <?php endif; ?>
              </div>
            <?php elseif ($state === 'active'): ?>
              <div class="stage-actions">
                <a class="btn btn-sm btn-primary" href="<?= e(url('exam', ['stage' => $stage['id']])) ?>">ادامه آزمون</a>
                <span class="muted small">زمان باقی‌مانده: <?= fa(gmdate('i:s', remaining_seconds($att))) ?></span>
              </div>
            <?php elseif ($state === 'open'): ?>
              <div class="stage-actions">
                <a class="btn btn-sm btn-primary" href="<?= e(url('start', ['stage' => $stage['id']])) ?>">ورود به مرحله</a>
              </div>
            <?php else: ?>
              <p class="lock-note">
                <?php if ($prev): ?>
                  ابتدا مرحله «<?= e($prev['title']) ?>» را تکمیل و کلید آن را دریافت کنید.
                  <a href="<?= e(url('key', ['stage' => $prev['id']])) ?>">مشاهده کارت کلید</a>
                <?php endif; ?>
              </p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($progress['all_done']): ?>
      <div class="card result-cta">
        <div>
          <span class="eyebrow">پایان مسابقه</span>
          <h2>همه مراحل تکمیل شد</h2>
          <p class="muted">کارنامه نهایی و گواهی الکترونیکی شما آماده است.</p>
        </div>
        <div class="actions">
          <a class="btn btn-primary" href="<?= e(url('result')) ?>">کارنامه نهایی</a>
          <a class="btn btn-ghost" href="<?= e(url('certificate')) ?>">گواهی الکترونیکی</a>
        </div>
      </div>
    <?php elseif ($summary['stages'] > 0): ?>
      <div class="card result-cta">
        <div><h3>کارنامه فعلی</h3><p class="muted">نتیجه مراحل ثبت‌شده را ببینید.</p></div>
        <a class="btn btn-ghost" href="<?= e(url('result')) ?>">مشاهده کارنامه</a>
      </div>
    <?php endif; ?>
    <?php
    layout_foot();
}

/* انتخاب تعداد سوالات چالشی قبل از مراحل ۲ و ۳ (حداکثر ۴) */
function page_challenge()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', 0));
    if (!$stage || (int)$stage['stage_no'] < 2 || (int)$stage['is_published'] !== 1) redirect(url('dashboard'));
    $attempts = attempts_of($s['id']);
    $unlocks = unlocks_of($s['id']);
    if (!stage_is_unlocked($stage, $attempts, $unlocks)) redirect(url('dashboard'));
    if (isset($attempts[(int)$stage['id']])) redirect(url('exam', ['stage' => $stage['id']]));

    layout_head('سوالات چالشی', 'dashboard');
    ?>
    <div class="card form-card narrow">
      <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?></span>
      <h1>انتخاب سوالات چالشی</h1>
      <p class="muted">
        قبل از شروع، میتوانید تعدادی سؤال <b>چالشی (چالش هوش)</b> انتخاب کنید.
        این سؤالها به جای سؤالات عادی نمایش داده میشوند و <b>هر پاسخ درست آنها دو برابر امتیاز</b> دارد.
        حداکثر <?= fa(4) ?> سؤال چالشی قابل انتخاب است.
      </p>
      <form method="post" action="<?= e(url('start', ['stage' => $stage['id']])) ?>">
        <?= csrf_input() ?>
        <label>تعداد سؤالات چالشی (۰ تا ۴)
          <input type="number" name="challenge_count" min="0" max="4" value="0" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">ادامه و شروع مرحله</button>
        <a class="btn btn-ghost btn-block" href="<?= e(url('start', ['stage' => $stage['id']])) ?>">شروع بدون چالش</a>
      </form>
    </div>
    <?php
    layout_foot();
}
function page_start()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', int_post('stage', 0)));
    if (!$stage || (int)$stage['is_published'] !== 1) {
        flash('مرحله موردنظر یافت نشد.', 'error');
        redirect(url('dashboard'));
    }

    $attempts = attempts_of($s['id']);
    $unlocks = unlocks_of($s['id']);
    $attempt = $attempts[(int)$stage['id']] ?? null;

    if ($attempt && $attempt['status'] === 'submitted') {
        redirect(stage_has_keys($stage) ? url('key', ['stage' => $stage['id']]) : url('result'));
    }
    if ($attempt) redirect(url('exam', ['stage' => $stage['id']]));

    if (!stage_is_unlocked($stage, $attempts, $unlocks)) {
        flash('این مرحله هنوز باز نشده است. ابتدا کلید مرحله قبل را وارد کنید.', 'warning');
        redirect(url('unlock', ['stage' => $stage['id']]));
    }
    if ((int)setting('stages_open', '1') !== 1) {
        flash('اجرای مراحل مسابقه در حال حاضر متوقف است.', 'warning');
        redirect(url('dashboard'));
    }
    // مراحل ۲ و ۳: ابتدا انتخاب تعداد سوالات چالشی
    if ((int)$stage['stage_no'] >= 2 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect(url('challenge', ['stage' => $stage['id']]));
    }

    $keys = key_questions($stage['id']);
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $id = start_attempt($s, $stage);
        if ($id > 0) redirect(url('exam', ['stage' => $stage['id']]));
        $error = $GLOBALS['start_attempt_error'] ?? 'برای این مرحله سؤالی ثبت نشده است. با مدیر مسابقه تماس بگیرید.';
    }

    layout_head('ورود به مرحله', 'dashboard');
    ?>
    <div class="card stage-intro">
      <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?></span>
      <h1><?= e($stage['title']) ?></h1>
      <p class="lead"><?= e($stage['subtitle']) ?></p>
      <?php if ($stage['intro']): ?><div class="rich"><?= rich($stage['intro']) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

      <div class="intro-facts">
        <div><span>زمان</span><b><?= fa((int)round($stage['time_limit_sec'] / 60)) ?> دقیقه</b></div>
        <div><span>تعداد پرسش</span><b><?= fa($stage['question_count']) ?> پرسش</b></div>
        <div><span>سهم امتیاز</span><b><?= num($stage['weight']) ?></b></div>
        <div><span>پرسش کلیدی</span><b><?= fa(count($keys)) ?> پرسش</b></div>
      </div>

      <div class="notice">
        با زدن دکمه شروع، زمان مرحله آغاز می‌شود و متوقف نمی‌شود. پاسخ‌ها هنگام انتخاب به‌صورت خودکار ذخیره می‌شوند.
        <?php if (count($keys)): ?>
          پاسخ درست پرسش‌های کلیدی، ارقام کلید مرحله بعد را برای شما آشکار می‌کند.
        <?php endif; ?>
        <?php if ((int)$stage['stage_no'] >= 2): ?>
          <b>یادآوری: سؤالات چالشی (چالش هوش) دو برابر امتیاز دارند.</b>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= e(url('start', ['stage' => $stage['id']])) ?>" data-confirm="زمان مرحله آغاز می‌شود. ادامه می‌دهید؟">
        <?= csrf_input() ?>
        <input type="hidden" name="stage" value="<?= (int)$stage['id'] ?>">
        <button class="btn btn-primary btn-lg" type="submit">شروع مرحله</button>
        <a class="btn btn-ghost" href="<?= e(url('dashboard')) ?>">بازگشت</a>
      </form>
    </div>
    <?php
    layout_foot();
}

function page_exam()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', 0));
    if (!$stage) redirect(url('dashboard'));
    if ((int)$stage['is_published'] !== 1) { flash('این مرحله در دسترس نیست.', 'warning'); redirect(url('dashboard')); }
    $attempt = attempt_of($s['id'], $stage['id']);
    if (!$attempt) redirect(url('start', ['stage' => $stage['id']]));
    if ($attempt['status'] === 'submitted') {
        redirect(stage_has_keys($stage) ? url('key', ['stage' => $stage['id']]) : url('result'));
    }
    if (remaining_seconds($attempt) === 0) {
        finalize_attempt((int)$attempt['id']);
        flash('زمان مرحله به پایان رسید و پاسخ‌های ذخیره‌شده ثبت شدند.', 'warning');
        redirect(stage_has_keys($stage) ? url('key', ['stage' => $stage['id']]) : url('result'));
    }

    $questions = stage_questions((int)$attempt['id']);
    $answered = 0;
    foreach ($questions as $q) if ($q['selected_option'] !== null && $q['selected_option'] !== '') $answered++;

    layout_head($stage['title'], 'dashboard', 'page-exam');
    ?>
    <div class="exam-bar">
      <div>
        <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?> · <?= e($stage['title']) ?></span>
        <div class="exam-progress">
          <span id="answeredLabel"><?= fa($answered) ?> از <?= fa(count($questions)) ?> پاسخ داده شده</span>
        </div>
      </div>
      <div class="timer" id="timer" data-remaining="<?= remaining_seconds($attempt) ?>">
        <span class="timer-label">زمان باقی مانده</span>
        <span class="timer-clock">
          <span class="timer-unit" id="timerH">00</span><span class="timer-sep">:</span><span class="timer-unit" id="timerM">00</span><span class="timer-sep">:</span><span class="timer-unit" id="timerS">00</span>
        </span>
      </div>
    </div>
    <div class="progressbar thin"><i id="examProgress" style="width:<?= count($questions) ? (int)round($answered / count($questions) * 100) : 0 ?>%"></i></div>

    <div class="exam-layout">
      <div class="exam-main">
        <div class="flash flash-info exam-hint">
          پاسخ‌ها به‌صورت خودکار ذخیره می‌شوند. به پرسش‌هایی که نشان <span class="key-mark">کلیدی</span> دارند دقت کنید؛
          پاسخ درست آن‌ها بخشی از رمز مرحله بعد است.
        </div>

        <form method="post" action="<?= e(url('submit_stage')) ?>" id="examForm"
              data-attempt="<?= (int)$attempt['id'] ?>"
              data-save-url="<?= e(url('save_answer')) ?>"
              data-event-url="<?= e(url('event')) ?>"
              data-csrf="<?= e(csrf_token()) ?>">
          <?= csrf_input() ?>
          <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">

          <?php foreach ($questions as $i => $q):
              $choices = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
              ?>
            <article class="qcard" id="q<?= (int)$q['id'] ?>" data-qid="<?= (int)$q['id'] ?>">
              <div class="qmeta">
                <span class="qnum">پرسش <?= fa($i + 1) ?></span>
                <span class="qtopic"><?= e($q['topic']) ?></span>
                <?php if ((int)$q['is_key'] === 1): ?><span class="key-mark">کلیدی</span><?php endif; ?>
                <?php if ((int)$q['is_iq'] === 1): ?><span class="iq-mark">هوش</span><?php endif; ?>
              </div>
              <div class="qtext rich"><?= rich($q['question_text']) ?></div>
              <div class="options">
                <?php foreach ($choices as $letter => $text): ?>
                  <label class="opt">
                    <input type="radio" name="answer[<?= (int)$q['id'] ?>]" value="<?= $letter ?>"
                      <?= $q['selected_option'] === $letter ? 'checked' : '' ?>>
                    <span class="opt-letter"><?= $letter ?></span>
                    <span class="opt-text"><?= e($text) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>

          <div class="exam-submit">
            <label class="confirm-check">
              <input type="checkbox" id="confirmFinal" required>
              <span>پاسخ‌هایم را بررسی کردم و آماده ثبت نهایی هستم.</span>
            </label>
            <button class="btn btn-primary btn-lg" type="submit">ثبت نهایی مرحله</button>
            <p class="muted small">پس از ثبت نهایی، امکان تغییر پاسخ‌ها وجود ندارد.</p>
          </div>
        </form>
      </div>

      <aside class="exam-side">
        <div class="card side-card">
          <h3>نقشه پرسش‌ها</h3>
          <div class="qnav" id="qnav">
            <?php foreach ($questions as $i => $q): ?>
              <a href="#q<?= (int)$q['id'] ?>" class="qnav-dot<?= ($q['selected_option'] !== null && $q['selected_option'] !== '') ? ' is-answered' : '' ?>" data-qid="<?= (int)$q['id'] ?>"><?= fa($i + 1) ?></a>
            <?php endforeach; ?>
          </div>
          <div class="save-state" id="saveState">آماده ذخیره خودکار</div>
        </div>
        <div class="card side-card">
          <h3>راهنما</h3>
          <p class="muted small">با بستن صفحه، زمان متوقف نمی‌شود. می‌توانید بعداً از پنل به همین صفحه برگردید.</p>
        </div>
      </aside>
    </div>
    <?php
    layout_foot();
}

function page_save_answer()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'csrf'], 419);
    $s = student();
    if (!$s) json_out(['ok' => false, 'error' => 'auth'], 401);

    $attemptId = (int)($_POST['attempt_id'] ?? 0);
    $st = db()->prepare('SELECT a.*, s.weight, s.time_limit_sec FROM attempts a JOIN stages s ON s.id = a.stage_id WHERE a.id = ? AND a.student_id = ?');
    $st->execute([$attemptId, (int)$s['id']]);
    $attempt = $st->fetch();
    if (!$attempt) json_out(['ok' => false, 'error' => 'attempt'], 404);

    if ($attempt['status'] !== 'in_progress') json_out(['ok' => true, 'submitted' => true]);
    if (remaining_seconds($attempt) === 0) {
        finalize_attempt($attemptId);
        json_out(['ok' => true, 'expired' => true, 'redirect' => url('dashboard')]);
    }

    $qid = (int)($_POST['question_id'] ?? 0);
    $value = strtoupper(substr((string)($_POST['value'] ?? ''), 0, 1));
    if (!in_array($value, ['A', 'B', 'C', 'D', ''], true)) $value = '';

    $chk = db()->prepare('SELECT ans.id FROM answers ans WHERE ans.attempt_id = ? AND ans.question_id = ?');
    $chk->execute([$attemptId, $qid]);
    $answer = $chk->fetch();
    if (!$answer) json_out(['ok' => false, 'error' => 'question'], 404);

    $selected = $value === '' ? null : $value;
    db()->prepare('UPDATE answers SET selected_option = ?, answered_at = ? WHERE id = ?')
        ->execute([$selected, now(), (int)$answer['id']]);

    $cnt = db()->prepare('SELECT COUNT(*) AS c FROM answers WHERE attempt_id = ? AND selected_option IS NOT NULL');
    $cnt->execute([$attemptId]);

    json_out([
        'ok'       => true,
        'remaining'=> remaining_seconds($attempt),
        'answered' => (int)$cnt->fetch()['c'],
    ]);
}

function page_submit_stage()
{
    $s = require_student();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('dashboard'));
    require_csrf();

    $attemptId = int_post('attempt_id');
    $st = db()->prepare('SELECT * FROM attempts WHERE id = ? AND student_id = ?');
    $st->execute([$attemptId, (int)$s['id']]);
    $attempt = $st->fetch();
    if (!$attempt) redirect(url('dashboard'));
    $stage = stage_by_id((int)$attempt['stage_id']);
    if (!$stage) redirect(url('dashboard'));

    if ($attempt['status'] === 'in_progress') {
        $answers = $_POST['answer'] ?? [];
        if (is_array($answers)) {
            $rows = db()->prepare('SELECT ans.id, ans.question_id FROM answers ans WHERE ans.attempt_id = ?');
            $rows->execute([$attemptId]);
            $upd = db()->prepare('UPDATE answers SET selected_option = ?, answered_at = ? WHERE id = ?');
            foreach ($rows->fetchAll() as $row) {
                $sel = strtoupper(substr((string)($answers[$row['question_id']] ?? ''), 0, 1));
                if (!in_array($sel, ['A', 'B', 'C', 'D'], true)) {
                    continue; // پاسخ خالی همان مقدار قبلی خودکار ذخیره‌شده را حفظ می‌کند
                }
                $upd->execute([$sel, now(), (int)$row['id']]);
            }
        }
        finalize_attempt($attemptId);
        add_event('stage_submit', (int)$s['id'], 'stage=' . $stage['stage_no']);
    }

    redirect(stage_has_keys($stage) ? url('key', ['stage' => $stage['id']]) : url('result'));
}

function page_key()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', 0));
    if (!$stage) redirect(url('dashboard'));
    if ((int)$stage['is_published'] !== 1) { flash('این مرحله در دسترس نیست.', 'warning'); redirect(url('dashboard')); }
    $attempt = attempt_of($s['id'], $stage['id']);
    if (!$attempt || $attempt['status'] !== 'submitted') {
        flash('کارت کلید پس از ثبت نهایی مرحله در دسترس است.', 'info');
        redirect(url('dashboard'));
    }

    $keys = key_state($s, $stage);
    $next = next_stage($stage);
    $nextUnlock = $next ? unlock_row($s['id'], $next['id']) : null;

    layout_head('کارت کلید', 'dashboard', 'page-keycard');
    ?>
    <div class="page-head center">
      <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?> · تکمیل شد</span>
      <h1>کارت کلید شما</h1>
      <p class="lead">امتیاز این مرحله: <b><?= num($attempt['score'], 2) ?></b> از <?= num($stage['weight']) ?></p>
    </div>

    <div class="keycard keycard-blank">
      <div class="keycard-top">
        <span class="keycard-brand">کلید مرحله <?= $next ? fa($next['stage_no']) : 'بعد' ?></span>
        <span class="keycard-holder"><?= e($s['full_name']) ?></span>
      </div>

      <?php if ($keys['count'] === 0): ?>
        <div class="empty">این مرحله پرسش کلیدی ندارد و کلیدی برای مرحله بعد صادر نمی‌شود.</div>
      <?php else: ?>
        <div class="kc-intro">
          <h2>این کارت چیست و چطور پر می‌شود؟</h2>
          <p>
            این کارت، <b>کلیدِ قفل مرحله <?= $next ? fa($next['stage_no']) : 'بعد' ?></b> است:
            با وارد کردن درست کد، مرحله بعد برای شما باز می‌شود.
          </p>
          <ol class="kc-steps">
            <li>به صفحه <a href="<?= e(url('review', ['stage' => $stage['id']])) ?>">مرور پاسخ‌ها</a> بروید؛ کنار پرسش‌های برچسب‌دار «کلیدی»، رقم کلید نوشته شده است.</li>
            <li>رقم هر پرسش کلیدی را در <b>خانه هم‌شماره‌اش</b> بنویسید: رقم پرسش کلیدی ۱ در «خانه ۱»، رقم پرسش کلیدی ۲ در «خانه ۲» و به همین ترتیب — <b>از چپ به راست</b>.</li>
            <li>«رقم کنترل» در <b>ابتدای (چپ‌ترین خانه) کارت</b> نوشته شده است؛ جای آن را پر نکنید.</li>
          </ol>
        </div>

        <div class="slot-row big kc-slots" id="keyCard" data-check="<?= $keys['check'] !== null ? (int)$keys['check'] : '' ?>" data-code="<?= $keys['complete'] ? e($keys['code']) : '' ?>" dir="ltr">
          <?php if ($keys['check'] !== null): ?>
            <label class="slot-input slot-check">
              <span class="slot-digit kc-check-digit"><?= fa($keys['check']) ?></span>
              <span class="slot-tag">رقم کنترل</span>
            </label>
          <?php endif; ?>
          <?php foreach ($keys['slots'] as $slot): ?>
            <label class="slot-input">
              <input type="text" inputmode="numeric" autocomplete="off" maxlength="1"
                     aria-label="رقم خانه <?= fa($slot['index']) ?>" data-digit>
              <span class="slot-tag">خانه <?= fa($slot['index']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="kc-status" id="kcStatus">ارقامی را که از مرور پاسخ‌ها برداشته‌اید، از چپ به راست در خانه‌ها بنویسید.</div>

        <div class="kc-assemble">
          <span>کد نهایی (همانطور که میبینید، از چپ به راست)</span>
          <b class="kc-code" id="kcCode"><?= str_repeat('•', max(1, (int)$keys['length'])) ?></b>
          <button class="btn btn-sm btn-ghost" type="button" id="kcCopy" disabled>کپی کد</button>
        </div>

        <?php if ($keys['complete']): ?>
          <div class="kc-actions">
            <?php if ($next): ?>
              <?php if ($nextUnlock && $nextUnlock['solved_at']): ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url('start', ['stage' => $next['id']])) ?>">مرحله <?= fa($next['stage_no']) ?> باز است · ورود</a>
              <?php else: ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url('unlock', ['stage' => $next['id']])) ?>">رفتن به قفل مرحله <?= fa($next['stage_no']) ?></a>
              <?php endif; ?>
            <?php else: ?>
              <a class="btn btn-primary btn-lg" href="<?= e(url('result')) ?>">مشاهده کارنامه نهایی</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?= e(url('review', ['stage' => $stage['id']])) ?>">مرور پاسخ‌ها و ارقام</a>
          </div>
        <?php else: ?>
          <div class="missing-box">
            <h3><?= fa($keys['missing']) ?> خانه هنوز خالی است</h3>
            <p class="muted">
              به پرسش‌هایی که پاسخ درست نداده‌اید، رقم کلیدشان مخفی است.
              می‌توانید هر رقم را در ازای پرداخت <b><?= num(KEY_REVEAL_COST) ?></b> امتیاز ببینید
              (هر رقم <?= num(KEY_REVEAL_COST) ?> امتیاز از امتیاز کل کسر می‌شود). رقم دریافت‌شده در صفحه مرور پاسخ‌ها هم نمایش داده می‌شود.
            </p>
            <div class="reveal-list">
              <?php foreach ($keys['slots'] as $slot): ?>
                <?php if ($slot['digit'] === null): ?>
                  <form method="post" action="<?= e(url('reveal')) ?>" data-confirm="با این کار رقم خانه <?= fa($slot['index']) ?> آشکار می‌شود و <?= num(KEY_REVEAL_COST) ?> امتیاز از امتیاز کل شما کسر می‌شود. ادامه می‌دهید؟">
                    <?= csrf_input() ?>
                    <input type="hidden" name="stage" value="<?= (int)$stage['id'] ?>">
                    <input type="hidden" name="position" value="<?= (int)$slot['position'] ?>">
                    <button class="btn btn-sm btn-gold" type="submit">نمایش رقم خانه <?= fa($slot['index']) ?> (کسر <?= num(KEY_REVEAL_COST) ?> امتیاز)</button>
                  </form>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('review', ['stage' => $stage['id']])) ?>">دیدن ارقام در مرور پاسخ‌ها</a>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <div class="keycard-foot">
        <a href="<?= e(url('review', ['stage' => $stage['id']])) ?>">مرور پاسخ‌ها و توضیح‌ها</a>
        <a href="<?= e(url('dashboard')) ?>">بازگشت به پنل</a>
      </div>
    </div>
    <?php
    layout_foot();
}

function page_reveal()
{
    $s = require_student();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('dashboard'));
    require_csrf();

    $stage = stage_by_id(int_post('stage'));
    $position = int_post('position');
    if (!$stage || $position < 1) redirect(url('dashboard'));

    $attempt = attempt_of($s['id'], $stage['id']);
    if (!$attempt || $attempt['status'] !== 'submitted') {
        flash('ابتدا مرحله را تکمیل کنید.', 'warning');
        redirect(url('dashboard'));
    }

    $state = key_state($s, $stage);
    $target = null;
    foreach ($state['slots'] as $slot) {
        if ((int)$slot['position'] === $position) $target = $slot;
    }
    if (!$target || $target['digit'] !== null) {
        flash('این رقم قبلاً برای شما آشکار شده است.', 'info');
        redirect(url('key', ['stage' => $stage['id']]));
    }

    try {
        db()->prepare('INSERT INTO key_reveals (student_id, source_stage_id, key_position, points, created_at) VALUES (?,?,?,?,?)')
            ->execute([(int)$s['id'], (int)$stage['id'], $position, (float)KEY_REVEAL_COST, now()]);
        add_event('key_reveal', (int)$s['id'], 'stage=' . $stage['stage_no'] . ' pos=' . $position);
        flash('رقم موردنظر آشکار شد. ' . num(KEY_REVEAL_COST) . ' امتیاز از امتیاز کل شما کسر شد.', 'success');
    } catch (Throwable $e) {
        flash('دریافت رقم انجام نشد. دوباره تلاش کنید.', 'error');
    }
    redirect(url('key', ['stage' => $stage['id']]));
}

function page_unlock()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', int_post('stage', 0)));
    if (!$stage) redirect(url('dashboard'));
    if ((int)$stage['is_published'] !== 1) { flash('این مرحله در دسترس نیست.', 'warning'); redirect(url('dashboard')); }

    $attempts = attempts_of($s['id']);
    $unlocks = unlocks_of($s['id']);
    if (stage_is_unlocked($stage, $attempts, $unlocks)) {
        redirect(url('start', ['stage' => $stage['id']]));
    }

    $prev = previous_stage($stage);
    if (!$prev) redirect(url('dashboard'));
    $prevAttempt = $attempts[(int)$prev['id']] ?? null;
    if (!$prevAttempt || $prevAttempt['status'] !== 'submitted') {
        flash('برای باز کردن این مرحله، ابتدا مرحله قبل را تکمیل کنید.', 'warning');
        redirect(url('dashboard'));
    }

    $keys = key_state($s, $prev);
    $unlock = unlock_row($s['id'], $stage['id']);
    $lockedUntil = $unlock && $unlock['locked_until'] && strtotime($unlock['locked_until']) > time()
        ? strtotime($unlock['locked_until']) : 0;
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $code = preg_replace('/\D/', '', latin_digits(post('code')));

        if ($lockedUntil > 0) {
            $error = 'ورود کد موقتاً قفل است. ' . fa(ceil(($lockedUntil - time()) / 60)) . ' دقیقه دیگر تلاش کنید.';
        } elseif (!$keys['complete']) {
            $error = 'کلید شما کامل نیست. ابتدا ارقام قفل‌شده را در کارت کلید تکمیل کنید.';
        } elseif (strlen($code) !== strlen((string)$keys['code'])) {
            $error = 'کد باید ' . fa(strlen((string)$keys['code'])) . ' رقم باشد.';
        } elseif (hash_equals((string)$keys['code'], $code)) {
            unlock_touch($s['id'], $stage['id'], ['solved_at' => now(), 'locked_until' => null, 'tries' => 0]);
            add_event('stage_unlock', (int)$s['id'], 'stage=' . $stage['stage_no']);
            flash('قفل مرحله ' . fa($stage['stage_no']) . ' باز شد.', 'success');
            redirect(url('start', ['stage' => $stage['id']]));
        } else {
            $tries = (int)($unlock['tries'] ?? 0) + 1;
            if ($tries >= MAX_CODE_TRIES) {
                $until = date('Y-m-d H:i:s', time() + CODE_LOCK_MINUTES * 60);
                unlock_touch($s['id'], $stage['id'], ['tries' => 0, 'locked_until' => $until]);
                $lockedUntil = strtotime($until);
                $error = 'کد نادرست است. به دلیل تلاش‌های ناموفق، ورود کد برای ' . fa(CODE_LOCK_MINUTES) . ' دقیقه قفل شد.';
                add_event('unlock_lock', (int)$s['id'], 'stage=' . $stage['stage_no']);
            } else {
                unlock_touch($s['id'], $stage['id'], ['tries' => $tries]);
                $error = 'کد نادرست است. تلاش باقی‌مانده: ' . fa(MAX_CODE_TRIES - $tries);
            }
        }
    }

    $length = max(1, (int)$keys['length']);

    layout_head('باز کردن قفل', 'dashboard', 'page-lock');
    ?>
    <div class="lock-wrap">
      <div class="lock-head">
        <span class="lock-icon" aria-hidden="true"></span>
        <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?></span>
        <h1><?= e($stage['title']) ?></h1>
        <p class="lead">برای ورود، کد ساخته‌شده از کارت کلید مرحله «<?= e($prev['title']) ?>» را وارد کنید.</p>
      </div>

      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

      <?php if (!$keys['complete']): ?>
        <div class="card">
          <h3>کلید شما کامل نیست</h3>
          <p class="muted"><?= fa($keys['missing']) ?> رقم از کلید مرحله قبل قفل است. برای تکمیل کلید به کارت کلید برگردید.</p>
          <a class="btn btn-primary" href="<?= e(url('key', ['stage' => $prev['id']])) ?>">رفتن به کارت کلید</a>
        </div>
      <?php else: ?>
        <form method="post" action="<?= e(url('unlock', ['stage' => $stage['id']])) ?>" id="lockForm" data-length="<?= $length ?>" data-server-code="<?= $keys['complete'] ? e($keys['code']) : '' ?>">
          <?= csrf_input() ?>
          <input type="hidden" name="code" id="codeInput" value="">
          <label class="code-paste-label">کد را وارد یا پیست کنید:
            <input type="text" id="codePaste" inputmode="numeric" autocomplete="off" dir="ltr" maxlength="<?= (int)$length ?>" placeholder="کد <?= fa($length) ?> رقمی">
          </label>
          <?php if ($keys['complete']): ?>
            <button type="button" class="btn btn-sm btn-ghost btn-autofill" id="codeAutofill">پر کردن خودکار کد از کارت کلید</button>
          <?php endif; ?>
          <div class="code-boxes" id="codeBoxes" dir="ltr">
            <?php for ($i = 0; $i < $length; $i++): ?><span class="code-box"></span><?php endfor; ?>
          </div>

          <div class="keypad" id="keypad">
            <?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d): ?>
              <button type="button" class="keypad-key" data-key="<?= $d ?>"><?= fa($d) ?></button>
            <?php endforeach; ?>
            <button type="button" class="keypad-key keypad-del" data-action="del">پاک</button>
            <button type="button" class="keypad-key" data-key="0"><?= fa(0) ?></button>
            <button type="submit" class="keypad-key keypad-ok" <?= $lockedUntil > time() ? 'disabled' : '' ?>>تأیید</button>
          </div>

          <?php if ($lockedUntil > time()): ?>
            <div class="flash flash-warning">ورود کد تا <?= fa(date('H:i', $lockedUntil)) ?> قفل است.</div>
          <?php else: ?>
            <p class="muted small center">کد را از چپ به راست وارد کنید (رقم کنترل در ابتدا، همان‌طور که روی کارت کلید نوشته شده است).</p>
          <?php endif; ?>
        </form>
      <?php endif; ?>

      <div class="lock-help">
        <a href="<?= e(url('key', ['stage' => $prev['id']])) ?>">مشاهده کارت کلید</a>
        <a href="<?= e(url('dashboard')) ?>">بازگشت به پنل</a>
      </div>
    </div>
    <?php
    layout_foot();
}

function page_review()
{
    $s = require_student();
    $stage = stage_by_id((int)get('stage', 0));
    if (!$stage) redirect(url('dashboard'));
    if ((int)$stage['is_published'] !== 1) { flash('این مرحله در دسترس نیست.', 'warning'); redirect(url('dashboard')); }
    $attempt = attempt_of($s['id'], $stage['id']);
    if (!$attempt || $attempt['status'] !== 'submitted') {
        flash('کارنامه هر مرحله پس از ثبت نهایی در دسترس است.', 'info');
        redirect(url('dashboard'));
    }
    $questions = stage_questions((int)$attempt['id']);
    $keyState = stage_has_keys($stage) ? key_state($s, $stage) : ['slots' => [], 'code' => null, 'complete' => false];
    $keyMap = [];
    // نگاشت بر اساس question_id تا با سوالات کلیدی تخصیصیافته به این هنرجو هماهنگ باشد
    foreach ($keyState['slots'] as $slot) {
        $keyMap[(int)$slot['question_id']] = $slot;
    }
    $showCorrect = can_show_correct_answers((int)$stage['id']);

    layout_head('کارنامه مرحله', 'dashboard');
    ?>
    <div class="page-head">
      <span class="eyebrow">مرحله <?= fa($stage['stage_no']) ?></span>
      <h1>کارنامه و مرور پاسخ‌ها</h1>
      <p class="lead">
        امتیاز: <b><?= num($attempt['score'], 2) ?></b> از <?= num($stage['weight']) ?> ·
        پاسخ درست: <b><?= fa($attempt['raw_correct']) ?></b> از <b><?= fa($attempt['raw_total']) ?></b> ·
        زمان: <?= fa(gmdate('i:s', (int)$attempt['duration_sec'])) ?>
      </p>
      <?php if (!$showCorrect): ?>
        <div class="flash flash-info">نمایش پاسخ‌های صحیح برای این آزمون توسط مدیر غیرفعال شده است؛ وضعیت پاسخ شما نمایش داده می‌شود.</div>
      <?php endif; ?>
    </div>

    <?php if ($keyMap): ?>
      <div class="review-keyhint">
        <span class="rk-badge">کلید</span>
        <div class="review-key-summary">
          <?php if ($keyState['complete']): ?>
            <p>کد مرحله بعد شما (<b>رقم کنترل در ابتدا</b>):</p>
            <code class="review-full-code" dir="ltr"><?= e($keyState['code']) ?></code>
            <p class="muted small">همین کد را در صفحه کارت کلید یا قفل مرحله بعد وارد کنید. ارقام به ترتیب خانهها (چپ به راست):</p>
            <div class="review-digit-list" dir="ltr">
              <?php if ($keyState['check'] !== null): ?><span class="rd-check">رقم کنترل: <?= fa($keyState['check']) ?></span><?php endif; ?>
              <?php foreach ($keyState['slots'] as $slot): ?>
                <span class="rd-slot">خانه <?= fa($slot['index']) ?>: <?= $slot['digit'] !== null ? fa($slot['digit']) : 'قفل' ?></span>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p>ارقام کارت کلید مرحله بعد کنار پرسشهای «کلیدی» آمدهاند. <?= fa($keyState['missing'] ?? 0) ?> رقم هنوز قفل است.</p>
          <?php endif; ?>
          <a class="btn btn-sm btn-ghost" href="<?= e(url('key', ['stage' => $stage['id']])) ?>">رفتن به کارت کلید</a>
        </div>
      </div>
    <?php endif; ?>

    <div class="review-list">
      <?php foreach ($questions as $i => $q):
          $choices = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
          $selected = (string)$q['selected_option'];
          $correct = strtoupper((string)$q['correct_option']);
          $isCorrect = $selected !== '' && strtoupper($selected) === $correct;
          ?>
        <article class="qcard review-card <?= $isCorrect ? 'is-correct' : 'is-wrong' ?>">
          <div class="qmeta">
            <span class="qnum">پرسش <?= fa($i + 1) ?></span>
            <span class="qtopic"><?= e($q['topic']) ?></span>
            <?php if ((int)$q['is_key'] === 1): ?><span class="key-mark">کلیدی</span><?php endif; ?>
            <?php if ((int)$q['is_iq'] === 1): ?><span class="iq-mark">هوش</span><?php endif; ?>
            <?php if ($showCorrect): ?><span class="result-pill <?= $isCorrect ? 'ok' : 'no' ?>"><?= $isCorrect ? 'درست' : ($selected === '' ? 'بی‌پاسخ' : 'نادرست') ?></span><?php endif; ?>
          </div>
          <?php if (isset($keyMap[(int)$q['id']])): $kslot = $keyMap[(int)$q['id']]; ?>
            <div class="key-digit <?= $kslot['digit'] !== null ? 'is-open' : 'is-locked' ?>">
              <span class="kd-house">رقم کارت کلید · خانه <?= fa($kslot['index']) ?></span>
              <?php if ($kslot['digit'] !== null): ?>
                <b class="kd-digit"><?= fa($kslot['digit']) ?></b>
                <span class="kd-src"><?= ($kslot['revealed'] ?? false) ? 'خریداری‌شده با امتیاز' : 'به‌دست‌آمده از پاسخ درست' ?></span>
              <?php else: ?>
                <span class="kd-locked">این رقم هنوز قفل است</span>
                <a class="kd-link" href="<?= e(url('key', ['stage' => $stage['id']])) ?>">خرید رقم از کارت کلید</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <div class="qtext rich"><?= rich($q['question_text']) ?></div>
          <div class="review-options">
            <?php foreach ($choices as $letter => $text): ?>
              <?php
                $isAnswer = $showCorrect && $letter === $correct;
                $isPickedWrong = $showCorrect && $letter === $selected && $letter !== $correct;
                $isPicked = !$showCorrect && $letter === $selected;
              ?>
              <div class="review-opt <?= $isAnswer ? 'is-answer' : '' ?> <?= $isPickedWrong ? 'is-picked-wrong' : '' ?> <?= $isPicked ? 'is-picked' : '' ?>">
                <span class="opt-letter"><?= $letter ?></span>
                <span><?= e($text) ?></span>
                <?php if ($isAnswer): ?><em>پاسخ درست</em><?php endif; ?>
                <?php if ($isPickedWrong): ?><em>انتخاب شما</em><?php endif; ?>
                <?php if ($isPicked): ?><em>انتخاب شما</em><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if ($showCorrect && $q['explanation']): ?>
            <div class="explain"><b>توضیح:</b> <span class="rich"><?= rich($q['explanation']) ?></span></div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="actions mt">
      <a class="btn btn-ghost" href="<?= e(url('dashboard')) ?>">بازگشت به پنل</a>
      <?php if (stage_has_keys($stage)): ?><a class="btn btn-primary" href="<?= e(url('key', ['stage' => $stage['id']])) ?>">کارت کلید</a><?php endif; ?>
    </div>
    <?php
    layout_foot();
}

function page_result()
{
    $s = require_student();
    $summary = student_summary((int)$s['id']);
    if ($summary['stages'] === 0) {
        flash('هنوز مرحله‌ای را تکمیل نکرده‌اید.', 'info');
        redirect(url('dashboard'));
    }
    $attempts = attempts_of($s['id']);
    $published = stages(true);
    $rank = student_rank((int)$s['id']);
    $gradeRank = student_rank((int)$s['id'], ['grade' => (int)$s['grade']]);
    $provinceRank = student_rank((int)$s['id'], ['province' => $s['province']]);
    $progress = published_progress((int)$s['id']);
    $percent = student_percent_score((int)$s['id']);
    $certOk = student_qualifies_for_certificate((int)$s['id']);

    layout_head('کارنامه نهایی', 'dashboard', 'page-result');
    ?>
    <div class="page-head center">
      <span class="eyebrow">کارنامه</span>
      <h1>نتیجه شما تا این لحظه</h1>
      <p class="lead"><?= e($s['full_name']) ?> · پایه <?= fa($s['grade']) ?> · <?= e($s['province']) ?></p>
    </div>

    <div class="score-hero">
      <div class="score-big"><?= num($summary['total'], 2) ?><small>امتیاز کل (<?= num($percent, 1) ?>٪)</small></div>
      <div class="score-side">
        <div><span>رتبه کشوری</span><b><?= $rank ? fa($rank) : '—' ?></b></div>
        <div><span>رتبه در پایه</span><b><?= $gradeRank ? fa($gradeRank) : '—' ?></b></div>
        <div><span>رتبه در استان</span><b><?= $provinceRank ? fa($provinceRank) : '—' ?></b></div>
        <div><span>کسر ارقام خریداری‌شده</span><b><?= num($summary['penalty'], 2) ?></b></div>
      </div>
    </div>

    <?php if ($progress['all_done'] && !$certOk): ?>
      <div class="flash flash-warning">برای دریافت گواهی الکترونیکی حداقل <?= fa((int)cert_min_percent()) ?>٪ امتیاز لازم است. درصد فعلی شما <?= num($percent, 1) ?>٪ است.</div>
    <?php endif; ?>

    <div class="card table-card">
      <h2>جزئیات مراحل</h2>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>مرحله</th><th>وضعیت</th><th>پاسخ درست</th><th>زمان</th><th>امتیاز</th><th>سهم</th></tr></thead>
          <tbody>
          <?php foreach ($published as $stage):
              $att = $attempts[(int)$stage['id']] ?? null;
              ?>
            <tr>
              <td><b><?= e($stage['title']) ?></b></td>
              <td>
                <?php if (!$att): ?><span class="badge">شرکت نکرده</span>
                <?php elseif ($att['status'] === 'submitted'): ?><span class="badge badge-success">ثبت‌شده</span>
                <?php else: ?><span class="badge badge-warning">در جریان</span><?php endif; ?>
              </td>
              <td><?= $att && $att['status'] === 'submitted' ? fa($att['raw_correct']) . ' از ' . fa($att['raw_total']) : '—' ?></td>
              <td><?= $att && $att['status'] === 'submitted' ? fa(gmdate('i:s', (int)$att['duration_sec'])) : '—' ?></td>
              <td><b><?= $att && $att['status'] === 'submitted' ? num($att['score'], 2) : '۰' ?></b></td>
              <td class="muted"><?= num($stage['weight']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="actions center-actions">
      <?php if ($progress['all_done'] && $certOk): ?>
        <a class="btn btn-primary" href="<?= e(url('certificate')) ?>">دریافت گواهی الکترونیکی</a>
      <?php elseif ($progress['all_done']): ?>
        <span class="btn btn-ghost" aria-disabled="true">گواهی در دسترس نیست (کمتر از <?= fa((int)cert_min_percent()) ?>٪)</span>
      <?php else: ?>
        <a class="btn btn-primary" href="<?= e(url('dashboard')) ?>">ادامه مراحل</a>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?= e(url('leaderboard')) ?>">جدول رتبه‌بندی</a>
    </div>
    <?php
    layout_foot();
}

function page_certificate()
{
    $s = require_student();
    $progress = published_progress((int)$s['id']);
    if (!$progress['all_done']) {
        flash('گواهی پس از تکمیل همه مراحل صادر می‌شود.', 'info');
        redirect(url('dashboard'));
    }
    if (!student_qualifies_for_certificate((int)$s['id'])) {
        flash('برای دریافت گواهی حداقل ' . fa((int)cert_min_percent()) . '٪ امتیاز لازم است.', 'warning');
        redirect(url('result'));
    }
    $summary = student_summary((int)$s['id']);
    $rank = student_rank((int)$s['id']);
    $code = certificate_code($s);
    /* گواهی abطالشده توسط دبیرخانه قابل صدور مجدد نیست */
    $rev = db()->prepare('SELECT revoked_at FROM issued_certificates WHERE student_id = ?');
    $rev->execute([(int)$s['id']]);
    $revRow = $rev->fetch();
    if ($revRow && !empty($revRow['revoked_at'])) {
        flash('گواهی شما توسط دبیرخانه ابطال شده است.', 'error');
        redirect(url('dashboard'));
    }
    $percent = student_percent_score((int)$s['id']);
    /* ثبت صدور گواهی با ذخیره امتیاز و رتبه (برای استعلام و ابطال) */
    db()->prepare("INSERT INTO issued_certificates (student_id, code, score_snapshot, rank_snapshot, issued_at)
                   VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE code=VALUES(code),
                   score_snapshot=VALUES(score_snapshot), rank_snapshot=VALUES(rank_snapshot)")
        ->execute([(int)$s['id'], $code, (float)$summary['total'], $rank]);
    $logo = site_logo_url();
    $stamp = cert_asset_url('cert_stamp_path');
    $sign = cert_asset_url('cert_signature_path');
    // متن بدنه حاوی تگ‌های مجاز HTML است؛ فقط مقادیر جابه‌جاشده escape می‌شوند.
    $bodyHtml = strtr(nl2br(rich(cert_text('body'))), [
        '{name}'     => e($s['full_name']),
        '{grade}'    => fa($s['grade']),
        '{school}'   => e($s['school_name']),
        '{province}' => e($s['province']),
        '{stages}'   => fa(count(stages(true))),
        '{score}'    => num($summary['total'], 2),
        '{percent}'  => num($percent, 1),
    ]);

    layout_head('گواهی الکترونیکی', 'dashboard', 'page-certificate');
    ?>
    <div class="cert-actions no-print">
      <a class="btn btn-ghost" href="<?= e(url('result')) ?>">بازگشت به کارنامه</a>
      <button id="cert-print" class="btn btn-primary" type="button">چاپ / ذخیره PDF</button>
    </div>

    <div class="certificate ms-cert" id="certificate">
      <div class="cert-frame">
        <header class="cert-head ms-cert-head">
          <div class="cert-brand">
            <span class="cert-mark"><img src="<?= e($logo) ?>" alt="لوگو" class="cert-logo"></span>
            <div>
              <b><?= e(cert_text('brand')) ?></b>
              <small><?= e(cert_text('brand_sub')) ?></small>
            </div>
          </div>
          <div class="cert-meta-top">
            <span class="cert-chip"><?= e(cert_text('chip')) ?></span>
            <span class="cert-date-top"><?= jdate(now()) ?></span>
          </div>
        </header>

        <div class="cert-hero">
          <span class="cert-kicker"><?= e(cert_text('kicker')) ?></span>
          <h1><?= e(cert_text('title')) ?></h1>
          <p class="cert-lead"><?= e(cert_text('lead')) ?></p>
          <div class="cert-name"><?= e($s['full_name']) ?></div>
          <p class="cert-text"><?= $bodyHtml ?></p>
        </div>

        <div class="cert-stats ms-cert-stats">
          <div class="cert-stat"><span><?= e(cert_text('stat_score')) ?></span><b><?= num($summary['total'], 2) ?></b><small><?= num($percent, 1) ?>٪</small></div>
          <div class="cert-stat"><span><?= e(cert_text('stat_rank')) ?></span><b><?= $rank ? fa($rank) : '—' ?></b><small>رتبه کشوری</small></div>
          <div class="cert-stat"><span><?= e(cert_text('stat_date')) ?></span><b><?= jdate(now()) ?></b><small>تاریخ صدور</small></div>
        </div>

        <footer class="cert-foot ms-cert-foot">
          <div class="cert-code">
            <span><?= e(cert_text('code_label')) ?></span>
            <b dir="ltr"><?= e($code) ?></b>
          </div>
          <div class="cert-stamp-sign">
            <div class="cert-stamp-box">
              <span>مهر</span>
              <?php if ($stamp): ?><img src="<?= e($stamp) ?>" alt="مهر" class="cert-stamp-img"><?php else: ?><div class="cert-placeholder">محل مهر</div><?php endif; ?>
            </div>
            <div class="cert-sign-box">
              <span>امضا</span>
              <?php if ($sign): ?><img src="<?= e($sign) ?>" alt="امضا" class="cert-sign-img"><?php else: ?><div class="cert-placeholder">محل امضا</div><?php endif; ?>
              <b><?= e(cert_text('sign_dept')) ?></b>
              <small><?= e(cert_text('brand')) ?></small>
            </div>
          </div>
        </footer>
        <div class="cert-note-bottom"><?= e(cert_text('sign_note')) ?></div>
      </div>
    </div>
    <?php
    layout_foot();
}

/* ------------------------------------------------------------------ *
 *  پروفایل هنرجو
 * ------------------------------------------------------------------ */

function profile_otp_send(array $s)
{
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $st = db()->prepare("SELECT COUNT(*) AS c FROM otp_codes WHERE student_id = ? AND purpose = 'mobile_change' AND created_at > ?");
    $st->execute([(int)$s['id'], $since]);
    if ((int)$st->fetch()['c'] >= OTP_MAX_PER_15MIN) return false;

    $code = (string)random_int(100000, 999999);
    $hash = hash_hmac('sha256', $code, APP_KEY);
    $expires = date('Y-m-d H:i:s', time() + OTP_TTL_MINUTES * 60);
    db()->prepare("INSERT INTO otp_codes (student_id, purpose, code_hash, expires_at, attempts, ip, created_at) VALUES (?, 'mobile_change', ?, ?, 0, ?, ?)")
        ->execute([(int)$s['id'], $hash, $expires, client_ip(), now()]);

    if (APP_ENV !== 'demo') {
        otp_deliver((int)$s['id'], $s['mobile'], $code, 'change_mobile');
    }

    $_SESSION['profile_otp_sent_at'] = time();
    $_SESSION['profile_demo_otp'] = otp_display_allowed() ? $code : null;
    add_event('otp_sent', (int)$s['id'], 'mobile_change / ' . APP_ENV);
    return true;
}

function profile_mask_mobile($mobile)
{
    $m = (string)$mobile;
    if (mb_strlen($m) < 8) return $m;
    return substr($m, 0, 4) . '***' . substr($m, -4);
}

function page_profile()
{
    $s = require_student();
    $errors = [];
    $oldName = [
        'first_name' => (string)$s['first_name'],
        'last_name'  => (string)$s['last_name'],
    ];
    $pending = !empty($_SESSION['mobile_change_new']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $action = (string)post('action');

        /* --- ویرایش نام و نام خانوادگی --- */
        if ($action === 'update_name') {
            $oldName['first_name'] = preg_replace('/\s+/u', ' ', trim((string)post('first_name')));
            $oldName['last_name'] = preg_replace('/\s+/u', ' ', trim((string)post('last_name')));
            if (mb_strlen($oldName['first_name']) < 2 || mb_strlen($oldName['first_name']) > 80) {
                $errors[] = 'نام را کامل وارد کنید (حداقل ۲ و حداکثر ۸۰ نویسه).';
            }
            if (mb_strlen($oldName['last_name']) < 2 || mb_strlen($oldName['last_name']) > 90) {
                $errors[] = 'نام خانوادگی را کامل وارد کنید (حداقل ۲ و حداکثر ۹۰ نویسه).';
            }
            if (!$errors) {
                $full = trim($oldName['first_name'] . ' ' . $oldName['last_name']);
                db()->prepare('UPDATE students SET first_name = ?, last_name = ?, full_name = ? WHERE id = ?')
                    ->execute([$oldName['first_name'], $oldName['last_name'], $full, (int)$s['id']]);
                add_event('profile_name', (int)$s['id']);
                flash('نام شما با موفقیت به‌روزرسانی شد.', 'success');
                redirect(url('profile'));
            }
        }

        /* --- درخواست تغییر شماره همراه --- */
        if ($action === 'mobile_request') {
            $new = preg_replace('/\D/', '', (string)post('new_mobile'));
            if (!valid_mobile($new)) {
                flash('شماره جدید معتبر نیست؛ شماره باید با ۰۹ شروع شود و ۱۱ رقم باشد.', 'error');
            } elseif ($new === (string)$s['mobile']) {
                flash('این شماره همان شماره فعلی شماست.', 'warning');
            } elseif (time() - (int)($_SESSION['profile_otp_sent_at'] ?? 0) < 60) {
                flash('برای ارسال دوباره کد، یک دقیقه صبر کنید.', 'warning');
            } else {
                if (profile_otp_send($s)) {
                    $_SESSION['mobile_change_new'] = $new;
                    flash('کد تأیید به شماره فعلی شما (' . "\u{2066}" . profile_mask_mobile($s['mobile']) . "\u{2069}" . ') ارسال شد.', 'success');
                } else {
                    flash('تعداد درخواست کد زیاد است؛ چند دقیقه بعد دوباره تلاش کنید.', 'error');
                }
            }
            redirect(url('profile'));
        }

        /* --- ارسال دوباره کد --- */
        if ($action === 'mobile_resend') {
            if (!$pending) redirect(url('profile'));
            if (time() - (int)($_SESSION['profile_otp_sent_at'] ?? 0) < 60) {
                flash('برای ارسال دوباره کد، یک دقیقه صبر کنید.', 'warning');
            } elseif (profile_otp_send($s)) {
                flash('کد جدید ارسال شد.', 'success');
            } else {
                flash('تعداد درخواست کد زیاد است؛ چند دقیقه بعد دوباره تلاش کنید.', 'error');
            }
            redirect(url('profile'));
        }

        /* --- انصراف از تغییر شماره --- */
        if ($action === 'mobile_cancel') {
            if ($pending) {
                db()->prepare("UPDATE otp_codes SET used_at = ? WHERE student_id = ? AND purpose = 'mobile_change' AND used_at IS NULL")
                    ->execute([now(), (int)$s['id']]);
                unset($_SESSION['mobile_change_new'], $_SESSION['profile_demo_otp']);
                flash('تغییر شماره لغو شد.', 'info');
            }
            redirect(url('profile'));
        }

        /* --- تأیید کد و ثبت شماره جدید --- */
        if ($action === 'mobile_confirm') {
            if (!$pending) redirect(url('profile'));
            $code = preg_replace('/\D/', '', (string)post('otp'));
            $q = db()->prepare("SELECT * FROM otp_codes WHERE student_id = ? AND purpose = 'mobile_change' AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1");
            $q->execute([(int)$s['id'], now()]);
            $otp = $q->fetch();

            if (!$otp) {
                flash('کد معتبری موجود نیست؛ کد جدید دریافت کنید.', 'error');
            } elseif ((int)$otp['attempts'] >= 5) {
                db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now(), (int)$otp['id']]);
                flash('تعداد تلاش‌های ناموفق زیاد بود. تغییر شماره را از ابتدا شروع کنید.', 'error');
            } elseif (!hash_equals((string)$otp['code_hash'], hash_hmac('sha256', $code, APP_KEY))) {
                db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otp['id']]);
                $left = 5 - ((int)$otp['attempts'] + 1);
                flash('کد واردشده درست نیست. ' . ($left > 0 ? 'تلاش باقی‌مانده: ' . fa($left) : 'کد باطل شد.'), 'error');
            } else {
                $new = (string)$_SESSION['mobile_change_new'];
                db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now(), (int)$otp['id']]);
                db()->prepare('UPDATE students SET mobile = ? WHERE id = ?')->execute([$new, (int)$s['id']]);
                add_event('mobile_changed', (int)$s['id'], $s['mobile'] . ' → ' . $new);
                unset($_SESSION['mobile_change_new'], $_SESSION['profile_demo_otp']);
                flash('شماره همراه شما با موفقیت تغییر کرد.', 'success');
            }
            redirect(url('profile'));
        }

        redirect(url('profile'));
    }

    /* رفرش اطلاعات پس از تغییرات */
    $st = db()->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([(int)$s['id']]);
    $s = $st->fetch();

    $display = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
    if ($display === '') $display = $s['full_name'];
    $initials = mb_substr(($s['first_name'] ?? '') !== '' ? $s['first_name'] : $s['full_name'], 0, 1);
    if (($s['last_name'] ?? '') !== '') $initials .= mb_substr($s['last_name'], 0, 1);
    $gradeLabels = [10 => 'دهم', 11 => 'یازدهم', 12 => 'دوازدهم'];

    layout_head('پروفایل هنرجو', 'dashboard', 'page-profile');
    ?>
    <div class="profile-wrap">
      <div class="profile-hero">
        <span class="profile-avatar"><?= e($initials) ?></span>
        <div class="profile-hero-info">
          <span class="eyebrow">پروفایل هنرجو</span>
          <h1><?= e($display) ?></h1>
          <p class="muted">کد ملی <b><?= fa($s['national_code']) ?></b> · عضویت از <?= jdate($s['created_at']) ?></p>
        </div>
        <span class="profile-badge"><?= isset($gradeLabels[(int)$s['grade']]) ? e($gradeLabels[(int)$s['grade']]) : 'پایه ' . fa($s['grade']) ?></span>
      </div>

      <div class="profile-grid">
        <div class="card profile-card">
          <h2>مشخصات آموزشی</h2>
          <div class="profile-rows">
            <div class="profile-row"><span>استان</span><b><?= e($s['province']) ?></b></div>
            <div class="profile-row"><span>ناحیه / منطقه</span><b><?= e($s['district']) ?></b></div>
            <div class="profile-row"><span>هنرستان</span><b><?= e($s['school_name']) ?></b></div>
            <div class="profile-row"><span>پایه تحصیلی</span><b><?= isset($gradeLabels[(int)$s['grade']]) ? e($gradeLabels[(int)$s['grade']]) : 'پایه ' . fa($s['grade']) ?></b></div>
          </div>
          <p class="muted small">این موارد بر اساس مدارک ثبت‌نام است؛ برای اصلاح با دبیرخانه مسابقه تماس بگیرید.</p>
        </div>

        <div class="card profile-card">
          <h2>نام و نام خانوادگی</h2>
          <p class="muted small">نام روی گواهی از همین موارد ساخته می‌شود؛ پس از تغییر، در کارنامه و گواهی‌های بعدی اعمال می‌شود.</p>
          <?php if ($errors): ?>
            <div class="flash flash-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
          <?php endif; ?>
          <form method="post" action="<?= e(url('profile')) ?>" class="profile-name-form">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="update_name">
            <label>نام
              <input type="text" name="first_name" value="<?= e($oldName['first_name']) ?>" maxlength="80" required>
            </label>
            <label>نام خانوادگی
              <input type="text" name="last_name" value="<?= e($oldName['last_name']) ?>" maxlength="90" required>
            </label>
            <button class="btn btn-primary" type="submit">ذخیره تغییرات</button>
          </form>
        </div>
      </div>

      <div class="card profile-card profile-mobile">
        <h2>شماره همراه</h2>
        <p class="muted">شماره فعلی: <b class="code-inline" dir="ltr"><?= e(profile_mask_mobile($s['mobile'])) ?></b> — کد ورود و اطلاع‌رسانی مسابقه به همین شماره ارسال می‌شود.</p>

        <?php if ($pending): ?>
          <div class="mobile-pending">
            <h3>تغییر شماره در انتظار تأیید</h3>
            <p class="muted">شماره جدید شما <b class="code-inline" dir="ltr"><?= e(profile_mask_mobile((string)$_SESSION['mobile_change_new'])) ?></b> است.
              برای امنیت حساب، کد تأیید به <b>شماره فعلی</b> شما ارسال شده است؛ کد را در کادر زیر وارد کنید.
              اعتبار کد <?= fa(OTP_TTL_MINUTES) ?> دقیقه است.</p>
            <?php if (otp_display_allowed() && !empty($_SESSION['profile_demo_otp'])): ?>
              <div class="flash flash-info">حالت آزمایشی: کد تأیید شما <b class="code-inline"><?= e($_SESSION['profile_demo_otp']) ?></b> است.</div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('profile')) ?>" class="profile-otp-form">
              <?= csrf_input() ?>
              <input type="hidden" name="action" value="mobile_confirm">
              <label>کد تأیید
                <input class="otp-input" type="text" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
              </label>
              <button class="btn btn-primary" type="submit">تأیید و تغییر شماره</button>
            </form>
            <div class="profile-otp-side">
              <form method="post" action="<?= e(url('profile')) ?>">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="mobile_resend">
                <button class="btn btn-ghost btn-sm" type="submit">ارسال دوباره کد</button>
              </form>
              <form method="post" action="<?= e(url('profile')) ?>">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="mobile_cancel">
                <button class="btn btn-ghost btn-sm" type="submit">انصراف از تغییر شماره</button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <form method="post" action="<?= e(url('profile')) ?>" class="profile-mobile-form">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="mobile_request">
            <label>شماره جدید
              <input type="tel" name="new_mobile" inputmode="numeric" maxlength="11" placeholder="09xxxxxxxxx" dir="ltr" required>
            </label>
            <button class="btn btn-primary" type="submit">ارسال کد تأیید</button>
          </form>
          <p class="muted small">کد تأیید به شماره فعلی شما ارسال می‌شود تا کسی جز خودتان نتواند شماره را عوض کند.</p>
        <?php endif; ?>
      </div>
    </div>
    <?php
    layout_foot();
}

function page_event()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) json_out(['ok' => false], 419);
    $s = student();
    if (!$s) json_out(['ok' => false], 401);
    $type = substr((string)post('type'), 0, 20);
    $attemptId = int_post('attempt_id');
    if ($type === 'blur' && $attemptId > 0) {
        $cnt = db()->prepare('SELECT COUNT(*) AS c FROM events WHERE student_id = ? AND type = ? AND meta = ?');
        $cnt->execute([(int)$s['id'], 'blur', (string)$attemptId]);
        if ((int)$cnt->fetch()['c'] < 20) {
            add_event('blur', (int)$s['id'], (string)$attemptId);
        }
    }
    json_out(['ok' => true]);
}
