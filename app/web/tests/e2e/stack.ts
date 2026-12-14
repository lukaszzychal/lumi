import { execFileSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'

// WP-CLI in the local A4 stack, through app/Makefile (same Compose project and files as make install).
const appDir = fileURLToPath(new URL('../../../', import.meta.url))

export function wp(...args: string[]): void {
  execFileSync('make', ['-s', 'wp', `ARGS=${args.join(' ')}`], { cwd: appDir, stdio: 'ignore' })
}

export function resetDemo(): void {
  wp('transient', 'delete', '--all') // rate-limit counters
  wp('lumi-client', 'demo-data')
}
