// Serves the static build like Caddy on the server (server/Caddyfile.app): SPA fallback, gzip, the same security
// headers and CSP, and /wp-json proxied to the local WordPress. For e2e, axe and Lighthouse: http://localhost:3005.
import { createReadStream, existsSync, readFileSync, statSync } from 'node:fs'
import { createServer, request } from 'node:http'
import { extname, join, normalize } from 'node:path'
import { createGzip } from 'node:zlib'

const root = new URL('../.output/public/', import.meta.url).pathname
// Read per request: a rebuild changes the inline script hashes while the preview keeps running.
const csp = () => readFileSync(new URL('../.output/csp.txt', import.meta.url), 'utf8').trim()
const api = new URL(process.env.LUMI_API_TARGET ?? 'http://localhost:8082')
const port = Number(process.env.PORT ?? 3005)
const types = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.png': 'image/png', '.woff2': 'font/woff2', '.webmanifest': 'application/manifest+json', '.json': 'application/json' }
const security = {
  'X-Robots-Tag': 'noindex, nofollow',
  'X-Content-Type-Options': 'nosniff',
  'X-Frame-Options': 'DENY',
  'Referrer-Policy': 'strict-origin-when-cross-origin',
  'Permissions-Policy': 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
  'Cross-Origin-Opener-Policy': 'same-origin',
}

function file(path) {
  const clean = normalize(decodeURIComponent(path)).replace(/^(\.\.[/\\])+/, '')
  for (const candidate of [clean, join(clean, 'index.html')]) {
    const full = join(root, candidate)
    if (full.startsWith(root) && existsSync(full) && statSync(full).isFile()) return full
  }
  return join(root, '200.html') // SPA fallback
}

createServer((req, res) => {
  const url = new URL(req.url ?? '/', 'http://localhost')
  if (url.pathname.startsWith('/wp-json/')) {
    const upstream = request({ host: api.hostname, port: api.port, path: req.url, method: req.method, headers: { ...req.headers, host: req.headers.host } }, (r) => {
      res.writeHead(r.statusCode ?? 502, r.headers)
      r.pipe(res)
    })
    upstream.on('error', () => { res.writeHead(502).end() })
    req.pipe(upstream)
    return
  }
  const path = file(url.pathname)
  const immutable = url.pathname.startsWith('/_nuxt/')
  // Caddy compresses text (encode zstd gzip); without it Lighthouse would measure a slower page than the real one.
  const gzip = /\.(html|js|css|svg|webmanifest|json)$/.test(path) && /\bgzip\b/.test(req.headers['accept-encoding'] ?? '')
  res.writeHead(200, {
    ...(gzip ? { 'Content-Encoding': 'gzip', Vary: 'Accept-Encoding' } : {}),
    ...security,
    'Content-Security-Policy': csp(),
    'Content-Type': types[extname(path)] ?? 'application/octet-stream',
    'Cache-Control': immutable ? 'public, max-age=31536000, immutable' : 'no-cache',
  })
  const body = createReadStream(path)
  ;(gzip ? body.pipe(createGzip()) : body).pipe(res)
}).listen(port, () => console.log(`preview: http://localhost:${port} (API ${api.origin})`))
