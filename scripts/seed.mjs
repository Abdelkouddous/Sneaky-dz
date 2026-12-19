#!/usr/bin/env node
/**
 * Demo seed for Sneaky DZ.
 *
 * The storefront keeps all user data in the browser (localStorage key `sneakydz_state`),
 * so "seeding" means building that state: a demo account, a few past orders, a wishlist
 * and a cart, all fake and built from the real catalog in frontend/js/data/products.js.
 *
 *   node scripts/seed.mjs            # print the state as JSON
 *   node scripts/seed.mjs --snippet  # print a line to paste into the browser DevTools console
 *
 * The screenshot script (scripts/screenshots.mjs) uses buildDemoState() directly.
 */
import { products } from '../frontend/js/data/products.js';

export const STORAGE_KEY = 'sneakydz_state';

export const DEMO_USER = {
  id: '5d1c0e2a-7b4f-4c8e-9a61-0d3e5f7a9b21',
  firstName: 'Amina',
  lastName: 'Benali',
  email: 'demo@sneakydz.example',
  phone: '0555 00 00 00',
  memberSince: Date.UTC(2025, 8, 1),
};

const DAY = 24 * 60 * 60 * 1000;
// Fixed reference date so the seed (and screenshots) are reproducible.
const NOW = Date.UTC(2026, 11, 15, 10, 0, 0);

const byName = (name) => {
  const p = products.find((x) => x.name === name);
  if (!p) throw new Error(`Seed: product "${name}" not found in catalog`);
  return p;
};

const line = (n, name, quantity, size, color) => {
  const product = byName(name);
  return {
    id: `0b7e9c3a-1f2d-4a5b-8c6d-00000000000${n}`,
    product,
    quantity,
    size: size ?? product.sizes[0],
    color: color ?? product.colors[0],
    addedAt: NOW - n * DAY,
  };
};

// Matches store.getCartTotal(): integer centimes, items only.
const total = (items) => items.reduce((sum, i) => sum + i.product.price * i.quantity, 0);

const shipping = {
  firstName: DEMO_USER.firstName,
  lastName: DEMO_USER.lastName,
  email: DEMO_USER.email,
  address: '12 Rue Didouche Mourad',
  city: 'Algiers',
  zip: '16000',
  phone: DEMO_USER.phone,
};

function order(id, daysAgo, status, items) {
  return { id, items, total: total(items), status, date: NOW - daysAgo * DAY, shipping };
}

export function buildDemoState({ theme = 'dark' } = {}) {
  const names = products.map((p) => p.name);
  return {
    user: DEMO_USER,
    theme,
    wishlist: [names[2], names[4], names[5]].map((n) => byName(n).id),
    cart: [line(1, names[0], 1), line(2, names[3], 2)],
    orders: [
      order('ORD-DEMO0003', 3, 'processing', [line(3, names[1], 1)]),
      order('ORD-DEMO0002', 21, 'shipped', [line(4, names[4], 1), line(5, names[5], 1)]),
      order('ORD-DEMO0001', 64, 'delivered', [line(6, names[2], 1)]),
    ],
  };
}

const isMain = import.meta.url === `file://${process.argv[1]}`;
if (isMain) {
  const state = buildDemoState();
  if (process.argv.includes('--snippet')) {
    console.log(`localStorage.setItem(${JSON.stringify(STORAGE_KEY)}, ${JSON.stringify(JSON.stringify(state))}); location.hash = '#/dashboard'; location.reload();`);
  } else {
    console.log(JSON.stringify(state, null, 2));
  }
}
