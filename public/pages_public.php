<?php
/* صفحات عمومی: خانه، راهنما، ثبت‌نام، ورود، رتبه‌بندی، استعلام گواهی */

function page_home()
{
    $s = student();
    $published = stages(true);
    $notice = trim((string)setting('notice', ''));
    $certMin = (int)setting('cert_min_percent', '70');

    layout_head('صفحه اصلی', 'home', 'page-home');
    ?>
    <section class="hero" data-reveal>
      <div class="hero-copy">
        <span class="eyebrow">المپیاد آنلاین حسابداری · سه مرحله · زمان‌دار</span>
        <h1>مسابقه ملی حسابداران جوان<br><em>از یادگیری تا کارنامه و گواهی</em></h1>
        <p class="lead">
          سامانه‌ای برای سنجش مفاهیم، دقت محاسباتی و تحلیل صورت‌های مالی هنرجویان حسابداری.
          در هر نوبت <strong>۱۰ پرسش تصادفی</strong> از بانک هر مرحله دریافت می‌کنید؛ پاسخ‌های درستِ پرسش‌های کلیدی،
          رقم‌های لازم برای گشودن قفل مرحله بعد را می‌سازند.
        </p>
        <div class="actions">
          <?php if ($s): ?>
            <a class="btn btn-primary" href="<?= e(url('dashboard')) ?>">ورود به میز کار</a>
            <a class="btn btn-ghost" href="<?= e(url('leaderboard')) ?>">مشاهده رتبه‌بندی</a>
          <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('register')) ?>">ثبت‌نام هنرجو</a>
            <a class="btn btn-ghost" href="<?= e(url('login')) ?>">ورود با کد یک‌بارمصرف</a>
          <?php endif; ?>
          <a class="btn btn-light" href="<?= e(url('rules')) ?>">راهنما و قوانین</a>
        </div>
        <div class="hero-meta" role="list" aria-label="ویژگی‌ها">
          <span role="listitem">پایه‌های دهم تا دوازدهم</span>
          <span role="listitem">سؤالات تصادفی و منحصربه‌فرد برای هر نفر</span>
          <span role="listitem">کارنامه مرحله‌ای و گواهی با حداقل <?= fa($certMin) ?>٪</span>
        </div>
      </div>
      <div class="hero-art" aria-hidden="true">
        <div class="ledger-card">
          <div class="ledger-head"><span>نمونه تراز آزمایشی</span><span class="ledger-dot"></span></div>
          <div class="ledger-row"><span>صندوق</span><span dir="ltr">۴۸۰</span></div>
          <div class="ledger-row"><span>بانک</span><span dir="ltr">۳۲۰</span></div>
          <div class="ledger-row"><span>سرمایه</span><span dir="ltr">۸۰۰</span></div>
          <div class="ledger-row ledger-total"><span>جمع</span><span dir="ltr">۸۰۰</span></div>
        </div>
        <div class="key-chip">
          <span class="key-chip-label">نمونه کد ورود مرحله بعد</span>
          <span class="key-digits"><i>۴</i><i>۷</i><i>۳</i><i>۹</i><b>۳</b></span>
        </div>
        <div class="hero-ring"></div>
      </div>
    </section>

    <?php if ($notice !== ''): ?>
      <div class="notice" role="status"><?= e($notice) ?></div>
    <?php endif; ?>

    <section class="section" data-reveal>
      <div class="section-head">
        <span class="eyebrow">مسیر رقابت</span>
        <h2>سه مرحله، سه سطح مهارت حسابداری</h2>
        <p>از مفاهیم پایه و ثبت‌ها تا تحلیل، تراز و صورت‌های مالی؛ هر مرحله زمان، وزن امتیاز و پرسش‌های مشخص خود را دارد.</p>
      </div>
      <div class="stage-grid">
        <?php foreach ($published as $stage): ?>
          <article class="stage-tile">
            <span class="stage-no">مرحله <?= fa($stage['stage_no']) ?></span>
            <h3><?= e($stage['title']) ?></h3>
            <p><?= e($stage['subtitle']) ?></p>
            <div class="stage-facts">
              <span><?= fa((int)round($stage['time_limit_sec'] / 60)) ?> دقیقه</span>
              <span>سهم <?= num($stage['weight']) ?> امتیاز</span>
              <span><?= fa($stage['question_count']) ?> پرسش در هر نوبت</span>
            </div>
            <?php if ((int)$stage['stage_no'] > 1): ?>
              <span class="lock-tag">ورود با کد ساخته‌شده از مرحله قبل</span>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
        <?php if (!$published): ?>
          <div class="empty">مراحل مسابقه هنوز منتشر نشده‌اند. پس از انتشار توسط مدیر، در این بخش نمایش داده می‌شوند.</div>
        <?php endif; ?>
      </div>
    </section>

    <section class="section split" data-reveal>
      <div>
        <span class="eyebrow">نحوه پیشرفت</span>
        <h2>کلید مرحله بعد را از پاسخ‌های درست می‌سازید</h2>
        <p class="lead">
          در هر مرحله تعدادی پرسش «کلیدی» وجود دارد. پاسخ درست، رقم مربوطه را آشکار می‌کند و ترتیب ارقام
          به‌همراه رقم کنترل، کد ورود به مرحله بعد را تشکیل می‌دهد. کد هر شرکت‌کننده اختصاصی است.
        </p>
        <ul class="checklist">
          <li>پاسخ درست به پرسش کلیدی: رقم همان خانه آشکار می‌شود.</li>
          <li>رقم کنترل برای جلوگیری از خطای وارد کردن کد محاسبه می‌شود.</li>
          <li>در صورت نیاز، با «کلیدساز» می‌توانید هر رقم قفل‌شده را در برابر کسر امتیاز دریافت کنید.</li>
          <li>زمان هر مرحله محدود است و پاسخ‌ها به‌صورت خودکار ذخیره می‌شوند.</li>
        </ul>
      </div>
      <div class="mini-steps" aria-label="گام‌های شرکت">
        <div class="mini-step"><b>۱</b><div><strong>ثبت‌نام و ورود امن</strong><span>ثبت اطلاعات تحصیلی و ورود با رمز یک‌بارمصرف.</span></div></div>
        <div class="mini-step"><b>۲</b><div><strong>شرکت در مرحله</strong><span>پاسخ‌گویی به ۱۰ پرسش تصادفی در زمان تعیین‌شده.</span></div></div>
        <div class="mini-step"><b>۳</b><div><strong>دریافت کلید</strong><span>مشاهده رقم‌های کلیدی، تکمیل کارت کلید و ساخت کد.</span></div></div>
        <div class="mini-step"><b>۴</b><div><strong>ادامه و دریافت گواهی</strong><span>گشودن مرحله بعد، مشاهده کارنامه و دریافت گواهی مشروط به کسب حداقل امتیاز.</span></div></div>
      </div>
    </section>

    <section class="section" data-reveal>
      <div class="section-head">
        <span class="eyebrow">امکانات</span>
        <h2>آنچه در طول مسابقه در اختیار دارید</h2>
      </div>
      <div class="feature-grid">
        <div class="feature"><span class="feature-ico">الف</span><h3>بانک سؤال و انتخاب تصادفی</h3><p>هر مرحله مخزن سؤالات دارد و در هر نوبت مجموعه‌ای تصادفی نمایش داده می‌شود تا تجربه رقابت عادلانه‌تر باشد.</p></div>
        <div class="feature"><span class="feature-ico">ب</span><h3>کارنامه و مرور پاسخ‌ها</h3><p>پس از ثبت هر مرحله، نتیجه، زمان و مرور پاسخ‌ها (بر اساس تنظیمات مدیر) در دسترس شما قرار می‌گیرد.</p></div>
        <div class="feature"><span class="feature-ico">ج</span><h3>رتبه‌بندی و گواهی</h3><p>رتبه‌بندی بر اساس امتیاز و زمان محاسبه می‌شود و گواهی الکترونیکی با کد استعلام برای واجدان شرایط صادر می‌گردد.</p></div>
        <div class="feature"><span class="feature-ico">د</span><h3>دسترسی در دستگاه‌های مختلف</h3><p>رابط کاربری واکنش‌گرا برای موبایل، تبلت و رایانه طراحی شده و مسیر مسابقه به‌صورت مرحله‌به‌مرحله قابل دنبال کردن است.</p></div>
      </div>
    </section>

    <section class="cta-band" data-reveal>
      <div>
        <h2>برای شرکت آماده‌اید؟</h2>
        <p>ثبت‌نام کوتاه است؛ اطلاعات را مطابق مدارک تحصیلی وارد کنید تا کارنامه و گواهی به‌درستی صادر شود.</p>
      </div>
      <a class="btn btn-gold" href="<?= e($s ? url('dashboard') : url('register')) ?>"><?= $s ? 'ادامه از میز کار' : 'شروع ثبت‌نام' ?></a>
    </section>
    <?php
    layout_foot();
}

function page_rules()
{
    $certMin = (int)setting('cert_min_percent', '70');
    layout_head('راهنمای مسابقه', 'rules');
    ?>
    <div class="page-head" data-reveal>
      <span class="eyebrow">راهنمای شرکت‌کننده</span>
      <h1>قوانین، ساختار آزمون و دریافت گواهی</h1>
      <p class="lead">پیش از شروع، این موارد را مرور کنید تا در زمان، امتیاز و روند باز کردن مراحل با ابهام مواجه نشوید.</p>
    </div>

    <div class="grid cols-2">
      <section class="card" data-reveal>
        <h2>شرایط و حساب کاربری</h2>
        <ul class="rule-list">
          <li>مخاطبان: هنرجویان پایه دهم، یازدهم و دوازدهم رشته حسابداری.</li>
          <li>ثبت‌نام با کد ملی و شماره همراه انجام می‌شود و ورود با رمز یک‌بارمصرف است.</li>
          <li>هر کد ملی یک حساب دارد و برای هر مرحله یک نوبت شرکت ثبت می‌شود.</li>
          <li>شرکت انفرادی است؛ اطلاعات ثبت‌شده مبنای صدور کارنامه و گواهی خواهد بود.</li>
        </ul>
      </section>
      <section class="card" data-reveal>
        <h2>نحوه برگزاری آزمون</h2>
        <ul class="rule-list">
          <li>در هر نوبت، ۱۰ پرسش به‌صورت تصادفی از بانک همان مرحله انتخاب می‌شود.</li>
          <li>با زدن «شروع»، زمان مرحله فعال می‌شود و قابل توقف نیست.</li>
          <li>پاسخ‌ها هنگام انتخاب ذخیره خودکار می‌شوند؛ با پایان زمان، پاسخ‌های ذخیره‌شده ثبت نهایی می‌گردند.</li>
          <li>پس از ثبت نهایی امکان بازگشت یا تغییر پاسخ وجود ندارد.</li>
        </ul>
      </section>
    </div>

    <section class="card mt" data-reveal>
      <h2>کلید مراحل و کلیدساز</h2>
      <div class="key-explain">
        <div class="key-explain-art">
          <div class="slot-row">
            <span class="slot is-filled">۴</span>
            <span class="slot is-filled">۷</span>
            <span class="slot is-empty">؟</span>
            <span class="slot is-filled">۹</span>
            <span class="slot slot-check">۳</span>
          </div>
          <span class="muted small">نمونه: ارقام کلیدی + رقم کنترل</span>
        </div>
        <ol class="rule-list">
          <li>پرسش‌های کلیدی با نشان مخصوص مشخص می‌شوند؛ پاسخ درست، رقم همان خانه را آشکار می‌کند.</li>
          <li>رقم‌های کلید به ترتیب در کارت کلید قرار می‌گیرند و رقم کنترل برای اعتبارسنجی کد محاسبه می‌شود.</li>
          <li>اگر رقمی قفل بماند، می‌توانید با پرداخت امتیاز از «کلیدساز» آن رقم را دریافت کنید (امتیاز از مجموع کسر می‌شود).</li>
          <li>کد نهایی را در صفحه قفل مرحله بعد وارد کنید؛ کد هر شرکت‌کننده اختصاصی است.</li>
        </ol>
      </div>
    </section>

    <section class="card mt" data-reveal>
      <h2>امتیاز، رتبه‌بندی و گواهی</h2>
      <ul class="rule-list">
        <li>امتیاز هر مرحله بر اساس نسبت پاسخ‌های درست و وزن همان مرحله محاسبه می‌شود.</li>
        <li>امتیاز نهایی = مجموع امتیاز مراحل − امتیازهای کسرشده بابت کلیدساز (حداقل صفر).</li>
        <li>رتبه‌بندی بر اساس امتیاز بالاتر انجام می‌شود؛ در تساوی، زمان کمتر و سپس زمان ثبت ملاک است.</li>
        <li>گواهی الکترونیکی پس از تکمیل مراحل، برای شرکت‌کنندگانی که حداقل <strong><?= fa($certMin) ?>٪</strong> امتیاز را کسب کرده باشند صادر می‌شود و دارای کد استعلام است.</li>
        <li>نمایش پاسخ‌های صحیح در مرور مرحله، بر اساس تنظیمات اعلام‌شده توسط مدیر مسابقه ممکن است فعال یا غیرفعال باشد.</li>
      </ul>
      <div class="notice">پیشنهاد: پیش از شروع هر مرحله زمان و اتصال اینترنت خود را بررسی کنید و از یک دستگاه/مرورگر پایدار استفاده نمایید.</div>
    </section>
    <?php
    layout_foot();
}

function page_register()
{
    if (student()) redirect(url('dashboard'));
    guard_check('register');
    $errors = [];
    $old = [
        'first_name'    => '',
        'last_name'     => '',
        'full_name'     => '',
        'national_code' => '',
        'mobile'        => '',
        'province'      => '',
        'district'      => '',
        'school_name'   => '',
        'grade'         => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        foreach ($old as $key => $v) $old[$key] = (string)post($key);
        $old['national_code'] = preg_replace('/\D/', '', $old['national_code']);
        $old['mobile'] = preg_replace('/\D/', '', $old['mobile']);
        $old['first_name'] = preg_replace('/\s+/u', ' ', trim($old['first_name']));
        $old['last_name'] = preg_replace('/\s+/u', ' ', trim($old['last_name']));
        $old['full_name'] = trim($old['first_name'] . ' ' . $old['last_name']);

        $testMode = (string)setting('admin_test_mode', '0') === '1';
        if ((int)setting('registration_open', '1') !== 1) $errors[] = 'ثبت‌نام در حال حاضر بسته است.';
        if (mb_strlen($old['first_name']) < 2) $errors[] = 'نام را کامل وارد کنید.';
        if (mb_strlen($old['last_name']) < 2) $errors[] = 'نام خانوادگی را کامل وارد کنید.';
        if (!$testMode) {
        if (!valid_national_code($old['national_code'])) $errors[] = 'کد ملی واردشده معتبر نیست.';
        if (!valid_mobile($old['mobile'])) $errors[] = 'شماره همراه باید با ۰۹ شروع شود و ۱۱ رقم باشد.';
        if (!in_array($old['province'], provinces(), true)) $errors[] = 'استان را از فهرست انتخاب کنید.';
        if (mb_strlen($old['district']) < 2) $errors[] = 'ناحیه یا منطقه آموزشی را وارد کنید.';
        if (mb_strlen($old['school_name']) < 3) $errors[] = 'نام هنرستان را کامل وارد کنید.';
        if (!in_array((int)$old['grade'], [10, 11, 12], true)) $errors[] = 'پایه تحصیلی را انتخاب کنید.';
        } else {
            $old['national_code'] = 'T' . substr(str_pad((string)mt_rand(1, 99999999), 8, '0', STR_PAD_LEFT), 0, 9);
            $old['mobile'] = '09120000000';
            $old['province'] = 'تهران';
            $old['district'] = 'تست';
            $old['school_name'] = 'هنرستان تست';
            $old['grade'] = 10;
        }
        if (!$errors) {
            $exists = $testMode ? null : db()->prepare('SELECT id FROM students WHERE national_code = ?');
            $exists->execute([$old['national_code']]);
            if ($exists && $exists->fetch()) {
                flash('اگر کد ملی ثبتشده باشد، کد ورود ارسال میشود.', 'info');

                redirect(url('otp'));
            } else {
                try {
                    $st = db()->prepare('INSERT INTO students (national_code, first_name, last_name, full_name, province, district, school_name, grade, mobile, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    $st->execute([
                        $old['national_code'], $old['first_name'], $old['last_name'], $old['full_name'],
                        $old['province'], $old['district'],
                        $old['school_name'], (int)$old['grade'], $old['mobile'], now(),
                    ]);
                    $id = (int)db()->lastInsertId();
                    add_event('register', $id, $old['province'] . ' / ' . $old['school_name']);
                    issue_otp($id, $old['mobile']);
                    flash('ثبت‌نام انجام شد. کد ورود برای شما صادر شده است.', 'success');
                    redirect(url('otp'));
                } catch (Throwable $ex) {
                    $errors[] = 'ثبت‌نام انجام نشد. لطفاً دوباره تلاش کنید.';
                }
            }
        }
    }

    layout_head('ثبت‌نام هنرجو', '', 'page-auth');
    ?>
    <div class="card form-card">
      <span class="eyebrow">گام اول</span>
      <h1>ثبت‌نام هنرجو</h1>
      <p class="muted">اطلاعات را مطابق مدارک تحصیلی وارد کنید. این اطلاعات برای صدور گواهی استفاده می‌شود.</p>

      <?php if ($errors): ?>
        <div class="flash flash-error">
          <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('register')) ?>" class="form-grid" novalidate>
        <?= csrf_input() ?>
        <label>نام
          <input type="text" name="first_name" value="<?= e($old['first_name']) ?>" required autocomplete="given-name">
        </label>
        <label>نام خانوادگی
          <input type="text" name="last_name" value="<?= e($old['last_name']) ?>" required autocomplete="family-name">
        </label>
        <?php if (!$testMode): ?>
        <label>کد ملی
          <input type="text" name="national_code" value="<?= e($old['national_code']) ?>" inputmode="numeric" maxlength="10" required>
        </label>
        <label>شماره همراه
          <input type="tel" name="mobile" value="<?= e($old['mobile']) ?>" inputmode="numeric" maxlength="11" placeholder="09xxxxxxxxx" required>
        </label>
        <label>پایه تحصیلی
          <select name="grade" required>
            <option value="">انتخاب کنید</option>
            <option value="10" <?= $old['grade'] === '10' ? 'selected' : '' ?>>دهم</option>
            <option value="11" <?= $old['grade'] === '11' ? 'selected' : '' ?>>یازدهم</option>
            <option value="12" <?= $old['grade'] === '12' ? 'selected' : '' ?>>دوازدهم</option>
          </select>
        </label>
        <label>استان
          <select name="province" required>
            <option value="">انتخاب کنید</option>
            <?php foreach (provinces() as $province): ?>
              <option value="<?= e($province) ?>" <?= $old['province'] === $province ? 'selected' : '' ?>><?= e($province) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>ناحیه / منطقه آموزشی
          <input type="text" name="district" value="<?= e($old['district']) ?>" required>
        </label>
        <label class="full">نام هنرستان
          <input type="text" name="school_name" value="<?= e($old['school_name']) ?>" required>
        </label>
        <?php else: ?>
          <input type="hidden" name="national_code" value="<?= e($old['national_code']) ?>">
          <input type="hidden" name="mobile" value="<?= e($old['mobile']) ?>">
          <input type="hidden" name="grade" value="<?= e($old['grade']) ?>">
          <input type="hidden" name="province" value="<?= e($old['province']) ?>">
          <input type="hidden" name="district" value="<?= e($old['district']) ?>">
          <input type="hidden" name="school_name" value="<?= e($old['school_name']) ?>">
        <?php endif; ?>
        <div class="full form-actions">
          <button class="btn btn-primary btn-block" type="submit">ثبت اطلاعات و دریافت کد ورود</button>
          <p class="muted center small">حساب دارید؟ <a href="<?= e(url('login')) ?>">وارد شوید</a></p>
        </div>
      </form>
    </div>
    <?php
    layout_foot();
}

function issue_otp($studentId, $mobile, $purpose = 'login')
{
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $st = db()->prepare('SELECT COUNT(*) AS c FROM otp_codes WHERE student_id = ? AND purpose = ? AND created_at > ?');
    $st->execute([(int)$studentId, $purpose, $since]);
    if ((int)$st->fetch()['c'] >= OTP_MAX_PER_15MIN) {
        flash('تعداد درخواست کد بیش از حد مجاز است. چند دقیقه بعد دوباره تلاش کنید.', 'error');
        redirect(url('otp'));
    }

    $code = (string)random_int(100000, 999999);
    $hash = hash_hmac('sha256', $code, APP_KEY);
    $expires = date('Y-m-d H:i:s', time() + OTP_TTL_MINUTES * 60);
    db()->prepare('INSERT INTO otp_codes (student_id, purpose, code_hash, expires_at, attempts, ip, created_at) VALUES (?,?,?,?,0,?,?)')
        ->execute([(int)$studentId, $purpose, $hash, $expires, client_ip(), now()]);

    if (APP_ENV !== 'demo') {
        otp_deliver((int)$studentId, $mobile, $code, $purpose);
    }

    $_SESSION['pending_student_id'] = (int)$studentId;
    $_SESSION['otp_sent_at'] = time();
    $_SESSION['demo_otp'] = otp_display_allowed() ? $code : null;
    add_event('otp_sent', (int)$studentId, $purpose . ' / ' . APP_ENV);
}

function page_captcha()
{
    if (!guard_is_exempt()) {
        $grow = guard_row(client_ip(), guard_ip_country(client_ip()));
        if ((int)$grow['blocked_until'] > time()) guard_show_429((int)$grow['blocked_until'] - time());
    }
    $return = (string)($_SESSION['guard_return'] ?? 'login');
    $reason = (string)($_SESSION['guard_reason'] ?? 'rate');
    if (!in_array($return, ['login', 'register', 'otp'], true)) $return = 'login';
    /* guard_return/guard_reason تا حل موفق کپچا در سشن میمانند */
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        if (post('guard') !== $return) redirect(url('captcha'));
        $input = (string)post('captcha_answer');
        if (guard_captcha_answer_ok($input)) {
            guard_set_captcha_passed();
            unset($_SESSION['guard_return'], $_SESSION['guard_reason'], $_SESSION['guard_question']);
            add_event('guard_captcha_pass', null, 'return=' . $return);
            redirect(url($return));
        }
        /* خطای کپچا: شمارش در پایگاه‌داده بر اساس IP؛ بار سوم => مسدودی abuse */
        $country = guard_ip_country(client_ip());
        $grow = guard_row(client_ip(), $country);
        $fails = (int)$grow['fails'] + 1;
        db()->prepare('UPDATE guard_ips SET fails = ?, updated_at = ? WHERE ip = ?')->execute([$fails, now(), client_ip()]);
        if ($fails >= (int)GUARD_CAPTCHA_FAIL_BLOCK) {
            $until = guard_block_ip(client_ip(), $country, 'کپچای نادرست (' . fa($fails) . ' بار)', student() ? (int)student()['id'] : null);
            guard_show_429($until - time());
        }
        guard_new_captcha();
        $left = (int)GUARD_CAPTCHA_FAIL_BLOCK - $fails;
        $error = 'پاسخ تأیید امنیتی درست نبود. ' . ($left > 0 ? 'تلاش باقی‌مانده: ' . fa($left) : '') . ' دوباره تلاش کنید.';
    }
    if (empty($_SESSION['guard_question']) || (int)($_SESSION['guard_captcha_expires'] ?? 0) < time()) guard_new_captcha();

    layout_head('تأیید امنیتی', '', 'page-auth');
    ?>
    <div class="card form-card narrow">
      <span class="eyebrow"><?= $reason === 'geo' ? 'تأیید موقعیت جغرافیایی' : 'محدودیت ورود' ?></span>
      <h1><?= $reason === 'geo' ? 'بررسی موقعیت' : 'تأیید امنیتی' ?></h1>
      <p class="muted">برای ادامه، مسئلهٔ سادهٔ زیر را حل کنید. این کار فقط برای محافظت از سامانه در برابر درخواست‌های خودکار انجام میشود.</p>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('captcha')) ?>" class="form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="guard" value="<?= e($return) ?>">
        <div class="full captcha-box">
          <div class="captcha-q" dir="ltr"><?= e((string)($_SESSION['guard_question'] ?? '')) ?></div>
        </div>
        <label class="full">پاسخ:
          <input type="text" name="captcha_answer" inputmode="numeric" maxlength="12" required autofocus autocomplete="off">
        </label>
        <div class="full form-actions">
          <button class="btn btn-primary btn-block" type="submit">ادامه</button>
        </div>
      </form>
    </div>
    <?php
    layout_foot();
}

function page_login()
{
    if (student()) redirect(url('dashboard'));
    guard_check('login');
    $error = '';
    $national = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $national = preg_replace('/\D/', '', (string)post('national_code'));
        /* محدودیت هم بر اساس IP و هم بر اساس حساب هدف (جلوگیری از حمله پراکنده) */
        if (!rate_limit('login_attempt', 15, 900) || !rate_limit('login_account', 6, 900, $national)) {
            $error = 'تلاش های زیادی انجام شد. لطفاً چند دقیقه بعد تلاش کنید.';
        } else {
            if (valid_national_code($national)) {
                $st = db()->prepare('SELECT * FROM students WHERE national_code = ?');
                $st->execute([$national]);
                $s = $st->fetch();
                if ($s && (int)$s['is_blocked'] !== 1
                    && (empty($s['suspend_until']) || strtotime($s['suspend_until']) <= time())) {
                    issue_otp((int)$s['id'], $s['mobile']);
                    $_SESSION['otp_hint'] = true;
                }
            }
            /* پاسخ یکسان در تمام حالتها — جلوگیری از شناسایی کاربران ثبتشده */
            redirect(url('otp'));
        }
    }

    layout_head('ورود هنرجو', '', 'page-auth');
    ?>
    <div class="card form-card narrow">
      <span class="eyebrow">ورود هنرجو</span>
      <h1>خوش آمدید</h1>
      <p class="muted">کد ملی ثبت‌شده را وارد کنید تا کد یک‌بارمصرف برای شما صادر شود.</p>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('login')) ?>">
        <?= csrf_input() ?>
        <label>کد ملی
          <input type="text" name="national_code" value="<?= e($national) ?>" inputmode="numeric" maxlength="10" required autofocus>
        </label>
        <button class="btn btn-primary btn-block" type="submit">دریافت کد ورود</button>
      </form>
      <p class="muted center small mt">هنوز ثبت‌نام نکرده‌اید؟ <a href="<?= e(url('register')) ?>">ثبت‌نام هنرجو</a></p>
    </div>
    <?php
    layout_foot();
}

function page_otp()
{
    if (student()) redirect(url('dashboard'));
    guard_check('otp');
    $noPending = empty($_SESSION['pending_student_id']);
    $s = null;
    if (!$noPending) {
        $st = db()->prepare('SELECT * FROM students WHERE id = ?');
        $st->execute([(int)$_SESSION['pending_student_id']]);
        $s = $st->fetch();
        if (!$s) { $noPending = true; $_SESSION['otp_hint'] = true; }
    }
    if ($noPending) {
        /* پاسخ یکسان برای جلوگیری از enumeration: همان صفحه OTP با پیام عمومی */
        if (empty($_SESSION['otp_hint'])) {
            flash('ابتدا کد ملی خود را وارد کنید.', 'info');
            redirect(url('login'));
        }
        $s = ['mobile' => '09•••••••••'];
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        if (!rate_limit('otp_verify', 10, 900, (string)(int)($_SESSION['pending_student_id'] ?? 0))) {
            flash('تلاش های زیادی انجام شد. لطفاً چند دقیقه بعد تلاش کنید.', 'error');
            redirect(url('otp'));
        }
        if (post('action') === 'resend') {
            if ($noPending) {
                $error = 'کد ورود ارسال نشد. در صورتی که کد ملی ثبتشده باشد، کد ارسال میگردد.';
            } elseif (time() - (int)($_SESSION['otp_sent_at'] ?? 0) < 60) {
                flash('برای ارسال دوباره کد، یک دقیقه صبر کنید.', 'warning');
            } else {
                issue_otp((int)$s['id'], $s['mobile']);
                flash('کد جدید صادر شد.', 'success');
            }
            redirect(url('otp'));
        }

        if ($noPending) { $error = 'کد ورود ارسال نشد. در صورتی که کد ملی ثبتشده باشد، کد ارسال میگردد.'; }
        $otp = null;
        if (!$noPending) {
            $code = preg_replace('/\D/', '', (string)post('otp'));
            $q = db()->prepare("SELECT * FROM otp_codes WHERE student_id = ? AND purpose = 'login' AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1");
            $q->execute([(int)$s['id'], now()]);
            $otp = $q->fetch();
        }

        if (!$otp) {
            if ($error === '') $error = 'کد معتبری موجود نیست. کد جدید دریافت کنید.';
        } elseif ((int)$otp['attempts'] >= 5) {
            db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now(), (int)$otp['id']]);
            $error = 'تعداد تلاش‌های ناموفق زیاد بود. کد جدید دریافت کنید.';
        } elseif (!hash_equals((string)$otp['code_hash'], hash_hmac('sha256', $code, APP_KEY))) {
            db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otp['id']]);
            $left = 5 - ((int)$otp['attempts'] + 1);
            $error = 'کد واردشده صحیح نیست. ' . ($left > 0 ? 'تلاش باقی‌مانده: ' . fa($left) : 'کد باطل شد.');
            if ($left <= 0) db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now(), (int)$otp['id']]);
        } else {
            db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now(), (int)$otp['id']]);
            db()->prepare('UPDATE students SET last_login_at = ? WHERE id = ?')->execute([now(), (int)$s['id']]);
            session_regenerate_id(true);
            $_SESSION['student_id'] = (int)$s['id'];
            unset($_SESSION['pending_student_id'], $_SESSION['demo_otp'], $_SESSION['otp_sent_at']);
            add_event('login', (int)$s['id']);
            flash('خوش آمدید، ' . $s['full_name'] . '.', 'success');
            redirect(url('dashboard'));
        }
    }

    layout_head('کد ورود', '', 'page-auth');
    ?>
    <div class="card form-card narrow">
      <span class="eyebrow">تأیید هویت</span>
      <h1>کد یک‌بارمصرف</h1>
      <p class="muted">کد شش‌رقمی به شماره <b class="code-inline" dir="ltr"><?= e(substr($s['mobile'], 0, 4) . '***' . substr($s['mobile'], -4)) ?></b> صادر شد. اعتبار کد <?= fa(OTP_TTL_MINUTES) ?> دقیقه است.</p>
      <?php if (otp_display_allowed() && !empty($_SESSION['demo_otp'])): ?>
        <div class="flash flash-info">حالت آزمایشی: کد ورود شما <b class="code-inline"><?= e($_SESSION['demo_otp']) ?></b> است.</div>
      <?php endif; ?>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('otp')) ?>">
        <?= csrf_input() ?>
        <label>کد ورود
          <input class="otp-input" type="text" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus>
        </label>
        <button class="btn btn-primary btn-block" type="submit">تأیید و ورود</button>
      </form>
      <form method="post" action="<?= e(url('otp')) ?>" class="mt">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="resend">
        <button class="btn btn-ghost btn-block" type="submit">ارسال دوباره کد</button>
      </form>
    </div>
    <?php
    layout_foot();
}

function page_logout()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)post('csrf'))) redirect(url('home'));
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect(url('home'));
}

function page_leaderboard()
{
    $grade = (int)get('grade', '0');
    $province = get('province', '');
    if (!in_array($grade, [10, 11, 12], true)) $grade = 0;
    if ($province !== '' && !in_array($province, provinces(), true)) $province = '';

    $mode = setting('leaderboard_mode', 'live');
    $me = student();
    $hidden = $mode === 'hidden' && !$me;

    $rows = $hidden ? [] : standings(['grade' => $grade, 'province' => $province], LEADERBOARD_SIZE);
    $showFull = setting('leaderboard_names', 'masked') === 'full';

    layout_head('رتبه‌بندی', 'leaderboard');
    ?>
    <div class="page-head">
      <span class="eyebrow">جدول رقابت</span>
      <h1>رتبه‌بندی کشوری</h1>
      <p class="lead">رتبه‌ها بر اساس امتیاز کل مراحل ثبت‌شده محاسبه می‌شوند. در صورت تساوی، زمان کمتر ملاک است.</p>
    </div>

    <form class="filters" method="get" action="<?= e(url('home')) ?>">
      <input type="hidden" name="page" value="leaderboard">
      <label>پایه
        <select name="grade">
          <option value="0">همه پایه‌ها</option>
          <?php foreach ([10, 11, 12] as $g): ?>
            <option value="<?= $g ?>" <?= $grade === $g ? 'selected' : '' ?>>پایه <?= fa($g) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>استان
        <select name="province">
          <option value="">همه استان‌ها</option>
          <?php foreach (provinces() as $p): ?>
            <option value="<?= e($p) ?>" <?= $province === $p ? 'selected' : '' ?>><?= e($p) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn-primary" type="submit">اعمال فیلتر</button>
    </form>

    <?php if ($hidden): ?>
      <div class="empty">جدول رتبه‌بندی پس از پایان مسابقه منتشر می‌شود.</div>
    <?php elseif (!$rows): ?>
      <div class="empty">هنوز نتیجه‌ای ثبت نشده است. اولین نفر باشید.</div>
    <?php else: ?>
      <div class="podium">
        <?php
        $top = array_slice($rows, 0, 3);
        $order = [1, 0, 2];
        foreach ($order as $idx):
            if (!isset($top[$idx])) continue;
            $r = $top[$idx];
            ?>
            <div class="podium-item place-<?= $r['rank'] ?>">
              <span class="podium-rank"><?= fa($r['rank']) ?></span>
              <strong><?= e($showFull ? $r['name'] : mask_name($r['name'])) ?></strong>
              <span class="muted small"><?= e($r['province']) ?> · پایه <?= fa($r['grade']) ?></span>
              <span class="podium-score"><?= num($r['total'], 2) ?> <small>امتیاز</small></span>
            </div>
        <?php endforeach; ?>
      </div>

      <div class="card table-card">
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr><th>رتبه</th><th>نام</th><th>استان</th><th>پایه</th><th>هنرستان</th><th>مراحل</th><th>امتیاز</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
              <tr class="<?= ($me && (int)$me['id'] === (int)$r['id']) ? 'is-me' : '' ?>">
                <td><span class="rank-badge"><?= fa($r['rank']) ?></span></td>
                <td><?= e($showFull ? $r['name'] : mask_name($r['name'])) ?><?= ($me && (int)$me['id'] === (int)$r['id']) ? ' <small class="muted">(شما)</small>' : '' ?></td>
                <td><?= e($r['province']) ?></td>
                <td><?= fa($r['grade']) ?></td>
                <td class="muted"><?= e($r['school']) ?></td>
                <td><?= fa($r['stages']) ?></td>
                <td><b><?= num($r['total'], 2) ?></b></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <section class="card mt">
      <h2>استعلام گواهی</h2>
      <p class="muted">کد گواهی را وارد کنید تا صحت آن بررسی شود.</p>
      <form method="get" action="<?= e(url('home')) ?>" class="inline-form">
        <input type="hidden" name="page" value="verify">
        <input type="text" name="c" placeholder="MJZ-0001-XXXXXXXX" dir="ltr">
        <button class="btn btn-primary" type="submit">استعلام</button>
      </form>
    </section>
    <?php
    layout_foot();
}

function page_verify()
{
    $code = get('c', '');
    $s = $code !== '' ? certificate_check($code) : null;
    $rank = null;
    $summary = null;
    if ($s) {
        $summary = student_summary((int)$s['id']);
        $rank = student_rank((int)$s['id']);
    }

    layout_head('استعلام گواهی', '');
    ?>
    <div class="page-head">
      <span class="eyebrow">اعتبارسنجی</span>
      <h1>استعلام گواهی مسابقه</h1>
    </div>
    <div class="card narrow-card">
      <form method="get" action="<?= e(url('home')) ?>" class="inline-form">
        <input type="hidden" name="page" value="verify">
        <input type="text" name="c" value="<?= e($code) ?>" placeholder="MJZ-0001-XXXXXXXX" dir="ltr">
        <button class="btn btn-primary" type="submit">بررسی</button>
      </form>

      <?php if ($code !== ''): ?>
        <?php if ($s): ?>
          <div class="verify-result is-valid">
            <span class="verify-badge">معتبر</span>
            <h2><?= e($s['full_name']) ?></h2>
            <dl class="kv">
              <div><dt>استان</dt><dd><?= e($s['province']) ?></dd></div>
              <div><dt>هنرستان</dt><dd><?= e($s['school_name']) ?></dd></div>
              <div><dt>پایه</dt><dd><?= fa($s['grade']) ?></dd></div>
              <div><dt>امتیاز کل</dt><dd><?= num($summary['total'], 2) ?></dd></div>
              <div><dt>رتبه کشوری</dt><dd><?= $rank ? fa($rank) : '—' ?></dd></div>
              <div><dt>کد گواهی</dt><dd dir="ltr"><?= e($code) ?></dd></div>
            </dl>
          </div>
        <?php else: ?>
          <div class="verify-result is-invalid">
            <span class="verify-badge">نامعتبر</span>
            <p>گواهی با این کد یافت نشد. کد را دقیقاً مطابق متن گواهی وارد کنید.</p>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php
    layout_foot();
}

function page_not_found()
{
    show_error(404);
}
