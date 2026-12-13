/* مقداردهی اولیه تم PRE-PAINT — جلوگیری از نمایش لحظهای لایت مود */
(function () {
  'use strict';
  var root = document.documentElement;
  var pref = 'auto';
  try { pref = localStorage.getItem('mjz-theme') || 'auto'; } catch (e) {}
  if (['auto', 'light', 'dark'].indexOf(pref) === -1) pref = 'auto';
  /* مهمانها همیشه تم روشن میبینند؛ تغییر تم فقط برای هنرجوی واردشده است */
  if (root.getAttribute('data-auth') === 'guest') pref = 'light';

  /* تقریب سریع بر اساس ساعت تهران تا app.js محاسبه دقیق طلوع/غروب را جایگزین کند */
  var h = new Date().getHours();
  var dark = pref === 'dark' || (pref === 'auto' && (h < 6 || h >= 19));
  if (pref === 'light') dark = false;

  var day = {
    surface: '#ffffff', surfaceDim: '#e6e3d9', containerHigh: '#f2f1ea',
    text: '#1c2430', muted: '#566171', border: '#d7d3c5',
    primary: '#1e3d59', onPrimary: '#ffffff', primaryContainer: '#e3eaf2',
    inverseSurface: '#23303f', inverseOn: '#eef1f5'
  };
  var night = {
    surface: '#1a2431', surfaceDim: '#0b1018', containerHigh: '#232f3e',
    text: '#e8edf4', muted: '#aab6c5', border: '#46556b',
    primary: '#9ec3e2', onPrimary: '#000000', primaryContainer: '#24445e',
    inverseSurface: '#23303f', inverseOn: '#eef1f5'
  };
  var p = dark ? night : day;

  root.setAttribute('data-theme-phase', dark ? 'night' : 'day');
  root.setAttribute('data-ambient', dark ? 'dark' : 'light');
  if (pref !== 'auto') root.setAttribute('data-manual-theme', pref);
  else root.removeAttribute('data-manual-theme');

  root.style.setProperty('--md-sys-color-surface', p.surface);
  root.style.setProperty('--md-sys-color-surface-container', p.surface);
  root.style.setProperty('--md-sys-color-surface-container-lowest', p.surface);
  root.style.setProperty('--md-sys-color-surface-container-low', p.surfaceDim);
  root.style.setProperty('--md-sys-color-surface-container-high', p.containerHigh);
  root.style.setProperty('--md-sys-color-surface-dim', p.surfaceDim);
  root.style.setProperty('--md-sys-color-on-surface', p.text);
  root.style.setProperty('--md-sys-color-on-surface-variant', p.muted);
  root.style.setProperty('--md-sys-color-outline', p.border);
  root.style.setProperty('--md-sys-color-outline-variant', p.border);
  root.style.setProperty('--md-sys-color-primary', p.primary);
  root.style.setProperty('--md-sys-color-on-primary', p.onPrimary);
  root.style.setProperty('--md-sys-color-primary-container', p.primaryContainer);
  root.style.setProperty('--md-sys-color-inverse-surface', p.inverseSurface);
  root.style.setProperty('--md-sys-color-inverse-on-surface', p.inverseOn);
  root.classList.add('theme-ready');

  /* ایمنی: اگر اسکریپت اصلی یا فونتها گیر کردند، لودینگ بیش از ۳٫۵ ثانیه نماند */
  setTimeout(function () { root.classList.add('loader-done'); }, 3500);
})();
