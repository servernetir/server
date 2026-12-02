/* Prepare the independent open-source Chromium distribution in a private cache. */
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const {createRequire} = require('node:module');
const {pathToFileURL} = require('node:url');
const {createHash} = require('node:crypto');
const {spawnSync} = require('node:child_process');
const root = path.join(os.homedir(), '.local/share/servernet-araz-skills/approved-v1-20261202');
const temporary = path.join(root, 'chromium-tmp');
fs.mkdirSync(temporary, {recursive: true, mode: 0o700});
if (fs.lstatSync(temporary).isSymbolicLink()) throw new Error('Unsafe browser cache');
process.env.TMPDIR = temporary;
const requireTools = createRequire(path.join(root, 'javascript/package.json'));
(async () => {
  const {default: chromium} = await import(pathToFileURL(requireTools.resolve('@sparticuz/chromium')));
  const executablePath = await chromium.executablePath();
  if (!executablePath.startsWith(temporary + path.sep)) throw new Error('Unexpected browser executable');
  const env = {HOME: os.homedir(), PATH: path.join(root, 'node/bin') + ':/usr/bin:/bin', LANG: 'C.UTF-8', TMPDIR: temporary,
    LD_LIBRARY_PATH: temporary + (process.env.LD_LIBRARY_PATH ? ':' + process.env.LD_LIBRARY_PATH : ''),
    FONTCONFIG_PATH: process.env.FONTCONFIG_PATH || '/etc/fonts'};
  const check = spawnSync(executablePath, ['--version'], {env, encoding: 'utf8', timeout: 10000});
  if (check.status !== 0) throw new Error('Chromium prerequisites: ' + String(check.stderr).slice(0, 500));
  const hash = createHash('sha256');
  for await (const chunk of fs.createReadStream(executablePath)) hash.update(chunk);
  const config = {browser: {browserName: 'chromium', launchOptions: {headless: true, executablePath,
    args: ['--disable-dev-shm-usage'], env}}};
  fs.writeFileSync(path.join(root, 'playwright.config.json'), JSON.stringify(config, null, 2), {mode: 0o600});
  const metadata = {distribution: '@sparticuz/chromium', package_version: '158.0.0',
    executable_sha256: hash.digest('hex'), browser_version: check.stdout.trim()};
  fs.writeFileSync(path.join(root, 'chromium-build.json'), JSON.stringify(metadata, null, 2), {mode: 0o600});
  console.log(JSON.stringify(metadata));
})().catch(error => {console.error(error.message);process.exitCode = 1;});
