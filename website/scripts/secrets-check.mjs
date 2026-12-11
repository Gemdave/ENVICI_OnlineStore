import { createDecipheriv } from 'node:crypto';
import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, extname, relative, resolve, sep } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import { fileURLToPath } from 'node:url';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const repositoryRoot = execFileSync('git', ['rev-parse', '--show-toplevel'], {
  cwd: projectRoot,
  encoding: 'utf8',
}).trim();
const scanner = process.env.GITLEAKS_BIN || 'gitleaks';
const findings = [];
const failures = [];
const sourceExtensions = new Set(['.css', '.html', '.js', '.mjs', '.php']);

function repoPath(path) {
  return relative(repositoryRoot, path).split(sep).join('/');
}

function checkIgnored(path) {
  const name = repoPath(path);
  const result = spawnSync('git', ['check-ignore', '-q', '--no-index', '--', name], {
    cwd: repositoryRoot,
    stdio: 'ignore',
  });
  if (result.error || result.status !== 0) {
    failures.push(`Private file is not confirmed Git-ignored: ${name}`);
    return false;
  }
  return true;
}

function scan(args, input) {
  const result = spawnSync(scanner, args, {
    cwd: repositoryRoot,
    input,
    encoding: 'utf8',
    maxBuffer: 8 * 1024 * 1024,
  });
  if (result.error) {
    failures.push(`Gitleaks could not scan a target: ${result.error.message}`);
    return 'error';
  }
  if (result.status === 0) return 'clean';
  if (result.status === 1) return 'finding';
  failures.push(`Gitleaks scan failed with status ${result.status ?? 'unknown'} (scanner output suppressed).`);
  return 'error';
}

function walkCode(directory, result = []) {
  if (!existsSync(directory)) return result;
  for (const entry of readdirSync(directory, { withFileTypes: true })) {
    const path = resolve(directory, entry.name);
    if (entry.isDirectory()) walkCode(path, result);
    else if (entry.isFile() && sourceExtensions.has(extname(entry.name).toLowerCase())) result.push(path);
  }
  return result;
}

function scanSource(path) {
  if (scan(['dir', '--redact=100', '--no-banner', path]) === 'finding') {
    findings.push({ kind: 'source', path: repoPath(path) });
  }
}

function scanPrivate(path) {
  if (!checkIgnored(path)) return;
  if (scan(['dir', '--redact=100', '--no-banner', path]) === 'finding') {
    findings.push({ kind: 'private', path: repoPath(path) });
  }
}

function environmentFiles(directory) {
  if (!existsSync(directory)) return [];
  return readdirSync(directory, { withFileTypes: true })
    .filter((entry) => entry.isFile() && entry.name !== '.env.example' && /^\.env(?:$|\.)/.test(entry.name))
    .map((entry) => resolve(directory, entry.name));
}

function scanStoredSupplierCredentials() {
  const dataDirectory = resolve(projectRoot, 'local-demo-data');
  const databasePath = resolve(dataDirectory, 'envici-demo.sqlite');
  const keyPath = resolve(dataDirectory, 'credential.key');
  if (!existsSync(databasePath)) return 0;
  if (!checkIgnored(databasePath)) return 0;
  if (!existsSync(keyPath)) {
    failures.push('The local demo database exists, but its encryption key is missing; stored supplier credentials could not be scanned.');
    return 0;
  }
  if (!checkIgnored(keyPath)) return 0;

  const key = Buffer.from(readFileSync(keyPath, 'utf8').trim(), 'base64');
  if (key.length !== 32) {
    failures.push('The local demo credential encryption key has an invalid format.');
    key.fill(0);
    return 0;
  }

  let db;
  try {
    db = new DatabaseSync(databasePath, { readOnly: true });
    const hasTable = db.prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name='supplier_apis'").get();
    if (!hasTable) {
      failures.push('The local demo database does not contain the expected supplier credential table.');
      return 0;
    }
    const rows = db.prepare('SELECT api_key_ciphertext, api_key_iv, api_key_tag FROM supplier_apis WHERE api_key_ciphertext IS NOT NULL').all();
    let inspected = 0;
    for (const row of rows) {
      let plaintext;
      try {
        const decipher = createDecipheriv('aes-256-gcm', key, row.api_key_iv);
        decipher.setAuthTag(row.api_key_tag);
        plaintext = Buffer.concat([decipher.update(row.api_key_ciphertext), decipher.final()]);
        if (scan(['stdin', '--redact=100', '--no-banner'], plaintext.toString('utf8')) === 'finding') {
          findings.push({ kind: 'private-api', path: 'encrypted supplier API credential (value withheld)' });
        }
        inspected += 1;
      } catch {
        failures.push('A stored supplier credential could not be decrypted and scanned.');
      } finally {
        plaintext?.fill(0);
      }
    }
    return inspected;
  } catch {
    failures.push('The local supplier credential store could not be inspected; database contents were not printed.');
    return 0;
  } finally {
    db?.close();
    key.fill(0);
  }
}

const sourceFiles = new Set([
  '.gitignore',
  '.env.example',
  '.github/workflows/ci.yml',
  'website/.htaccess',
  'website/.env.example',
  'website/admin.html',
  'website/config.example.php',
  'website/database/schema.sql',
  'website/login.html',
  'website/server.mjs',
]);
for (const directory of ['api', 'assets', 'scripts']) {
  for (const path of walkCode(resolve(projectRoot, directory))) sourceFiles.add(repoPath(path));
}
for (const name of sourceFiles) {
  const path = resolve(repositoryRoot, name);
  if (existsSync(path) && statSync(path).isFile()) scanSource(path);
}

const privateFiles = new Set([
  resolve(repositoryRoot, 'config.php'),
  resolve(projectRoot, 'config.php'),
  resolve(projectRoot, 'local-demo-data', 'credential.key'),
]);
for (const directory of [repositoryRoot, projectRoot]) {
  for (const path of environmentFiles(directory)) privateFiles.add(path);
}
for (const path of privateFiles) {
  if (existsSync(path) && statSync(path).isFile()) scanPrivate(path);
}

const supplierCredentialsInspected = scanStoredSupplierCredentials();
const sourceFindings = findings.filter((finding) => finding.kind === 'source');
const privateFindings = findings.length - sourceFindings.length;
if (sourceFindings.length) {
  console.error(`Secret-like patterns detected in ${sourceFindings.length} website source file(s); values were withheld.`);
  for (const finding of sourceFindings) console.error(`  ${finding.path}`);
}
if (privateFindings) {
  console.log(`Secret-like patterns found in ${privateFindings} Git-ignored private credential store(s); values were withheld.`);
}
if (failures.length) {
  for (const failure of failures) console.error(`FAIL: ${failure}`);
  process.exit(1);
}
if (sourceFindings.length) process.exit(1);

console.log(`Secret scan passed. Supplier API credentials inspected: ${supplierCredentialsInspected}. Values were never printed.`);
console.log('Scope excludes product/pricelist content and Git history.');
