# Upwork portfolio entry — Sneaky DZ

Copy the fields below into Upwork → Profile → Portfolio → Add project.

## Project title (≤ 70 chars)

Sneaky DZ — Responsive Sneaker E-commerce Store (Vanilla JS + Docker)

## Your role

Front-end developer, plus deployment and packaging

## Project description (≤ 600 chars)

A fast, mobile-friendly sneaker store for the Algerian market. Shoppers filter the catalog, pick size and colour with live stock, keep a cart and wishlist that survive reloads, check out in 3 validated steps and track orders in an account area. Built without a framework (about 20 KB of gzipped JS) using a custom router and state store, with dark/light themes and accessibility basics. Shipped as one Docker image with a health check and a one-click Render deploy, plus a seeded demo account and automated screenshots.

## Skills / tags

JavaScript · HTML5 · CSS3 · Vite · Single Page Application · Responsive Design · E-commerce · Node.js · Express · Docker · Render · Playwright · UI/UX

## Media (in this order)

1. `docs/screenshots/01-home.jpg`: cover image
2. `docs/screenshots/02-shop.jpg`
3. `docs/screenshots/03-product.jpg`
4. `docs/screenshots/05-checkout.jpg`
5. `docs/screenshots/06-dashboard.jpg`
6. `docs/screenshots/07-mobile-home.jpg`

## Project URL

`https://<your-render-service>.onrender.com`: add it after the first Render deploy. On the free plan, open it once before sharing so the client doesn't wait on a cold start.

## Highlights for proposals (pick 2–3)

- **Framework-free SPA**: hash router with view lifecycle and a pub/sub store persisted to localStorage. Fast to load, nothing to upgrade.
- **Real checkout UX**: 3-step flow with field validation, order confirmation and order history with statuses.
- **Production packaging**: multi-stage Dockerfile (214 MB runtime image, non-root user), `/api/health` health check, Render blueprint, and a loading screen that covers free-tier cold starts.
- **Repeatable demo**: a seed script fills a demo account with orders, wishlist and cart, and Playwright takes desktop and mobile screenshots automatically.
- **Quality pass**: an MVP readiness audit found and fixed two launch blockers (broken product deep links and wishlist after reload, blank page on bad URLs).

## Short client-facing blurb (for proposals / messages)

> I built Sneaky DZ, a responsive sneaker store with filters, product pages, cart, wishlist, 3-step checkout and an account area. It works well on phones and comes as a single Docker container that deploys to Render in one click. I can build a similar store for your brand, or connect it to real payments and an admin backend.

## Honest scope notes (don't overclaim)

- Payments and login are **simulated** (demo account, no card processing).
- The catalog is bundled with the app; there is no admin panel or database yet.
- Good next steps to offer clients: a product/admin API with a database, real auth, a payment gateway (e.g. CIB/Edahabia via SATIM, Stripe), and image hosting.
