#!/usr/bin/env node
/**
 * Static server without dependencies, for phase 2.
 *
 * Usage: cd /tmp && ROOT=/path/to/site nohup node /path/serve.js > /tmp/serve.log 2>&1 &
 *
 * Start it from /tmp: macOS can refuse a protected current directory with
 * "EPERM: operation not permitted, uv_cwd". ROOT can point anywhere.
 */
const http = require('http');
const fs = require('fs');
const path = require('path');

const ROOT = process.env.ROOT || path.join(__dirname, '..', 'site');
const PORT = Number(process.env.PORT || 4321);

const TYPES = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.webp': 'image/webp',
  '.woff2': 'font/woff2'
};

const ROOT_ABS = path.resolve(ROOT);

const server = http.createServer((req, res) => {
  // a malformed percent sign in the URL must not kill the server
  let rel;
  try { rel = decodeURIComponent(req.url.split('?')[0]); }
  catch (e) { res.writeHead(400, { 'Content-Type': 'text/plain' }); return res.end('400'); }

  const file = path.join(ROOT_ABS, rel === '/' ? 'index.html' : rel);

  // never serve outside the root; the trailing separator stops a sibling
  // folder with the same prefix (site vs siteX) from passing
  if (file !== ROOT_ABS && !file.startsWith(ROOT_ABS + path.sep)) {
    res.writeHead(403, { 'Content-Type': 'text/plain' });
    return res.end('403');
  }

  fs.readFile(file, (err, data) => {
    if (err) {
      res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
      return res.end('404: ' + rel);
    }
    res.writeHead(200, {
      'Content-Type': TYPES[path.extname(file)] || 'application/octet-stream',
      'Cache-Control': 'no-store'
    });
    res.end(data);
  });
});

// If the port is busy, try the next one instead of failing or killing its owner.
// The announced port is read from the server itself.
server.on('listening', () => {
  console.log('Mockup served at http://127.0.0.1:' + server.address().port + '  (root: ' + ROOT + ')');
});
function listen(port, retriesLeft) {
  server.once('error', (err) => {
    if (err.code === 'EADDRINUSE' && retriesLeft > 0) {
      console.log('Port ' + port + ' busy, trying ' + (port + 1));
      listen(port + 1, retriesLeft - 1);
    } else { throw err; }
  });
  server.listen(port, '127.0.0.1');
}
listen(PORT, 20);
