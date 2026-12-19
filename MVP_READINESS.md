# MVP Readiness — Sneaky DZ

**Date:** 2026-12-19 · **Commit checked:** `b034dc9` (main, "v1.0.0") · **How:** production build (`vite build`) served with `vite preview`, journeys driven in headless Chromium at 1440×900 and 390×844.

## Verdict: **READY WITH FIXES**

The store works end to end in the browser: browse, filter, product page, cart, 3-step checkout, order history. Two **Blocker** bugs break things a visitor will hit in the first minute (opening a shared product link, any wrong URL). Both are effort **S** and are fixed on `deploy/portfolio` (see "Fixes applied").

## What the product is

A client-side sneaker store (vanilla JS + Vite, custom hash router, pub/sub store persisted to `localStorage`). The catalog lives in `frontend/js/data/products.js`. Prices are integer centimes of DZD. `backend/` is an Express stub with only `GET /api/health`; the frontend never calls it. There is no real auth or payment; the dashboard logs in a mock user automatically.

## Core journeys

| # | Journey | Result | Notes |
|---|---|---|---|
| J1 | Land on home → browse featured | ✅ Pass | Hero, featured grid render; no JS errors |
| J2 | Shop → filter by brand → sort | ✅ Pass | 6 → 2 results with a brand filter |
| J3 | Open a product → pick size/colour → add to cart | ✅ Pass | Quick-add from cards also works, header badge updates |
| J4 | Open a product **by URL / refresh** the product page | ❌ **Blocker** | "Product Not Found". IDs are `generateUUID()` at module load, so they change on every page load |
| J5 | Cart → change qty → checkout (shipping → payment → review → place) | ✅ Pass | Order number shown; cart cleared |
| J6 | Dashboard → order history | ✅ Pass | Placed order is listed |
| J7 | Wishlist survives a reload | ❌ (same root cause as J4) | Saved IDs no longer match after reload → wishlist shows empty |
| J8 | Mistyped URL (`#/nope`) | ❌ **Blocker** | Blank page. `/404` and `/500` routes use arrow functions, the router calls `new route.view()` → `TypeError: s.view is not a constructor`, then the 500 page fails the same way |
| J9 | Contact page | ✅ Pass | Form validates; the Google Maps iframe needs network |
| J10 | Mobile (390px) home | ✅ Pass | No horizontal overflow |

## MVP essentials checklist

| Area | Status | Comment |
|---|---|---|
| Builds from clean install | ✅ | `npm ci && npm run build` in `frontend/` in under 1s; three harmless Vite chunking warnings |
| Runs in production mode | ✅ | Static `dist/` |
| Error states | ⚠️ → ✅ after fix | 404/500 pages are broken (J8) |
| Loading states | ✅ | Router shows a spinner between views |
| Persistence | ⚠️ → ✅ after fix | localStorage works, but the unstable IDs break wishlist (J7) |
| Health check | ✅ | `GET /api/health` in backend |
| Config via env | ✅ | Backend reads `PORT`; frontend needs no env |
| Secrets in repo / history | ✅ none | 4 commits scanned for key patterns (AWS, Google, OpenAI/Anthropic, GitHub, private keys) and for real `.env` files: none. Only placeholder `.env.example` files |
| Tests | ❌ none | Not a blocker for a portfolio MVP |
| Accessibility basics | ✅ | Skip link, `aria-live` toasts, labelled main |

## Issues

| ID | Severity | Effort | Issue | Action |
|---|---|---|---|---|
| B1 | **Blocker** | S | Product IDs regenerate on every load → product deep links, refresh and wishlist break | **Fixed**: fixed UUIDs in `products.js` |
| B2 | **Blocker** | S | 404 / 500 routes can't be constructed → blank page on bad URLs | **Fixed**: routes now point at small `ErrorPage` subclasses |
| M1 | Major | S | Checkout asks for a card number with no "demo" notice. Nothing is sent or stored (`placeOrder` ignores payment details), but a client may think it is live | Not changed (UI/feature). Flagged in README and DEPLOY_NOTES |
| M2 | Major | S | `.antigravity/*.pbtxt` (3.5 MB AI-agent transcript) is committed. It contains email addresses from another project's mock data | Not deleted. Flagged in DEPLOY_NOTES; recommend `git rm --cached` |
| M3 | Major | S | README links point to `file:///Users/…` on the author's machine | Fixed as part of the README rewrite |
| m1 | Minor | S | `frontend/package.json` is named `react-example` and lists unused deps (`react`, `@google/genai`, `motion`, `express`…) | Not changed; noted |
| m2 | Minor | S | `frontend/.env.example` documents a `GEMINI_API_KEY` the app never reads | Replaced with an accurate example |
| m3 | Minor | S | `public/assets/images/**` duplicates images the catalog doesn't reference | Not changed; noted |
| m4 | Minor | M | No automated tests | Not changed |
| m5 | Minor | S | Dashboard "login" is a hard-coded mock user, no auth | Not changed. Documented as a demo account |

## Fixes applied (Blockers, effort S/M only)

- **B1**: `frontend/js/data/products.js`: each product gets a fixed UUID literal instead of `generateUUID()`. Same data, same format (UUID strings).
- **B2**: `frontend/js/app.js`: `/404` and `/500` now point to `NotFoundPage` / `ServerErrorPage`, two classes that extend `ErrorPage`, so `new route.view()` works.

I re-walked J4, J7 and J8 after the fixes; results are in `DEPLOY_NOTES.md`.
