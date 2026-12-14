import { spawnSync } from 'node:child_process';
import { resolve } from 'node:path';

// test.nexedu.org serves the static storefront below /home. Keeping this in
// a dedicated command prevents a normal production build from accidentally
// emitting root-relative /_next URLs into the staging deployment again.
const nextBin = resolve('node_modules', 'next', 'dist', 'bin', 'next');
const result = spawnSync(process.execPath, [nextBin, 'build'], {
  stdio: 'inherit',
  env: {
    ...process.env,
    API_BASE: 'https://test.nexedu.org/api/v1',
    NEXT_PUBLIC_API_BROWSER_BASE: '/api/v1',
    NEXT_PUBLIC_SITE_URL: 'https://test.nexedu.org/home',
    NEXT_PUBLIC_BASE_PATH: '/home',
  },
});

process.exit(result.status ?? 1);
