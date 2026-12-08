import { createDecipheriv } from 'node:crypto';
import { spawnSync, execFileSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, extname, relative, resolve, sep } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import { fileURLToPath } from 'node:url';

const scriptDirectory = dirname(fileURLToPath(import.meta.url));
const projectRoot = resolve(scriptDirectory, '..');
const repositoryRoot = execFileSync('git', ['rev-parse', '--show-toplevel'], {
  cwd: projectRoot,
  encoding: 'utf8',
}).trim();
const projectPath = relative(repositoryRoot, projectRoot).split(sep).join('/');
const scanner = process.env.GITLEAKS_BIN || 'gitleaks';
const findings = [];
const failures = [];
const sourceExtensions = new Set(['.css', '.html', '.js', '.mjs', '.php']);
const codeDirectories = ['api', 'assets', 'scripts'].map((directory) => resolve(projectRoot, directory));

function relativeToRepository(path) {
  return relative(repositoryRoot, path).split(sep).join('/');
}

function collectCodeFiles(directory, output = []) {
  if (!existsSync(directory)) return output;
  for (const entry of readdirSync(directory, { withFileTypes: true })) {
    const path = resolve(directory, entry.name);
    if (entry.isDirectory()) collectCodeFiles(path, output);
    else if (entry.isFile() && sourceExtensions.has(extname(entry.name).toLowerCase())) output.push(path);
  }
  return output;
}

function checkIgnored(path) {
  const relativePath = relativeToRepository(path);
  const result = spawnSync('git', ['check-ignore', '-q', '--no-index', '--', relativePath], {
    cwd: repositoryRoot,
    stdio: 'ignore',
  });
  if (result.error || result.status !== 0) {
    failures.push(`Private file is not confirmed Git-ignored: ${relativePath}`);
    return false;
  }
  return true;
}

function runGitleaks(args, input) {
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

function scanSourceFile(path) {
  const status = runGitleaks(['dir', '--redact=100', '--no-banner', path]);
  if (status === 'finding') findings.push(`Source file: ${relativeToRepository(path)}`);
}

function scanPrivateFile(path) {
  if (!checkIgnored(path)) return;
  const status = runGitleaks(['dir', '--redact=100', '--no-banner', path]);
  if (status === 'finding') findings.push(`Git-ignored private store: ${relativeToRepository(path)}`);
}

function findEnvironmentFiles(directory) {
  if (!existsSync(directory)) return [];
  return readdirSync(directory, { withFileTypes: true })
    .filter((entry) => entry.isFile() && entry.name !== '.env.example' && /^\.env(?:$|\.)/.test(entry.name))
    .map((entry) => resolve(directory, entry.name));
}

function inspectEncryptedSupplierCredentials() {
  const databasePath = resolve(projectRoot, 'local-demo-data', 'envici-demo.sqlite');
  const keyPath = resolve(projectRoot, 'local-demo-data', 'credential.key');
  if (!existsSync(databasePath)) return 0;

  checkIgnored(databasePath);
  if (!existsSync(keyPath)) {
    failures.push('The local demo database exists, but its encryption key is missing; stored supplier credentials could not be scanned.');
    return 0;
  }
  checkIgnored(keyPath);

  const encodedKey = readFileSync(keyPath, 'utf8').trim();
  const key = Buffer.from(encodedKey, 'base64');
  if (key.length !== 32) {
    failures.push('The local demo credential encryption key has an invalid format.');
    return 0;
  }

  let database;
  try {
    database = new DatabaseSync(databasePath, { readOnly: true });
    const table = database.prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'supplier_apis'").get();
    if (!table) {
      failures.push('The local demo database does not contain the expected supplier credential table.');
      return 0;
    }

    const credentials = database.prepare(`
      SELECT api_key_ciphertext, api_key_iv, api_key_tag
      FROM supplier_apis
      WHERE api_key_ciphertext IS NOT NULL
    `).all();
    let inspected = 0;

    for (const credential of credentials) {
      let plaintext;
      try {
        const decipher = createDecipheriv('aes-256-gcm', key, credential.api_key_iv);
        decipher.setAuthTag(credential.api_key_tag);
        plaintext = Buffer.concat([decipher.update(credential.api_key_ciphertext), decipher.final()]);
      } catch {
        failures.push('A stored supplier credential could not be decrypted for secret scanning.');
        continue;
      }

      const status = runGitleaks(['stdin', '--redact=100', '--no-banner'], plaintext.toString('utf8'));
      if (status === 'finding') findings.push('An encrypted supplier credential matched a known secret pattern (value withheld).');
      inspected += 1;
      plaintext.fill(0);
    }
    return inspected;
  } catch {
    failures.push('The local supplier credential store could not be inspected; database contents were not printed.');
    return 0;
  } finally {
    database?.close();
    key.fill(0);
  }
}

const sourceFiles = new Set([
  '.gitignore',
  '.gitattributes',
  '.github/workflows/ci.yml',
  'website/.htaccess',
  'website/admin.html',
  'website/config.example.php',
  'website/database/schema.sql',
  'website/.env.example',
  'website/index.html',
  'website/login.html',
  'website/server.mjs',
  'website/store.html',
]);

for (const directory of codeDirectories) {
  for (const file of collectCodeFiles(directory)) sourceFiles.add(relativeToRepository(file));
}

for (const relativePath of sourceFiles) {
  const path = resolve(repositoryRoot, relativePath);
  if (existsSync(path) && statSync(path).isFile()) scanSourceFile(path);
}

const privateFiles = new Set([
  resolve(repositoryRoot, 'config.php'),
  resolve(projectRoot, 'config.php'),
  resolve(projectRoot, 'local-demo-data', 'credential.key'),
]);
for (const directory of [repositoryRoot, projectRoot]) {
  for (const path of findEnvironmentFiles(directory)) privateFiles.add(path);
}
for (const path of privateFiles) {
  if (existsSync(path) && statSync(path).isFile()) scanPrivateFile(path);
}

const apiCredentialsInspected = inspectEncryptedSupplierCredentials();

if (findings.length) {
  const sourceFindings = findings.filter((finding) => finding.startsWith('Source file:'));
  const privateFindings = findings.length - sourceFindings.length;
  if (sourceFindings.length) {
    console.error(`Secret-like patterns detected in ${sourceFindings.length} website source target(s). Scanner values were withheld.`);
    for (const finding of sourceFindings) console.error(`  ${finding}`);
  }
  if (privateFindings) {
    console.log(`Secret-like patterns were detected in ${privateFindings} Git-ignored private credential store(s); values were withheld.`);
  }
}

if (failures.length) {
  for (const failure of failures) console.error(`FAIL: ${failure}`);
  process.exit(1);
}

if (findings.some((finding) => finding.startsWith('Source file:'))) process.exit(1);

console.log(`Secret scan passed for current website source and explicit private stores. Supplier credentials inspected: ${apiCredentialsInspected}. Values were never printed.`);
console.log('Scan scope excludes product/pricelist files and Git history.');
