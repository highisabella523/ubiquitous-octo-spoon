const http = require('http');
const { spawn, execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const APP_PORT = parseInt(process.env.PORT || '3000', 10);
const EXTRA_PORTS = [3000, 8080].filter((p) => p !== APP_PORT);
const POOL_SIZE = Math.max(1, parseInt(process.env.PHP_POOL || '3', 10));
const BASE_PHP_PORT = 8091;
const root = path.join(__dirname, 'public');
const binDir = path.join(__dirname, 'bin');

if (!fs.existsSync(path.join(binDir, 'php'))) {
  console.log('php binary missing, fetching now...');
  execFileSync(process.execPath, [path.join(__dirname, 'fetch-php.js')], { stdio: 'inherit' });
}

try {
  fs.mkdirSync('/tmp/php-sessions', { recursive: true });
} catch (e) {}

// The runtime filesystem is read-only: keep writable app data in /tmp.
try {
  if (!fs.existsSync('/tmp/_private')) {
    fs.cpSync(path.join(root, '_private'), '/tmp/_private', { recursive: true });
  }
} catch (e) {
  console.error('private dir setup failed:', e.message);
}

const diag = {
  startedAt: new Date().toISOString(),
  pool: [],
  current: null,
  lastExit: null,
  listening: false,
};

let variantIndex = 0;
const variants = ['php', 'php.gnu'].filter((v) => fs.existsSync(path.join(binDir, v)));

diag.variants = variants.map((v) => {
  try {
    const out = execFileSync(path.join(binDir, v), ['-v'], { encoding: 'utf8', timeout: 15000, stdio: ['ignore', 'pipe', 'pipe'] });
    return { variant: v, ok: true, version: out.split('\n')[0] };
  } catch (e) {
    return { variant: v, ok: false, error: String(e.message || e).slice(0, 300) };
  }
});

function phpArgs(port) {
  return [
    '-d', 'opcache.enable_cli=0',
    '-d', 'session.save_path=/tmp/php-sessions',
    '-d', 'upload_max_filesize=64M',
    '-d', 'post_max_size=64M',
    '-d', 'memory_limit=256M',
    '-d', 'variables_order=EGPCS',
    '-d', 'display_errors=0',
    '-d', 'log_errors=1',
    '-d', 'error_log=/tmp/php-error.log',
    '-S', `127.0.0.1:${port}`,
    '-t', root,
    path.join(root, 'php-router.php'),
  ];
}

const pool = [];
for (let i = 0; i < POOL_SIZE; i++) {
  pool.push({ index: i, port: BASE_PHP_PORT + i, child: null, alive: false, restarts: 0 });
}

function startPhpInstance(inst) {
  if (inst.child) return;
  const variant = variants[variantIndex % variants.length];
  const phpBin = path.join(binDir, variant);
  const child = spawn(phpBin, phpArgs(inst.port), { stdio: ['ignore', 'inherit', 'inherit'], env: process.env });
  inst.child = child;
  inst.alive = true;
  inst.variant = variant;
  console.log(`php[${inst.index}] started on ${inst.port} (${variant})`);
  child.on('exit', (code, signal) => {
    inst.child = null;
    inst.alive = false;
    inst.restarts += 1;
    diag.lastExit = { port: inst.port, code, signal, at: new Date().toISOString(), restarts: inst.restarts };
    console.error(`php[${inst.index}] exited: ${code} ${signal}`);
    if (signal === 'SIGSEGV' && inst.restarts <= variants.length) variantIndex += 1;
    setTimeout(() => startPhpInstance(inst), Math.min(1000 * inst.restarts, 5000));
  });
}

pool.forEach(startPhpInstance);

process.on('exit', () => {
  pool.forEach((inst) => {
    try { if (inst.child) inst.child.kill(); } catch (e) {}
  });
});

// Edge TLS is terminated by the hosting platform. Never serve app content over HTTP.
function securityRedirect(req, res) {
  const host = String(req.headers.host || '').split(':')[0].toLowerCase();
  if (!['quiz.hesabdari.cv', 'www.quiz.hesabdari.cv'].includes(host)) return false;

  const forwardedProto = String(req.headers['x-forwarded-proto'] || '').split(',')[0].trim().toLowerCase();
  const cfVisitor = String(req.headers['cf-visitor'] || '');
  const secure = req.socket.encrypted || (cfVisitor ? /"scheme"\s*:\s*"https"/i.test(cfVisitor) : forwardedProto === 'https');
  const targetUrl = new URL(req.url || '/', 'https://www.quiz.hesabdari.cv');
  const target = `https://www.quiz.hesabdari.cv${targetUrl.pathname}${targetUrl.search}${targetUrl.hash}`;
  const safeTarget = target.replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));

  if (!secure) {
    res.writeHead(426, { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'no-store' });
    res.end(`<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>اتصال ناامن</title><body style="font-family:system-ui,sans-serif;max-width:38rem;margin:12vh auto;padding:1.5rem;line-height:1.9"><h1>اتصال ناامن است</h1><p>این سایت فقط از طریق HTTPS در دسترس است. برای ادامه، اتصال امن را باز کنید.</p><a href="${safeTarget}" style="display:inline-block;padding:.75rem 1.2rem;background:#14532d;color:white;border-radius:.6rem;text-decoration:none">بازگشت به اتصال امن</a></body></html>`);
    return true;
  }

  res.setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
  if (host !== 'www.quiz.hesabdari.cv') {
    res.writeHead(308, { location: target, 'cache-control': 'no-store' });
    res.end();
    return true;
  }
  return false;
}

// Fast health response for platform probes (they use a Go HTTP client).
function isProbe(req) {
  const ua = String(req.headers['user-agent'] || '');
  return req.method === 'GET' && (req.url === '/' || req.url === '/healthz' || req.url === '/health') && (!ua || /go-http-client|kube-probe|health/i.test(ua));
}

let rr = 0;

function proxyTo(inst, req, res, onFail) {
  const p = http.request(
    { host: '127.0.0.1', port: inst.port, path: req.url, method: req.method, headers: req.headers },
    (pres) => {
      res.writeHead(pres.statusCode, pres.headers);
      pres.pipe(res);
    }
  );
  p.on('error', (e) => {
    if (onFail) onFail(e);
    else {
      res.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
      res.end('PHP backend unavailable: ' + e.message);
    }
  });
  req.pipe(p);
}

function proxy(req, res) {
  if (isProbe(req)) {
    res.writeHead(200, { 'content-type': 'text/plain; charset=utf-8' });
    res.end('ok');
    return;
  }
  if (securityRedirect(req, res)) return;
  const alive = pool.filter((p) => p.alive);
  if (!alive.length) {
    res.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
    res.end('PHP backend unavailable: no live instance');
    return;
  }
  const first = alive[rr++ % alive.length];
  const fallback = alive.find((p) => p !== first);
  proxyTo(first, req, res, fallback ? () => proxyTo(fallback, req, res, null) : null);
}

const server = http.createServer(proxy);
server.listen(APP_PORT, () => {
  diag.listening = true;
  console.log('listening on ' + APP_PORT);
});
EXTRA_PORTS.forEach((port) => {
  const s = http.createServer(proxy);
  s.listen(port, () => console.log('also listening on ' + port));
});
