/* مسابقه ملی حسابداران جوان - رفتارهای سمت مرورگر */
(function () {
  'use strict';

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(sel));
  }
  function faNum(value) {
    return String(value).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }

  // تبدیل ارقام فارسی/عربی به لاتین (همگانی: کارت کلید و صفحه قفل)
  function toLatinDigit(ch) {
    var faDigits = '۰۱۲۳۴۵۶۷۸۹';
    var arDigits = '٠١٢٣٤٥٦٧٨٩';
    var i = faDigits.indexOf(ch);
    if (i > -1) return String(i);
    i = arDigits.indexOf(ch);
    if (i > -1) return String(i);
    return /[0-9]/.test(ch) ? ch : '';
  }

  function copyText(text, done) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, function () {});
    } else {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (e) {}
      document.body.removeChild(ta);
    }
  }

  /* ---------- کپی کد ---------- */
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy') || '';
      copyText(text, function () {
        var old = btn.textContent;
        btn.textContent = 'کپی شد';
        btn.disabled = true;
        setTimeout(function () { btn.textContent = old; btn.disabled = false; }, 1600);
      });
    });
  });

  /* ---------- تأیید عملیات ---------- */
  $$('[data-confirm]').forEach(function (el) {
    var eventName = el.tagName === 'FORM' ? 'submit' : 'click';
    el.addEventListener(eventName, function (ev) {
      if (el.getAttribute('data-bypass') === '1') return;
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        ev.preventDefault();
        ev.stopImmediatePropagation();
      }
    });
  });

  /* ---------- منوی کاربر (پروفایل) ---------- */
  $$('[data-user-menu]').forEach(function (menu) {
    var btn = menu.querySelector('[data-user-menu-btn]');
    if (!btn) return;

    var close = function () {
      menu.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
    };

    btn.addEventListener('click', function () {
      var open = menu.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', function (ev) {
      if (!menu.contains(ev.target)) close();
    });

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') close();
    });

    menu.addEventListener('click', function (ev) {
      if (ev.target.closest('a')) close();
    });
  });

  /* ---------- فرم آزمون ---------- */
  var form = document.getElementById('examForm');
  var timer = document.getElementById('timer');

  if (timer) {
    var left = parseInt(timer.getAttribute('data-remaining'), 10);
    if (isNaN(left) || left < 0) left = 0;

    var tH = document.getElementById('timerH');
    var tM = document.getElementById('timerM');
    var tS = document.getElementById('timerS');

    var paintTimer = function () {
      var h = Math.floor(left / 3600);
      var m = Math.floor((left % 3600) / 60);
      var s = left % 60;
      if (tH) tH.textContent = pad(h);
      if (tM) tM.textContent = pad(m);
      if (tS) tS.textContent = pad(s);
      if (left <= 300) timer.classList.add('is-low');
    };
    paintTimer();

    var expire = function () {
      if (!form) return;
      form.setAttribute('data-bypass', '1');
      form.submit();
    };

    var tick = setInterval(function () {
      left--;
      if (left <= 0) {
        left = 0;
        paintTimer();
        clearInterval(tick);
        expire();
        return;
      }
      paintTimer();
    }, 1000);
  }

  if (form) {
    var saveUrl = form.getAttribute('data-save-url');
    var eventUrl = form.getAttribute('data-event-url');
    var attemptId = form.getAttribute('data-attempt');
    var csrf = form.getAttribute('data-csrf');
    var saveState = document.getElementById('saveState');
    var answeredLabel = document.getElementById('answeredLabel');
    var progress = document.getElementById('examProgress');
    var cards = $$('.qcard', form);
    var lastBlurAt = 0;

    var answeredCount = function () {
      var n = 0;
      cards.forEach(function (card) {
        if ($('input[type="radio"]:checked', card)) n++;
      });
      return n;
    };

    var refreshUi = function () {
      var n = answeredCount();
      if (answeredLabel) {
        answeredLabel.textContent = faNum(n) + ' از ' + faNum(cards.length) + ' پاسخ داده شده';
      }
      if (progress) {
        progress.style.width = (cards.length ? Math.round(n / cards.length * 100) : 0) + '%';
      }
      $$('.qnav-dot').forEach(function (dot) {
        var card = document.getElementById('q' + dot.getAttribute('data-qid'));
        dot.classList.toggle('is-answered', !!(card && $('input[type="radio"]:checked', card)));
      });
    };

    var setSaveState = function (text, cls) {
      if (!saveState) return;
      saveState.textContent = text;
      saveState.className = 'save-state' + (cls ? ' ' + cls : '');
    };

    var saveAnswer = function (qid, value) {
      if (!saveUrl) return;
      setSaveState('در حال ذخیره…', 'is-saving');
      var body = new URLSearchParams();
      body.set('csrf', csrf);
      body.set('attempt_id', attemptId);
      body.set('question_id', qid);
      body.set('value', value);
      fetch(saveUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: body.toString()
      }).then(function (res) { return res.json(); }).then(function (data) {
        if (!data || !data.ok) {
          setSaveState('ذخیره نشد؛ اتصال را بررسی کنید', '');
          return;
        }
        if (data.expired) {
          if (data.redirect) window.location.href = data.redirect;
          return;
        }
        setSaveState('ذخیره شد', 'is-ok');
      }).catch(function () {
        setSaveState('ذخیره نشد؛ اتصال را بررسی کنید', '');
      });
    };

    form.addEventListener('change', function (ev) {
      var input = ev.target;
      if (!input || input.type !== 'radio') return;
      var card = input.closest('.qcard');
      if (!card) return;
      refreshUi();
      saveAnswer(card.getAttribute('data-qid'), input.value);
    });

    form.addEventListener('submit', function (ev) {
      var unanswered = cards.length - answeredCount();
      if (unanswered > 0) {
        var ok = window.confirm('هنوز ' + faNum(unanswered) + ' پرسش بی‌پاسخ مانده است. با این وضعیت ثبت نهایی شود؟');
        if (!ok) {
          ev.preventDefault();
          return;
        }
      }
      var btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'در حال ثبت…';
      }
    });

    if (eventUrl) {
      window.addEventListener('blur', function () {
        var t = Date.now();
        if (t - lastBlurAt < 5000) return;
        lastBlurAt = t;
        var body = new URLSearchParams();
        body.set('csrf', csrf);
        body.set('attempt_id', attemptId);
        body.set('type', 'blur');
        fetch(eventUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body: body.toString()
        }).catch(function () {});
      });
    }

    refreshUi();
  }

  /* ---------- کارت کلید ---------- */
  var keyCard = document.getElementById('keyCard');
  if (keyCard) {
    var cardInputs = $$('#keyCard [data-digit]');
    var checkDigit = keyCard.getAttribute('data-check');
    var realCode = keyCard.getAttribute('data-code') || '';
    var kcStatus = document.getElementById('kcStatus');
    var kcCode = document.getElementById('kcCode');
    var kcCopy = document.getElementById('kcCopy');

    var paintCard = function () {
      var digits = cardInputs.map(function (inp) { return inp.value; });
      var filled = digits.filter(function (d) { return d !== ''; }).length;
      var all = filled === cardInputs.length;
      var sum = digits.reduce(function (acc, d) { return acc + (parseInt(d, 10) || 0); }, 0);
      var entered = (checkDigit !== '' ? checkDigit : '') + digits.join('');
      // اگر کد واقعی موجود است، تطابق دقیق بگیریم؛ وگرنه فقط جمع ارقام را چک میکنیم
      var ok = all && (realCode !== '' ? entered === realCode : (checkDigit === '' || (sum % 10) === parseInt(checkDigit, 10)));

      if (kcCode) {
        kcCode.textContent = all
          ? (checkDigit !== '' ? checkDigit : '') + digits.join('')
          : new Array((checkDigit !== '' ? 1 : 0) + cardInputs.length + (checkDigit !== '' ? 1 : 0)).join('•');
      }
      if (kcCopy) kcCopy.disabled = !ok;

      if (kcStatus) {
        kcStatus.classList.remove('is-ok', 'is-bad');
        if (!all) {
          kcStatus.textContent = filled === 0
            ? 'ارقامی را که از مرور پاسخ‌ها برداشته‌اید در خانه‌ها بنویسید.'
            : 'خانه‌های خالی باقی مانده است؛ ' + faNum(cardInputs.length - filled) + ' رقم دیگر لازم است.';
        } else if (ok) {
          kcStatus.classList.add('is-ok');
          kcStatus.textContent = 'کد تأیید شد و آماده ورود به مرحله بعد است.';
        } else {
          kcStatus.classList.add('is-bad');
          kcStatus.textContent = realCode !== ''
            ? 'کد واردشده درست نیست. رقمها را دقیقاً مطابق صفحه مرور پاسخها وارد کنید.'
            : 'جمع ارقام با رقم کنترل همخوان نیست؛ ارقام را دوباره بررسی کنید.';
        }
      }
    };

    cardInputs.forEach(function (input, idx) {
      input.addEventListener('input', function () {
        var value = '';
        var raw = input.value || '';
        for (var i = 0; i < raw.length; i++) {
          var d = toLatinDigit(raw.charAt(i));
          if (d !== '') { value = d; break; }
        }
        input.value = value;
        if (value && idx < cardInputs.length - 1) cardInputs[idx + 1].focus();
        paintCard();
      });

      input.addEventListener('keydown', function (ev) {
        if (ev.key === 'Backspace' && input.value === '' && idx > 0) {
          ev.preventDefault();
          cardInputs[idx - 1].value = '';
          cardInputs[idx - 1].focus();
          paintCard();
        } else if (ev.key === 'ArrowLeft' && idx < cardInputs.length - 1) {
          cardInputs[idx + 1].focus();
        } else if (ev.key === 'ArrowRight' && idx > 0) {
          cardInputs[idx - 1].focus();
        }
      });

      input.addEventListener('paste', function (ev) {
        var text = ((ev.clipboardData || window.clipboardData).getData('text') || '');
        var digits = '';
        for (var i = 0; i < text.length; i++) {
          var d = toLatinDigit(text.charAt(i));
          if (d !== '') digits += d;
        }
        if (!digits) return;
        ev.preventDefault();
        for (var j = 0; j < digits.length && idx + j < cardInputs.length; j++) {
          cardInputs[idx + j].value = digits.charAt(j);
        }
        cardInputs[Math.min(idx + digits.length, cardInputs.length - 1)].focus();
        paintCard();
      });
    });

    if (kcCopy) {
      kcCopy.addEventListener('click', function () {
        copyText(kcCode ? kcCode.textContent : '', function () {
          var old = kcCopy.textContent;
          kcCopy.textContent = 'کپی شد';
          setTimeout(function () { kcCopy.textContent = old; paintCard(); }, 1600);
        });
      });
    }

    paintCard();
  }

  /* ---------- صفحه‌کلید قفل ---------- */
  var lockForm = document.getElementById('lockForm');
  if (lockForm) {
    var length = parseInt(lockForm.getAttribute('data-length'), 10) || 1;
    var hidden = document.getElementById('codeInput');
    var paste = document.getElementById('codePaste');
    var boxes = $$('#codeBoxes .code-box');
    var okBtn = $$('#keypad .keypad-ok')[0];
    var code = '';

    var paintCode = function (syncPaste) {
      boxes.forEach(function (box, i) {
        box.textContent = code[i] || '';
        box.classList.toggle('is-active', i === code.length && code.length < length);
      });
      if (hidden) hidden.value = code;
      if (paste && syncPaste !== false) paste.value = code;
      if (okBtn) okBtn.disabled = code.length !== length;
    };

    if (paste) {
      paste.addEventListener('input', function () {
        var raw = paste.value || '';
        var digits = '';
        for (var i = 0; i < raw.length; i++) {
          var d = toLatinDigit(raw.charAt(i));
          if (d !== '') digits += d;
        }
        code = digits.slice(0, length);
        paintCode(false);
      });
    }

    var autofill = document.getElementById('codeAutofill');
    if (autofill) {
      autofill.addEventListener('click', function () {
        var serverCode = lockForm.getAttribute('data-server-code') || '';
        code = serverCode.slice(0, length);
        paintCode();
      });
    }

    var pushDigit = function (d) {
      if (code.length >= length) return;
      code += d;
      paintCode();
    };
    var eraseDigit = function () {
      code = code.slice(0, -1);
      paintCode();
    };

    $$('#keypad [data-key]').forEach(function (btn) {
      btn.addEventListener('click', function () { pushDigit(btn.getAttribute('data-key')); });
    });
    $$('#keypad [data-action="del"]').forEach(function (btn) {
      btn.addEventListener('click', eraseDigit);
    });

    document.addEventListener('keydown', function (ev) {
      if (ev.ctrlKey || ev.metaKey || ev.altKey) return;
      if (paste && document.activeElement === paste) return; // کاربر در فیلد متنی تایپ میکند
      if (/^[0-9]$/.test(ev.key)) {
        pushDigit(ev.key);
        ev.preventDefault();
      } else if (ev.key === 'Backspace') {
        eraseDigit();
        ev.preventDefault();
      }
    });

    lockForm.addEventListener('submit', function (ev) {
      if (code.length !== length) {
        ev.preventDefault();
        return;
      }
      if (okBtn) {
        okBtn.disabled = true;
        okBtn.textContent = 'بررسی…';
      }
    });

    paintCode();
  }
})();

  // منوی همبرگری: drawer با پوشش، قفل اسکرول، فوکوس و بستن با Escape
  (function () {
    var toggle = document.querySelector('[data-nav-toggle]');
    var nav = document.querySelector('[data-nav]');
    var backdrop = document.querySelector('[data-nav-backdrop]');
    var closeBtn = document.querySelector('[data-nav-close]');
    if (!toggle || !nav || !backdrop) return;

    function openNav() {
      nav.classList.add('is-open');
      backdrop.hidden = false;
      requestAnimationFrame(function () { backdrop.classList.add('is-visible'); });
      document.body.classList.add('nav-open');
      toggle.setAttribute('aria-expanded', 'true');
      toggle.setAttribute('aria-label', 'بستن منو');
      var first = nav.querySelector('a[href], button:not([disabled])');
      if (first) first.focus();
    }
    function closeNav(returnFocus) {
      nav.classList.remove('is-open');
      backdrop.classList.remove('is-visible');
      setTimeout(function () { backdrop.hidden = true; }, 200);
      document.body.classList.remove('nav-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'باز کردن منو');
      if (returnFocus !== false) toggle.focus();
    }

    toggle.addEventListener('click', function () {
      if (nav.classList.contains('is-open')) closeNav(false);
      else openNav();
    });
    backdrop.addEventListener('click', function () { closeNav(); });
    if (closeBtn) closeBtn.addEventListener('click', function () { closeNav(); });

    document.addEventListener('keydown', function (e) {
      if (!nav.classList.contains('is-open')) return;
      if (e.key === 'Escape') { closeNav(); return; }
      if (e.key === 'Tab') {
        var items = nav.querySelectorAll('a[href], button:not([disabled])');
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) closeNav(false);
    });
  })();

  // device fingerprint cookie helper (backup if server cookie missed)
  (function(){
    try {
      var m = document.cookie.match(/(?:^|; )mjz_fp=([a-f0-9]+)/i);
      if (!m) {
        var v = '';
        var a = new Uint8Array(16);
        if (window.crypto && crypto.getRandomValues) { crypto.getRandomValues(a); for (var i=0;i<a.length;i++) v += ('0'+a[i].toString(16)).slice(-2); }
        else { v = String(Date.now()) + Math.random().toString(16).slice(2); }
        document.cookie = 'mjz_fp=' + v + '; path=/; max-age=' + (60*60*24*730) + '; samesite=lax';
      }
    } catch(e){}
  })();

  // reveal on scroll (GSAP نسخهٔ جدید؛ قدیمی فقط بهعنوان fallback)
  (function () {
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var els = document.querySelectorAll('[data-reveal]');
    if (!els.length) return;
    if (reduced || !('IntersectionObserver' in window)) {
      for (var i = 0; i < els.length; i++) els[i].classList.add('is-revealed');
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('is-revealed');
          en.target.style.opacity = '1';
          en.target.style.transform = 'none';
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    for (var j = 0; j < els.length; j++) {
      if (els[j].getBoundingClientRect().top < window.innerHeight - 40) {
        els[j].classList.add('is-revealed');
        els[j].style.opacity = '1';
        els[j].style.transform = 'none';
      } else {
        io.observe(els[j]);
      }
    }
  })();

/* جایگزین رویدادهای inline (مجاز توسط CSP نیست) */
document.addEventListener('DOMContentLoaded', function () {
  var printBtn = document.querySelector('#cert-print');
  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
  var stageSelect = document.querySelector('#admin-stage-select');
  if (stageSelect) stageSelect.addEventListener('change', function () { this.form.submit(); });
});

/* ============================================================================
   لایه ارتقا: GSAP + Vanta + three.js + تم محیطی طلوع/غروب
   ============================================================================ */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  /* بستن صفحه لودینگ پس از آماده شدن فونتها */
  (function () {
    var root = document.documentElement;
    var loaderStarted = Date.now();
    var loaderFinished = false;
    function done() {
      if (loaderFinished) return;
      loaderFinished = true;
      var wait = Math.max(0, 1100 - (Date.now() - loaderStarted));
      setTimeout(function () {
        root.classList.add('loader-done');
        setTimeout(function () {
          var loader = document.getElementById('app-loader');
          if (loader) loader.style.display = 'none';
        }, 450);
      }, wait);
    }
    if (document.readyState === 'complete') done();
    else window.addEventListener('load', done);
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () { setTimeout(done, 120); });
    }
  })();

  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- GSAP: ورود قهرمان +scroll reveal ---------- */
  if (window.gsap && window.ScrollTrigger && !reduced) {
    gsap.registerPlugin(ScrollTrigger);
    var hero = document.querySelector('.hero');
    if (hero) {
      var tl = gsap.timeline({ defaults: { ease: 'power2.out', duration: .7 } });
      tl.from(hero.querySelectorAll('.eyebrow, h1, .lead, .actions, .hero-meta'), {
        y: 24, autoAlpha: 0, stagger: .07
      }).from(hero.querySelectorAll('.ledger-card, .key-chip'), {
        y: 30, scale: .96, autoAlpha: 0, stagger: .12
      }, '-=.35');
    }

    gsap.utils.toArray('.stage-grid, .feature-grid').forEach(function (grid) {
      gsap.from(grid.children, {
        y: 18, autoAlpha: 0, duration: .55, stagger: .06, ease: 'power2.out',
        scrollTrigger: { trigger: grid, start: 'top 85%', once: true }
      });
    });
    window.addEventListener('load', function () { ScrollTrigger.refresh(); });
  } else if (reduced) {
    document.querySelectorAll('[data-reveal]').forEach(function (el) { el.classList.add('is-revealed'); });
  }

  /* ---------- Vanta.js: بستر موجی صفحه اصلی (فقط دسکتاپ) ---------- */
  if (document.body.classList.contains('page-home') && window.VANTA && !reduced && window.innerWidth > 768) {
    var heroHost = document.querySelector('.hero');
    if (heroHost) {
      var vantaEl = document.createElement('div');
      vantaEl.className = 'vanta-hero';
      vantaEl.setAttribute('aria-hidden', 'true');
      heroHost.insertBefore(vantaEl, heroHost.firstChild);
      try {
        var vanta = VANTA.WAVES({
          el: vantaEl, color: 0x1e3d59, shininess: 28, waveHeight: 11, zoom: .78, mouseControl: false
        });
        window.addEventListener('resize', function () { vanta.resize(); });
        window.addEventListener('pagehide', function () { vanta.destroy(); });
      } catch (e) { if (vantaEl.parentNode) vantaEl.parentNode.removeChild(vantaEl); }
    }
  }

  /* ---------- three.js: جسم سهبعدی ملایم در صفحه گواهی ---------- */
  if (document.body.classList.contains('page-certificate') && window.THREE && !reduced) {
    var threeHost = document.createElement('div');
    threeHost.className = 'three-bg';
    threeHost.setAttribute('aria-hidden', 'true');
    document.body.appendChild(threeHost);
    try {
      var scene = new THREE.Scene();
      var cam = new THREE.PerspectiveCamera(55, window.innerWidth / window.innerHeight, .1, 100);
      cam.position.set(0, 0, 4.2);
      var geo = new THREE.TorusGeometry(1.15, .32, 12, 48);
      var mat = new THREE.MeshNormalMaterial({ wireframe: true, transparent: true, opacity: .5 });
      var mesh = new THREE.Mesh(geo, mat);
      scene.add(mesh);
      var renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
      renderer.setSize(window.innerWidth, window.innerHeight);
      threeHost.appendChild(renderer.domElement);
      var last = performance.now();
      renderer.setAnimationLoop(function (now) {
        var delta = Math.min((now - last) / 1000, .05); last = now;
        mesh.rotation.y += delta * .25;
        mesh.rotation.x = Math.sin(now / 2600) * .18;
        mesh.position.y = Math.sin(now / 1800) * .12;
        renderer.render(scene, cam);
      });
      window.addEventListener('resize', function () {
        cam.aspect = window.innerWidth / window.innerHeight;
        cam.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
      });
      window.addEventListener('pagehide', function () {
        renderer.setAnimationLoop(null); geo.dispose(); mat.dispose(); renderer.dispose();
      });
    } catch (e) { if (threeHost.parentNode) threeHost.parentNode.removeChild(threeHost); }
  }

  /* ---------- تم محیطی وابسته به طلوع/غروب (تهران) ---------- */
  (function () {
    var root = document.documentElement;
    if (document.body.classList.contains('admin-body')) return;
    var KEY = 'mjz-theme';
    var pref = 'auto';
    try { pref = localStorage.getItem(KEY) || 'auto'; } catch (e) {}
    if (['auto', 'light', 'dark'].indexOf(pref) === -1) pref = 'auto';

    var palettes = {
      dawn:   { page:'#f9f4ec', surface:'#fffdf9', surfaceHigh:'#f3ece1', surfaceDim:'#ece4d7', text:'#292722', muted:'#6d665b', border:'#ddd2c0', primary:'#38536b', pContainer:'#e6edf4', accent:'#a8603a' },
      day:    { page:'#f4f2ea', surface:'#ffffff', surfaceHigh:'#f2f1ea', surfaceDim:'#e6e3d9', text:'#1c2430', muted:'#566171', border:'#d7d3c5', primary:'#1e3d59', pContainer:'#e3eaf2', accent:'#b86d3a' },
      golden: { page:'#faf2e4', surface:'#fffaf0', surfaceHigh:'#f2e7d5', surfaceDim:'#eadcc4', text:'#2e261c', muted:'#6d5d48', border:'#dfcdae', primary:'#6a4a22', pContainer:'#f6e7cf', accent:'#a4552a' },
      dusk:   { page:'#1a2030', surface:'#242c3e', surfaceHigh:'#2e3850', surfaceDim:'#131924', text:'#e7e9f0', muted:'#aab4c6', border:'#3d4961', primary:'#a9c6e4', pContainer:'#2d425c', accent:'#d2a06a' },
      night:  { page:'#101722', surface:'#1a2431', surfaceHigh:'#232f3e', surfaceDim:'#0b1018', text:'#e8edf4', muted:'#aab6c5', border:'#46556b', primary:'#9ec3e2', pContainer:'#24445e', accent:'#c79b3b' }
    };
    function hex2rgb(h) { return [parseInt(h.slice(1,3),16), parseInt(h.slice(3,5),16), parseInt(h.slice(5,7),16)]; }
    function rgb2hex(a) { return '#' + a.map(function (v) { return ('0' + Math.round(Math.max(0, Math.min(255, v))).toString(16)).slice(-2); }).join(''); }
    function mix(a, b, t) { var x = hex2rgb(a), y = hex2rgb(b); return rgb2hex([0,1,2].map(function (i) { return x[i] + (y[i] - x[i]) * t; })); }
    function blend(pa, pb, t) {
      var out = {};
      Object.keys(pa).forEach(function (k) { out[k] = mix(pa[k], pb[k], t); });
      return out;
    }
    function apply(p) {
      root.style.setProperty('--md-sys-color-surface', p.surface);
      root.style.setProperty('--md-sys-color-surface-container-lowest', p.surface);
      root.style.setProperty('--md-sys-color-surface-container-low', p.page);
      root.style.setProperty('--md-sys-color-surface-container', p.surface);
      root.style.setProperty('--md-sys-color-surface-container-high', p.surfaceHigh);
      root.style.setProperty('--md-sys-color-surface-dim', p.surfaceDim);
      root.style.setProperty('--md-sys-color-on-surface', p.text);
      root.style.setProperty('--md-sys-color-on-surface-variant', p.muted);
      root.style.setProperty('--md-sys-color-outline', p.border);
      root.style.setProperty('--md-sys-color-outline-variant', mix(p.border, p.surface, .45));
      root.style.setProperty('--md-sys-color-primary', p.primary);
      root.style.setProperty('--md-sys-color-primary-container', p.pContainer);
      function relLum(hex) {
        var c = hex2rgb(hex).map(function (v) {
          v /= 255;
          return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
      }
      function contrast(a, b) {
        var l1 = relLum(a), l2 = relLum(b);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
      }
      var candidates = ['#ffffff', '#102a3e', '#000000'];
      var best = candidates[0], bestC = 0;
      for (var ci = 0; ci < candidates.length; ci++) {
        var cr = contrast(p.primary, candidates[ci]);
        if (cr > bestC) { bestC = cr; best = candidates[ci]; }
      }
      root.style.setProperty('--md-sys-color-on-primary', best);
      root.style.setProperty('--md-sys-color-inverse-surface', '#23303f');
      root.style.setProperty('--md-sys-color-inverse-on-surface', '#eef1f5');
      root.style.setProperty('--md-sys-color-tertiary', mix(p.primary, p.accent, .45));
      root.style.setProperty('--amb-page', p.page);
      root.style.setProperty('--amb-surface', p.surface);
      root.style.setProperty('--amb-text', p.text);
      root.style.setProperty('--amb-border', p.border);
      var tc = hex2rgb(p.text);
      var lum = (tc[0] * 299 + tc[1] * 587 + tc[2] * 114) / 1000;
      root.setAttribute('data-ambient', lum > 140 ? 'dark' : 'light');
    }
    function solar(date) {
      var start = Date.UTC(date.getFullYear(), 0, 0);
      var n = Math.floor((date.getTime() - start) / 86400000);
      var g = 2 * Math.PI / 365 * (n - 1 + (12 - 12) / 24);
      var eq = 229.18 * (.000075 + .001868*Math.cos(g) - .032077*Math.sin(g) - .014615*Math.cos(2*g) - .040849*Math.sin(2*g));
      var decl = .006918 - .399912*Math.cos(g) + .070257*Math.sin(g) - .006758*Math.cos(2*g) + .000907*Math.sin(2*g) - .002697*Math.cos(3*g) + .00148*Math.sin(3*g);
      var lat = 35.6892 * Math.PI / 180, lon = 51.3890;
      var cosH = Math.cos(90.833 * Math.PI / 180) / (Math.cos(lat) * Math.cos(decl)) - Math.tan(lat) * Math.tan(decl);
      if (cosH < -1 || cosH > 1) return null;
      var h = Math.acos(cosH) * 180 / Math.PI;
      var midnight = Date.UTC(date.getFullYear(), date.getMonth(), date.getDate());
      var tz = 3.5 * 3600000;
      return {
        sunrise: midnight + (720 - 4 * (lon + h) - eq) * 60000 - tz,
        sunset:  midnight + (720 - 4 * (lon - h) - eq) * 60000 - tz
      };
    }
    function update() {
      var saved = 'auto';
      try { saved = localStorage.getItem(KEY) || 'auto'; } catch (e) {}
      if (root.getAttribute('data-auth') === 'guest') saved = 'light';
      if (saved !== 'auto') {
        root.removeAttribute('data-theme-phase');
        root.setAttribute('data-manual-theme', saved);
        apply(saved === 'dark' ? palettes.night : palettes.day);
        return;
      }
      root.removeAttribute('data-manual-theme');
      var now = new Date(), s = solar(now);
      if (!s) { root.setAttribute('data-theme-phase', 'day'); apply(palettes.day); return; }
      var t = now.getTime(), r = s.sunrise, x = s.sunset, p, phase;
      if (t < r - 75*60000 || t > x + 45*60000) { p = palettes.night; phase = 'night'; }
      /* از ترکیب میانی RGB خودداری میشود: پالت هر فاز ثابت است تا رنگ خاکستری میانی ایجاد نشود */
      else if (t < r + 30*60000) { p = palettes.dawn; phase='dawn'; }
      else if (t < x - 60*60000) { p = palettes.day; phase='day'; }
      else if (t < x) { p = palettes.golden; phase='golden'; }
      else { p = palettes.dusk; phase='dusk'; }
      root.setAttribute('data-theme-phase', phase);
      apply(p);
    }
    var themeBtns = document.querySelectorAll('[data-theme-menu]');
    function label() { return pref === 'auto' ? 'خودکار' : (pref === 'light' ? 'روشن' : 'تیره'); }
    function syncThemeButtons() {
      for (var i = 0; i < themeBtns.length; i++) {
        var b = themeBtns[i];
        var full = b.textContent.indexOf('تم:') === 0;
        b.textContent = full ? 'تم: ' + label() : 'تم';
        b.title = 'تم: ' + label();
      }
    }
    for (var bi = 0; bi < themeBtns.length; bi++) {
      themeBtns[bi].addEventListener('click', function () {
        pref = pref === 'auto' ? 'light' : (pref === 'light' ? 'dark' : 'auto');
        try { localStorage.setItem(KEY, pref); } catch (e) {}
        syncThemeButtons();
        update();
      });
    }
    syncThemeButtons();
    update();
    setInterval(update, 30 * 60 * 1000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) update(); });
  })();
});