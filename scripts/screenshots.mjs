#!/usr/bin/env node
/**
 * Portfolio screenshots for Sneaky DZ → docs/screenshots/
 *
 *   docker compose up -d            # or: npm run build && npm run preview
 *   npx playwright install chromium # once
 *   BASE_URL=http://localhost:8080 node scripts/screenshots.mjs
 *
 * Desktop shots are 1440×900 (rendered at 2× for sharpness); one mobile shot uses an iPhone 13 profile.
 * The browser is pre-loaded with the demo seed (scripts/seed.mjs) so cart, wishlist and orders have data.
 */
import { mkdir } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { createRequire } from 'node:module';
import { buildDemoState, STORAGE_KEY } from './seed.mjs';
import { products } from '../frontend/js/data/products.js';

// require() so a global Playwright install (NODE_PATH) works as well as a local one.
const { chromium, devices } = createRequire(import.meta.url)('playwright');

const BASE_URL = (process.env.BASE_URL || 'http://localhost:8080').replace(/\/$/, '');
const OUT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../docs/screenshots');
const featured = products.find((p) => p.isSale) ?? products[0];

const DESKTOP = [
  { file: '01-home.jpg', hash: '/' },
  { file: '02-shop.jpg', hash: '/shop' },
  { file: '03-product.jpg', hash: `/product/${featured.id}` },
  { file: '04-cart.jpg', hash: '/cart' },
  { file: '05-checkout.jpg', hash: '/checkout' },
  { file: '06-dashboard.jpg', hash: '/dashboard' },
];
const MOBILE = { file: '07-mobile-home.jpg', hash: '/' };

async function seededContext(browser, options) {
  const context = await browser.newContext({ ...options, colorScheme: 'dark', reducedMotion: 'reduce' });
  const state = JSON.stringify(buildDemoState());
  await context.addInitScript(([key, value]) => localStorage.setItem(key, value), [STORAGE_KEY, state]);
  // Third-party map embed is not needed for these shots.
  await context.route(/google\.com\/maps/, (route) => route.abort());
  return context;
}

async function shoot(page, { file, hash }) {
  await page.goto(`${BASE_URL}/#${hash}`, { waitUntil: 'networkidle' });
  await page.waitForFunction(() => !document.querySelector('#app .boot-splash'));
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(900); // let entrance animations settle
  await page.screenshot({ path: path.join(OUT, file), type: 'jpeg', quality: 82 });
  console.log(`✓ ${file}`);
}

await mkdir(OUT, { recursive: true });
const browser = await chromium.launch();
try {
  const desktop = await seededContext(browser, { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
  const page = await desktop.newPage();
  for (const shot of DESKTOP) await shoot(page, shot);

  const mobile = await seededContext(browser, { ...devices['iPhone 13'] });
  await shoot(await mobile.newPage(), MOBILE);
} finally {
  await browser.close();
}
