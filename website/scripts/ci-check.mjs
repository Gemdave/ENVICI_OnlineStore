import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { dirname, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const repositoryRoot = execFileSync('git', ['rev-parse', '--show-toplevel'], {
  cwd: projectRoot,
  encoding: 'utf8',
}).trim();
const failures = [];
let checked = 0;

function fail(message) {
  failures.push(message);
  console.error(`FAIL: ${message}`);
}

function check(command, args, label) {
  const result = spawnSync(command, args, { cwd: repositoryRoot, stdio: 'inherit' });
  if (result.error) fail(`${label}: ${result.error.message}`);
  else if (result.status !== 0) fail(`${label} exited with status ${result.status ?? 'unknown'}.`);
  else checked += 1;
}

const jsFiles = [
  'server.mjs',
  'assets/admin.js',
  'assets/login.js',
  'assets/script.js',
  'assets/storefront.js',
  'scripts/ci-check.mjs',
  'scripts/secrets-check.mjs',
].map((file) => resolve(projectRoot, file));
for (const file of jsFiles) {
  if (existsSync(file)) check(process.execPath, ['--check', file], `JavaScript syntax (${relative(projectRoot, file)})`);
}

const phpProbe = spawnSync('php', ['--version'], { cwd: projectRoot, stdio: 'ignore' });
if (!phpProbe.error) {
  const phpFiles = [
    'config.example.php',
    'api/admin-products.php',
    'api/auth.php',
    'api/bootstrap.php',
    'api/products.php',
    'api/session.php',
    'api/supplier-apis.php',
    'api/upload-product-image.php',
    'scripts/promote-admin.php',
  ].map((file) => resolve(projectRoot, file));
  for (const file of phpFiles) {
    if (existsSync(file)) check('php', ['-l', file], `PHP syntax (${relative(projectRoot, file)})`);
  }
} else if (phpProbe.error.code === 'ENOENT' && process.env.CI !== 'true') {
  console.warn('SKIP: PHP lint requires PHP on the local PATH. CI installs PHP before running this check.');
} else {
  fail(`PHP could not be started: ${phpProbe.error.message}`);
}

function checkIgnored(path, shouldBeIgnored) {
  const result = spawnSync('git', ['check-ignore', '-q', '--no-index', '--', path], {
    cwd: repositoryRoot,
    stdio: 'ignore',
  });
  if (result.error) return fail(`Could not check ignore rule for ${path}: ${result.error.message}`);
  if ((result.status === 0) !== shouldBeIgnored) {
    fail(`${path} should ${shouldBeIgnored ? 'be ignored' : 'remain syncable'}.`);
  } else checked += 1;
}

const sitePath = relative(repositoryRoot, projectRoot).split(sep).join('/');
for (const path of [
  'config.php',
  `${sitePath}/config.php`,
  `${sitePath}/.env.local`,
  `${sitePath}/local-demo-data/envici-demo.sqlite`,
  `${sitePath}/local-demo-data/credential.key`,
  `${sitePath}/uploads/products/ci-check-image.webp`,
]) checkIgnored(path, true);
for (const path of [
  `${sitePath}/config.example.php`,
  `${sitePath}/database/schema.sql`,
  `${sitePath}/.env.example`,
  `${sitePath}/uploads/products/.htaccess`,
  `${sitePath}/scripts/ci-check.mjs`,
  `${sitePath}/scripts/secrets-check.mjs`,
  '.github/workflows/ci.yml',
]) checkIgnored(path, false);

if (failures.length) {
  console.error(`\n${failures.length} CI check(s) failed.`);
  process.exit(1);
}
console.log(`\nCI checks passed (${checked} syntax and repository checks).`);
