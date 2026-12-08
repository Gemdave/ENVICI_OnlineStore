import { createServer } from 'node:http';
import { createCipheriv, createDecipheriv, createHash, createHmac, randomBytes, scrypt as scryptCallback, timingSafeEqual } from 'node:crypto';
import { DatabaseSync } from 'node:sqlite';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { existsSync, readFileSync } from 'node:fs';
import { extname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const root = fileURLToPath(new URL('.', import.meta.url));
const dataDirectory = join(root, 'local-demo-data');
const imageDirectory = join(root, 'uploads', 'products');
const port = Number(process.env.PORT || 4173);
const host = '127.0.0.1';
const sessionLifetime = 12 * 60 * 60;
const scrypt = promisify(scryptCallback);

await mkdir(dataDirectory, { recursive: true });
await mkdir(imageDirectory, { recursive: true });

const keyPath = join(dataDirectory, 'credential.key');
let encryptionKey;
if (existsSync(keyPath)) {
  encryptionKey = Buffer.from(readFileSync(keyPath, 'utf8').trim(), 'base64');
  if (encryptionKey.length !== 32) throw new Error('The local demo credential key is invalid.');
} else {
  encryptionKey = randomBytes(32);
  await writeFile(keyPath, `${encryptionKey.toString('base64')}\n`, { mode: 0o600, flag: 'wx' });
}

const db = new DatabaseSync(join(dataDirectory, 'envici-demo.sqlite'));
db.exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
db.exec(`
  CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    full_name TEXT NOT NULL,
    password_salt BLOB NOT NULL,
    password_hash BLOB NOT NULL,
    role TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS sessions (
    token_hash TEXT PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    csrf_token TEXT NOT NULL,
    expires_at INTEGER NOT NULL
  );
  CREATE TABLE IF NOT EXISTS auth_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    address_hash TEXT NOT NULL,
    attempted_at INTEGER NOT NULL
  );
  CREATE INDEX IF NOT EXISTS auth_attempts_lookup ON auth_attempts(email_hash, address_hash, attempted_at);
  CREATE INDEX IF NOT EXISTS auth_attempts_address_lookup ON auth_attempts(address_hash, attempted_at);
  CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    category TEXT NOT NULL,
    summary TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    image_url TEXT,
    is_published INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE INDEX IF NOT EXISTS products_storefront ON products(is_published, created_at);
  CREATE TABLE IF NOT EXISTS supplier_apis (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    provider TEXT NOT NULL,
    base_url TEXT NOT NULL,
    api_key_ciphertext BLOB NOT NULL,
    api_key_iv BLOB NOT NULL,
    api_key_tag BLOB NOT NULL,
    is_enabled INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
`);

const usersCount = db.prepare('SELECT COUNT(*) AS count FROM users').get().count;
if (usersCount === 0) {
  const adminEmail = 'admin@envici.local';
  const adminPassword = randomBytes(18).toString('base64url');
  await createUser(adminEmail, 'ENVICI Administrator', adminPassword, 'admin');
  console.log('\nFirst local demo administrator created:');
  console.log(`  Email:    ${adminEmail}`);
  console.log(`  Password: ${adminPassword}`);
  console.log('Save this password; it is printed only during first setup.\n');
}

function hashToken(token) {
  return createHash('sha256').update(token).digest('hex');
}

function hashForLimit(value) {
  return createHmac('sha256', encryptionKey).update(value).digest('hex');
}

async function createUser(email, fullName, password, role = 'customer') {
  const salt = randomBytes(16);
  const passwordHash = await scrypt(password, salt, 64);
  const result = db.prepare('INSERT INTO users (email, full_name, password_salt, password_hash, role) VALUES (?, ?, ?, ?, ?)')
    .run(email.toLowerCase(), fullName, salt, passwordHash, role);
  return Number(result.lastInsertRowid);
}

function json(res, status, payload, extraHeaders = {}) {
  const body = JSON.stringify(payload);
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(body),
    'Cache-Control': 'no-store, private',
    'X-Content-Type-Options': 'nosniff',
    'Referrer-Policy': 'same-origin',
    ...extraHeaders,
  });
  res.end(body);
}

function setCookie(res, token, clear = false) {
  const base = 'ENVICI_DEMO=';
  const value = clear ? `${base}; Max-Age=0; Path=/; HttpOnly; SameSite=Lax` : `${base}${token}; Max-Age=${sessionLifetime}; Path=/; HttpOnly; SameSite=Lax`;
  res.setHeader('Set-Cookie', value);
}

function readCookie(req, name) {
  const raw = req.headers.cookie || '';
  for (const part of raw.split(';')) {
    const index = part.indexOf('=');
    if (index < 0) continue;
    if (part.slice(0, index).trim() === name) return part.slice(index + 1).trim();
  }
  return '';
}

function newSession(userId = null) {
  const token = randomBytes(32).toString('base64url');
  const csrfToken = randomBytes(32).toString('base64url');
  const expiresAt = Math.floor(Date.now() / 1000) + sessionLifetime;
  db.prepare('INSERT INTO sessions (token_hash, user_id, csrf_token, expires_at) VALUES (?, ?, ?, ?)')
    .run(hashToken(token), userId, csrfToken, expiresAt);
  return { token, csrfToken, userId, expiresAt };
}

function getSession(req, res) {
  const rawToken = readCookie(req, 'ENVICI_DEMO');
  if (rawToken) {
    const found = db.prepare(`
      SELECT sessions.token_hash, sessions.user_id, sessions.csrf_token, sessions.expires_at,
             users.email, users.full_name, users.role
      FROM sessions LEFT JOIN users ON users.id = sessions.user_id
      WHERE sessions.token_hash = ? AND sessions.expires_at > ?
    `).get(hashToken(rawToken), Math.floor(Date.now() / 1000));
    if (found && (found.user_id === null || found.role)) {
      return {
        token: rawToken,
        tokenHash: found.token_hash,
        csrfToken: found.csrf_token,
        user: found.user_id === null ? null : { id: found.user_id, email: found.email, full_name: found.full_name, role: found.role },
      };
    }
    db.prepare('DELETE FROM sessions WHERE token_hash = ?').run(hashToken(rawToken));
  }
  const created = newSession();
  setCookie(res, created.token);
  return { ...created, tokenHash: hashToken(created.token), user: null };
}

function requireSameOrigin(req) {
  const origin = req.headers.origin;
  const hostHeader = req.headers.host;
  if (!origin || !hostHeader) throw httpError(403, 'Request origin could not be verified.');
  let originUrl;
  try { originUrl = new URL(origin); } catch { throw httpError(403, 'Request origin could not be verified.'); }
  const expectedHost = `http://${hostHeader}`;
  if (originUrl.origin !== new URL(expectedHost).origin) throw httpError(403, 'Request origin could not be verified.');
}

function requireCsrf(req, session) {
  const value = req.headers['x-csrf-token'] || '';
  if (!value || value !== session.csrfToken) throw httpError(403, 'Your session token expired. Refresh the page and try again.');
}

function requireAdmin(session) {
  if (!session.user) throw httpError(401, 'Sign in is required.');
  if (session.user.role !== 'admin') throw httpError(403, 'Administrator access is required.');
}

function httpError(status, message) {
  const error = new Error(message);
  error.status = status;
  return error;
}

async function bodyBuffer(req, limit = 1024 * 1024) {
  const chunks = [];
  let size = 0;
  for await (const chunk of req) {
    size += chunk.length;
    if (size > limit) throw httpError(413, 'The request is too large.');
    chunks.push(chunk);
  }
  return Buffer.concat(chunks, size);
}

async function jsonBody(req) {
  const buffer = await bodyBuffer(req);
  try { return buffer.length ? JSON.parse(buffer.toString('utf8')) : {}; }
  catch { throw httpError(400, 'The request body is invalid.'); }
}

function validString(value, label, maxLength, required = true) {
  const result = String(value ?? '').trim();
  if (required && !result) throw httpError(422, `Enter ${label}.`);
  if ([...result].length > maxLength) throw httpError(422, `${label[0].toUpperCase()}${label.slice(1)} is too long.`);
  return result;
}

function userSummary(user) {
  return user ? { id: user.id, email: user.email, full_name: user.full_name, role: user.role } : null;
}

function establishAuthenticatedSession(res, oldSession, userId) {
  if (oldSession?.tokenHash) db.prepare('DELETE FROM sessions WHERE token_hash = ?').run(oldSession.tokenHash);
  const created = newSession(userId);
  setCookie(res, created.token);
  return created;
}

async function authRequest(req, res, currentSession) {
  requireSameOrigin(req);
  requireCsrf(req, currentSession);
  const data = await jsonBody(req);

  if (data.action === 'logout') {
    db.prepare('DELETE FROM sessions WHERE token_hash = ?').run(currentSession.tokenHash);
    setCookie(res, '', true);
    json(res, 200, { ok: true });
    return;
  }

  const email = validString(data.email, 'a valid email address', 254).toLowerCase();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw httpError(422, 'Enter a valid email address.');
  const password = String(data.password ?? '');
  if (!password || password.length > 1024) throw httpError(422, 'Enter a valid password.');
  const now = Math.floor(Date.now() / 1000);
  const emailHash = hashForLimit(email);
  const addressHash = hashForLimit(req.socket.remoteAddress || 'local');
  db.prepare('DELETE FROM auth_attempts WHERE attempted_at < ?').run(now - 86400);

  if (data.action === 'signup') {
    if (password.length < 12) throw httpError(422, 'Use a password with at least 12 characters.');
    const name = validString(data.fullName, 'your name', 140);
    const count = db.prepare('SELECT COUNT(*) AS count FROM auth_attempts WHERE address_hash = ? AND attempted_at > ?').get(addressHash, now - 3600).count;
    if (count >= 10) throw httpError(429, 'Too many accounts were created from this connection. Try again later.');
    db.prepare('INSERT INTO auth_attempts (email_hash, address_hash, attempted_at) VALUES (?, ?, ?)').run(emailHash, addressHash, now);
    try {
      const id = await createUser(email, name, password);
      const session = establishAuthenticatedSession(res, currentSession, id);
      const user = db.prepare('SELECT id,email,full_name,role FROM users WHERE id = ?').get(id);
      json(res, 201, { user: userSummary(user), csrfToken: session.csrfToken });
    } catch (error) {
      if (String(error.message).includes('UNIQUE constraint failed')) throw httpError(409, 'An account with that email already exists.');
      throw error;
    }
    return;
  }

  if (data.action !== 'login') throw httpError(400, 'Unsupported account action.');
  const attempts = db.prepare('SELECT COUNT(*) AS count FROM auth_attempts WHERE email_hash = ? AND address_hash = ? AND attempted_at > ?').get(emailHash, addressHash, now - 900).count;
  if (attempts >= 8) throw httpError(429, 'Too many sign-in attempts. Wait 15 minutes and try again.');
  const user = db.prepare('SELECT id,email,full_name,role,password_salt,password_hash FROM users WHERE email = ? COLLATE NOCASE').get(email);
  const salt = user?.password_salt ?? Buffer.alloc(16, 1);
  const expected = user?.password_hash ?? Buffer.alloc(64, 1);
  const candidate = await scrypt(password, salt, 64);
  if (!user || !timingSafeEqual(candidate, expected)) {
    db.prepare('INSERT INTO auth_attempts (email_hash, address_hash, attempted_at) VALUES (?, ?, ?)').run(emailHash, addressHash, now);
    throw httpError(401, 'Email or password was not recognised.');
  }
  db.prepare('DELETE FROM auth_attempts WHERE email_hash = ? AND address_hash = ?').run(emailHash, addressHash);
  const session = establishAuthenticatedSession(res, currentSession, user.id);
  json(res, 200, { user: userSummary(user), csrfToken: session.csrfToken });
}

function productValues(data) {
  const name = validString(data.name, 'a product name', 140);
  const category = validString(data.category, 'a product category', 80);
  const summary = validString(data.summary, 'a short description', 220);
  const description = validString(data.description, 'a product description', 20000, false);
  const imageUrl = validString(data.imageUrl, 'a product image', 500, false);
  if (imageUrl && !/^\/uploads\/products\/[a-f0-9]{32}\.(png|jpg|webp)$/.test(imageUrl)) throw httpError(422, 'Choose a valid product image upload.');
  return { name, category, summary, description, imageUrl: imageUrl || null, isPublished: data.isPublished ? 1 : 0 };
}

function adminProducts(req, res, session, url) {
  requireAdmin(session);
  if (req.method === 'GET') {
    const products = db.prepare('SELECT id,name,category,summary,description,image_url,is_published,created_at,updated_at FROM products ORDER BY created_at DESC').all();
    json(res, 200, { products });
    return;
  }
  requireSameOrigin(req);
  requireCsrf(req, session);
  return jsonBody(req).then((data) => {
    if (req.method === 'PATCH') {
      const id = Number(data.id);
      if (!Number.isSafeInteger(id) || id < 1 || !('isPublished' in data)) throw httpError(422, 'Product status update is invalid.');
      const result = db.prepare('UPDATE products SET is_published = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?').run(data.isPublished ? 1 : 0, id);
      if (!result.changes) throw httpError(404, 'Product not found.');
      json(res, 200, { ok: true });
      return;
    }
    const values = productValues(data);
    if (req.method === 'POST') {
      const result = db.prepare('INSERT INTO products (name,category,summary,description,image_url,is_published) VALUES (?,?,?,?,?,?)')
        .run(values.name, values.category, values.summary, values.description, values.imageUrl, values.isPublished);
      json(res, 201, { id: Number(result.lastInsertRowid) });
      return;
    }
    if (req.method === 'PUT') {
      const id = Number(data.id);
      if (!Number.isSafeInteger(id) || id < 1) throw httpError(422, 'Product ID is invalid.');
      const result = db.prepare('UPDATE products SET name=?,category=?,summary=?,description=?,image_url=?,is_published=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')
        .run(values.name, values.category, values.summary, values.description, values.imageUrl, values.isPublished, id);
      if (!result.changes) throw httpError(404, 'Product not found.');
      json(res, 200, { ok: true });
      return;
    }
    throw httpError(405, 'Method not allowed.');
  });
}

function parseMultipartImage(body, contentType) {
  const boundaryMatch = /boundary=(?:"([^"]+)"|([^;]+))/i.exec(contentType || '');
  if (!boundaryMatch) throw httpError(400, 'Image upload format is invalid.');
  const boundary = Buffer.from(`--${(boundaryMatch[1] || boundaryMatch[2]).trim()}`);
  const separator = Buffer.from('\r\n\r\n');
  let cursor = 0;
  while (true) {
    const boundaryStart = body.indexOf(boundary, cursor);
    if (boundaryStart < 0) break;
    let headerStart = boundaryStart + boundary.length;
    if (body.subarray(headerStart, headerStart + 2).toString() === '--') break;
    if (body.subarray(headerStart, headerStart + 2).toString() === '\r\n') headerStart += 2;
    const headerEnd = body.indexOf(separator, headerStart);
    if (headerEnd < 0) break;
    const headers = body.subarray(headerStart, headerEnd).toString('utf8');
    const dataStart = headerEnd + separator.length;
    const dataEnd = body.indexOf(Buffer.concat([Buffer.from('\r\n'), boundary]), dataStart);
    if (dataEnd < 0) break;
    if (/content-disposition:\s*form-data;[^\r\n]*name="image"/i.test(headers)) {
      return body.subarray(dataStart, dataEnd);
    }
    cursor = dataEnd + 2;
  }
  throw httpError(422, 'Choose an image to upload.');
}

async function uploadProductImage(req, res, session) {
  requireAdmin(session);
  requireSameOrigin(req);
  requireCsrf(req, session);
  const body = await bodyBuffer(req, 6 * 1024 * 1024);
  const image = parseMultipartImage(body, req.headers['content-type']);
  if (image.length > 5 * 1024 * 1024) throw httpError(413, 'Product images must be 5 MB or smaller.');
  let extension;
  if (image.subarray(0, 8).equals(Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]))) extension = 'png';
  else if (image[0] === 0xff && image[1] === 0xd8 && image[2] === 0xff) extension = 'jpg';
  else if (image.subarray(0, 4).toString() === 'RIFF' && image.subarray(8, 12).toString() === 'WEBP') extension = 'webp';
  else throw httpError(422, 'Choose a PNG, JPG or WebP image.');
  const filename = `${randomBytes(16).toString('hex')}.${extension}`;
  await writeFile(join(imageDirectory, filename), image, { flag: 'wx' });
  json(res, 201, { imageUrl: `/uploads/products/${filename}` });
}

function encryptApiKey(value) {
  const iv = randomBytes(12);
  const cipher = createCipheriv('aes-256-gcm', encryptionKey, iv);
  cipher.setAAD(Buffer.from('ENVICI supplier API credential'));
  const ciphertext = Buffer.concat([cipher.update(value, 'utf8'), cipher.final()]);
  return { ciphertext, iv, tag: cipher.getAuthTag() };
}

function supplierConnections(req, res, session, url) {
  requireAdmin(session);
  if (req.method === 'GET') {
    const connections = db.prepare(`
      SELECT id,name,provider,base_url,is_enabled,(api_key_ciphertext IS NOT NULL) AS has_credential,created_at,updated_at
      FROM supplier_apis ORDER BY created_at DESC
    `).all();
    json(res, 200, { connections });
    return;
  }
  requireSameOrigin(req);
  requireCsrf(req, session);
  return jsonBody(req).then((data) => {
    if (req.method === 'DELETE') {
      const id = Number(data.id);
      if (!Number.isSafeInteger(id) || id < 1) throw httpError(422, 'Connection ID is invalid.');
      const result = db.prepare('DELETE FROM supplier_apis WHERE id = ?').run(id);
      if (!result.changes) throw httpError(404, 'API access was not found.');
      json(res, 200, { ok: true });
      return;
    }
    const name = validString(data.name, 'a connection name', 100);
    const provider = validString(data.provider, 'an API provider', 100);
    const baseUrl = validString(data.baseUrl, 'an API base URL', 500);
    let parsed;
    try { parsed = new URL(baseUrl); } catch { throw httpError(422, 'Enter a valid HTTPS API base URL.'); }
    if (parsed.protocol !== 'https:' || parsed.username || parsed.password) throw httpError(422, 'Enter a valid HTTPS API base URL without embedded credentials.');
    const apiKey = String(data.apiKey ?? '');
    if (apiKey.length > 4096) throw httpError(422, 'The API credential is too long.');
    const enabled = data.isEnabled ? 1 : 0;
    if (req.method === 'POST') {
      if (!apiKey) throw httpError(422, 'Enter the API key or token for this connection.');
      const secret = encryptApiKey(apiKey);
      const result = db.prepare('INSERT INTO supplier_apis (name,provider,base_url,api_key_ciphertext,api_key_iv,api_key_tag,is_enabled) VALUES (?,?,?,?,?,?,?)')
        .run(name, provider, baseUrl, secret.ciphertext, secret.iv, secret.tag, enabled);
      json(res, 201, { id: Number(result.lastInsertRowid) });
      return;
    }
    if (req.method !== 'PUT') throw httpError(405, 'Method not allowed.');
    const id = Number(data.id);
    if (!Number.isSafeInteger(id) || id < 1) throw httpError(422, 'Connection ID is invalid.');
    if (apiKey) {
      const secret = encryptApiKey(apiKey);
      const result = db.prepare('UPDATE supplier_apis SET name=?,provider=?,base_url=?,api_key_ciphertext=?,api_key_iv=?,api_key_tag=?,is_enabled=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')
        .run(name, provider, baseUrl, secret.ciphertext, secret.iv, secret.tag, enabled, id);
      if (!result.changes) throw httpError(404, 'API access was not found.');
    } else {
      const result = db.prepare('UPDATE supplier_apis SET name=?,provider=?,base_url=?,is_enabled=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')
        .run(name, provider, baseUrl, enabled, id);
      if (!result.changes) throw httpError(404, 'API access was not found.');
    }
    json(res, 200, { ok: true });
  });
}

function serveStatic(req, res, pathname) {
  const pages = new Set(['/', '/index.html', '/store.html', '/login.html', '/admin.html', '/assets/styles.css', '/assets/script.js', '/assets/login.js', '/assets/admin.js', '/assets/storefront.js', '/assets/ENVICI_Logo_Transparent.png']);
  let relativePath;
  if (pages.has(pathname)) relativePath = pathname === '/' ? 'index.html' : pathname.slice(1);
  else if (/^\/uploads\/products\/[a-f0-9]{32}\.(png|jpg|webp)$/.test(pathname)) relativePath = pathname.slice(1);
  else {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8', 'X-Content-Type-Options': 'nosniff' });
    res.end('Not found');
    return;
  }
  const file = resolve(root, relativePath);
  if (!file.startsWith(resolve(root) + '\\') && !file.startsWith(resolve(root) + '/')) {
    res.writeHead(404);
    res.end();
    return;
  }
  readFile(file).then((contents) => {
    const extension = extname(file).toLowerCase();
    const type = extension === '.html' ? 'text/html; charset=utf-8'
      : extension === '.css' ? 'text/css; charset=utf-8'
      : extension === '.js' ? 'text/javascript; charset=utf-8'
      : extension === '.png' ? 'image/png'
      : extension === '.jpg' ? 'image/jpeg'
      : extension === '.webp' ? 'image/webp' : 'application/octet-stream';
    res.writeHead(200, {
      'Content-Type': type,
      'X-Content-Type-Options': 'nosniff',
      'Referrer-Policy': 'same-origin',
      'X-Frame-Options': 'DENY',
      'Content-Security-Policy': "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'",
    });
    res.end(contents);
  }).catch(() => {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('Not found');
  });
}

const server = createServer(async (req, res) => {
  try {
    const url = new URL(req.url || '/', `http://${req.headers.host || `${host}:${port}`}`);
    const pathname = decodeURIComponent(url.pathname);
    res.setHeader('X-Content-Type-Options', 'nosniff');

    if (pathname === '/api/session.php' && req.method === 'GET') {
      const session = getSession(req, res);
      json(res, 200, { user: userSummary(session.user), csrfToken: session.csrfToken });
      return;
    }
    if (pathname === '/api/auth.php' && req.method === 'POST') {
      return await authRequest(req, res, getSession(req, res));
    }
    if (pathname === '/api/products.php' && req.method === 'GET') {
      const products = db.prepare('SELECT id,name,category,summary,description,image_url FROM products WHERE is_published = 1 ORDER BY created_at DESC').all();
      json(res, 200, { products });
      return;
    }
    if (pathname === '/api/admin-products.php' && ['GET', 'POST', 'PUT', 'PATCH'].includes(req.method)) {
      return await adminProducts(req, res, getSession(req, res), url);
    }
    if (pathname === '/api/upload-product-image.php' && req.method === 'POST') {
      return await uploadProductImage(req, res, getSession(req, res));
    }
    if (pathname === '/api/supplier-apis.php' && ['GET', 'POST', 'PUT', 'DELETE'].includes(req.method)) {
      return await supplierConnections(req, res, getSession(req, res), url);
    }
    if (req.method === 'GET' || req.method === 'HEAD') {
      serveStatic(req, res, pathname);
      return;
    }
    json(res, 405, { error: 'Method not allowed.' }, { Allow: 'GET, HEAD' });
  } catch (error) {
    const status = Number(error.status) || 500;
    if (status >= 500) console.error('Local demo request failed:', error.message);
    if (!res.headersSent) json(res, status, { error: status >= 500 ? 'The local demo could not complete that request.' : error.message });
    else res.end();
  }
});

server.listen(port, host, () => {
  console.log(`ENVICI local demo is running at http://${host}:${port}`);
  console.log('Only this computer can connect to the demo server. Press Ctrl+C to stop.');
});

process.on('SIGINT', () => {
  server.close(() => {
    db.close();
    process.exit(0);
  });
});
process.on('SIGTERM', () => {
  server.close(() => {
    db.close();
    process.exit(0);
  });
});
