import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { dirname, isAbsolute, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const scriptPath = fileURLToPath(import.meta.url);
const scriptDirectory = dirname(scriptPath);
const projectRoot = resolve(scriptDirectory, '..');
const phpProbe = spawnSync('php', ['--version'], { cwd: projectRoot, stdio: 'ignore' });
const phpAvailable = !phpProbe.error;

let repositoryRoot;
try {
  repositoryRoot = execFileSync('git', ['rev-parse', '--show-toplevel'], {
    cwd: projectRoot,
    encoding: 'utf8',
  }).trim();
} catch {
  console.error('CI checks must run from inside the Git repository.');
  process.exit(1);
}

const projectPath = relative(repositoryRoot, projectRoot).split(sep).join('/');
const failures = [];
let checkedSourceFiles = 0;

function reportFailure(message) {
  failures.push(message);
  console.error(`FAIL: ${message}`);
}

function projectFile(path) {
  return resolve(projectRoot, path);
}

function checkLocalHtmlReferences() {
  const pages = ['index.html', 'store.html', 'login.html', 'admin.html'];

  for (const page of pages) {
    const pagePath = projectFile(page);
    if (!existsSync(pagePath)) continue;

    const html = readFileSync(pagePath, 'utf8');
    for (const match of html.matchAll(/\b(?:src|href)\s*=\s*["']([^"']+)["']/gi)) {
      const reference = match[1].trim();
      if (!reference || /^(?:[a-z][a-z\d+.-]*:|\/\/|#)/i.test(reference)) continue;

      let localReference;
      try {
        localReference = decodeURIComponent(reference.split(/[?#]/, 1)[0]);
      } catch {
        reportFailure(`${page} contains an invalid local URL: ${reference}`);
        continue;
      }
      if (!localReference) continue;

      const target = localReference.startsWith('/')
        ? resolve(projectRoot, `.${localReference}`)
        : resolve(dirname(pagePath), localReference);
      const pathFromRoot = relative(projectRoot, target);
      if (pathFromRoot === '..' || pathFromRoot.startsWith(`..${sep}`) || isAbsolute(pathFromRoot)) {
        reportFailure(`${page} links outside the website folder: ${reference}`);
      } else if (!existsSync(target)) {
        reportFailure(`${page} points to a missing local file: ${reference}`);
      }
    }
    checkedSourceFiles += 1;
  }
}

function runCheck(command, args, label) {
  const result = spawnSync(command, args, { cwd: repositoryRoot, stdio: 'inherit' });
  if (result.error) {
    reportFailure(`${label}: ${result.error.message}`);
    return;
  }
  if (result.status !== 0) reportFailure(`${label} exited with status ${result.status ?? 'unknown'}.`);
}

function checkGitIgnore(path, shouldBeIgnored) {
  const result = spawnSync('git', ['check-ignore', '-q', '--no-index', '--', path], {
    cwd: repositoryRoot,
    stdio: 'ignore',
  });
  if (result.error) {
    reportFailure(`Could not check Git ignore rules for ${path}: ${result.error.message}`);
    return;
  }

  const isIgnored = result.status === 0;
  if (isIgnored !== shouldBeIgnored) {
    reportFailure(`${path} should ${shouldBeIgnored ? 'be ignored' : 'remain syncable'}.`);
  }
}

const javascriptFiles = [
  'server.mjs',
  'assets/script.js',
  'assets/storefront.js',
  'assets/login.js',
  'assets/admin.js',
  'scripts/ci-check.mjs',
].map(projectFile);

for (const file of javascriptFiles) {
  if (!existsSync(file)) continue;
  runCheck(process.execPath, ['--check', file], `JavaScript syntax (${relative(projectRoot, file)})`);
  const relativeName = relative(projectRoot, file).split(sep).join('/');
  if (relativeName !== 'scripts/ci-check.mjs') checkedSourceFiles += 1;
}

const phpFiles = [
  'config.example.php',
  'scripts/promote-admin.php',
  'api/admin-products.php',
  'api/auth.php',
  'api/bootstrap.php',
  'api/products.php',
  'api/session.php',
  'api/supplier-apis.php',
  'api/upload-product-image.php',
].map(projectFile);

if (phpAvailable) {
  for (const file of phpFiles) {
    if (!existsSync(file)) continue;
    runCheck('php', ['-l', file], `PHP syntax (${relative(projectRoot, file)})`);
    checkedSourceFiles += 1;
  }
} else if (phpProbe.error?.code === 'ENOENT' && process.env.CI !== 'true') {
  console.warn('SKIP: PHP syntax checks require PHP on the local PATH.');
} else {
  reportFailure(`PHP could not be started: ${phpProbe.error?.message || `exit status ${phpProbe.status}`}`);
}

checkLocalHtmlReferences();

const ignoredPaths = [
  'config.php',
  `${projectPath}/config.php`,
  `${projectPath}/local-demo-data/envici-demo.sqlite`,
  `${projectPath}/local-demo-data/envici-demo.sqlite-wal`,
  `${projectPath}/local-demo-data/credential.key`,
  `${projectPath}/uploads/products/ci-check-image.webp`,
  `${projectPath}/.env.local`,
  `${projectPath}/node_modules/example.js`,
];
for (const path of ignoredPaths) checkGitIgnore(path, true);

const syncablePaths = [
  `${projectPath}/index.html`,
  `${projectPath}/config.example.php`,
  `${projectPath}/database/schema.sql`,
  `${projectPath}/uploads/products/.htaccess`,
  `${projectPath}/.env.example`,
  `${projectPath}/scripts/ci-check.mjs`,
  `${projectPath}/scripts/secrets-check.mjs`,
  '.github/workflows/ci.yml',
];
for (const path of syncablePaths) checkGitIgnore(path, false);

if (checkedSourceFiles === 0) {
  console.log('No website source files are on this branch yet; application syntax and link checks will run when added.');
}

if (failures.length) {
  console.error(`\n${failures.length} CI check(s) failed.`);
  process.exit(1);
}

console.log(`\nCI checks passed (${checkedSourceFiles} source file(s) checked).`);
