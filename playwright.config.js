import { defineConfig } from '@playwright/test';
import { existsSync } from 'node:fs';

const chromeCandidates = [
    process.env.CHROME_PATH,
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

const executablePath = chromeCandidates.find((candidate) => existsSync(candidate));

if (!executablePath) {
    throw new Error('Chrome or Edge was not found. Set CHROME_PATH to the installed browser executable.');
}

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 90000,
    expect: {
        timeout: 15000,
    },
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    use: {
        baseURL: 'http://127.0.0.1:8175',
        headless: true,
        viewport: { width: 1440, height: 1000 },
        screenshot: 'only-on-failure',
        launchOptions: {
            executablePath,
            args: ['--disable-gpu', '--disable-background-networking'],
        },
    },
    webServer: {
        command: 'php tests/e2e/serve.php',
        url: 'http://127.0.0.1:8175/docs',
        reuseExistingServer: false,
        timeout: 120000,
    },
});
