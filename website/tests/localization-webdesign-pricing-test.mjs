import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const test = fileURLToPath(new URL('./localization-webdesign-pricing-test.php', import.meta.url));
process.stdout.write(execFileSync(process.env.PHP_BINARY || 'php', [test], { encoding: 'utf8' }));
