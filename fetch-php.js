/* Downloads static PHP CLI binaries (two variants) at build/start time. */
const https = require('https');
const fs = require('fs');
const path = require('path');
const zlib = require('zlib');

const VARIANTS = [
  { out: 'php', url: 'https://dl.static-php.dev/static-php-cli/bulk/php-8.4.23-cli-linux-x86_64.tar.gz' },
  { out: 'php.gnu', url: 'https://dl.static-php.dev/static-php-cli/gnu-bulk/php-8.4.23-cli-linux-x86_64.tar.gz' },
];

const binDir = path.join(__dirname, 'bin');

function download(url, redirects) {
  redirects = redirects || 0;
  return new Promise((resolve, reject) => {
    https.get(url, (res) => {
      if ([301, 302, 307, 308].includes(res.statusCode) && res.headers.location && redirects < 5) {
        res.resume();
        resolve(download(new URL(res.headers.location, url).toString(), redirects + 1));
        return;
      }
      if (res.statusCode !== 200) {
        res.resume();
        reject(new Error('HTTP ' + res.statusCode + ' for ' + url));
        return;
      }
      const chunks = [];
      res.on('data', (c) => chunks.push(c));
      res.on('end', () => resolve(Buffer.concat(chunks)));
      res.on('error', reject);
    }).on('error', reject);
  });
}

function extractFromTar(tarBuf, wanted) {
  let off = 0;
  while (off + 512 <= tarBuf.length) {
    const name = tarBuf.toString('utf8', off, off + 100).replace(/\0.*$/, '');
    if (!name) break;
    const sizeStr = tarBuf.toString('utf8', off + 124, off + 136).replace(/\0.*$/, '').trim();
    const size = parseInt(sizeStr, 8) || 0;
    const dataStart = off + 512;
    if (path.basename(name) === wanted) return tarBuf.slice(dataStart, dataStart + size);
    off = dataStart + Math.ceil(size / 512) * 512;
  }
  return null;
}

(async () => {
  fs.mkdirSync(binDir, { recursive: true });
  for (const v of VARIANTS) {
    const out = path.join(binDir, v.out);
    if (fs.existsSync(out)) {
      console.log(v.out + ' already present');
      continue;
    }
    try {
      console.log('downloading ' + v.out + ' from ' + v.url);
      const gz = await download(v.url);
      const tar = zlib.gunzipSync(gz);
      const bin = extractFromTar(tar, 'php');
      if (!bin) throw new Error('php not found in archive');
      fs.writeFileSync(out, bin);
      try { fs.chmodSync(out, 0o755); } catch (e) {}
      console.log(v.out + ' ready:', bin.length);
    } catch (e) {
      console.error(v.out + ' download failed: ' + e.message);
      if (v.out === 'php') process.exit(1); // primary is required
    }
  }
})();
