# Sneaky DZ — Sneaker Store

A fast, dark/light-themed sneaker storefront for the Algerian market (prices in DZD). Shoppers browse and filter the catalog, open product pages, manage a cart and wishlist, check out in three steps and see their order history. Everything runs in one small Docker container that deploys to Render.

> **Demo project.** Checkout is simulated: no payment is taken, and card details are not sent or stored anywhere.

![Home page](docs/screenshots/01-home.jpg)

| Shop & filters | Product page | Cart |
|---|---|---|
| ![Shop](docs/screenshots/02-shop.jpg) | ![Product](docs/screenshots/03-product.jpg) | ![Cart](docs/screenshots/04-cart.jpg) |
| **Checkout** | **Account / orders** | **Mobile** |
| ![Checkout](docs/screenshots/05-checkout.jpg) | ![Dashboard](docs/screenshots/06-dashboard.jpg) | ![Mobile](docs/screenshots/07-mobile-home.jpg) |

## Features

- **Catalog**: brand, category and price filters, sorting, search, "new" and "sale" badges
- **Product pages**: gallery, size and colour picker with per-size stock, shareable links
- **Cart & wishlist**: survive page reloads (saved in the browser)
- **3-step checkout**: shipping → payment → review, with form validation and an order confirmation
- **Account area**: order history with status (processing / shipped / delivered), wishlist, settings
- **Dark / light theme**, responsive down to small phones, keyboard skip link, screen-reader-friendly notifications
- **Production-ready packaging**: one Docker image, health check, Render blueprint, loading screen for cold starts

## Demo account

There is no sign-up or password: the store signs you in to a demo account automatically.

To fill it with sample data (3 past orders, a wishlist and a cart):

1. Open the app (for example http://localhost:8080).
2. Run `npm run seed:snippet` and copy the line it prints.
3. Paste it into the browser's DevTools console and press Enter. The page reloads on **My Account**.

| Field | Value |
|---|---|
| Name | Amina Benali |
| Email | demo@sneakydz.example |
| Password | none (no real authentication) |

To reset, clear the site's local storage (DevTools → Application → Local Storage).

## How it works

```mermaid
flowchart LR
  subgraph Browser
    UI["Storefront<br/>vanilla JS SPA<br/>hash router + pub/sub store"]
    LS[("localStorage<br/>cart · wishlist · orders · theme")]
    CAT["Product catalog<br/>bundled with the app"]
    UI <--> LS
    UI --> CAT
  end

  subgraph Container["Docker container (Render web service)"]
    API["Express server<br/>node backend/server.js"]
    STATIC["Built storefront<br/>(Vite dist)"]
    API -- serves --> STATIC
    API -- "GET /api/health" --> HC{{Health check}}
  end

  User((Shopper)) --> UI
  UI -- "HTTP GET /, /assets/*" --> API
  Render[Render platform] -- "probes /api/health,<br/>injects PORT" --> API
```

- **Frontend** (`frontend/`): plain JavaScript modules and modular CSS, bundled by Vite. No framework, about 20 KB of gzipped JS.
- **Backend** (`backend/`): Express. It serves the built storefront and `GET /api/health`, and it's where real APIs (orders, payments, auth) would go.
- **State**: the catalog ships with the app; user data is kept in the browser.

## Run it locally

### Option A: Docker (production-like)

Requires Docker with Compose v2.

```bash
cp .env.example .env        # optional, defaults work
docker compose up --build
```

Open http://localhost:8080. Health check: http://localhost:8080/api/health

### Option B: Node dev server (hot reload)

Requires Node.js 20+.

```bash
npm install --prefix frontend
npm run dev                 # http://localhost:3000
```

To run the API with the built site:

```bash
npm run build
npm install --prefix backend
STATIC_DIR=../frontend/dist npm start   # http://localhost:5000
```

### Screenshots

```bash
docker compose up -d
npx playwright install chromium   # once
npm run screenshots               # writes docs/screenshots/*.jpg
```

## Deploy to Render

1. Push this repository to GitHub.
2. In Render, choose **New → Blueprint** and pick the repository. Render reads `render.yaml`.
3. Click **Apply**. Render builds the `Dockerfile`, injects `PORT`, and waits for `/api/health` to return 200 before switching traffic.

Notes:
- The blueprint uses the **free** plan, which sleeps after about 15 minutes without traffic. The first visit after that takes 30–60 s; visitors see a "waking up the store" loading screen during that time. Choose a paid plan to keep it always on.
- `branch: main` is set in `render.yaml`; change it if you deploy from another branch.

## Configuration

| Variable | Default | Where | Purpose |
|---|---|---|---|
| `PORT` | `8080` (Docker), `5000` (node) | server | Port to listen on. Render sets this automatically |
| `HOST` | `0.0.0.0` | server | Interface to bind |
| `STATIC_DIR` | `/app/public` in Docker | server | Folder with the built storefront to serve |
| `CORS_ORIGIN` | `*` | server | Allowed origins for `/api` (comma-separated) |
| `HOST_PORT` | `8080` | docker compose | Port published on your machine |

No secrets are needed. See `.env.example`.

## Project structure

```
├── Dockerfile            # multi-stage: build frontend → slim Node runtime
├── docker-compose.yml    # local production-like run
├── render.yaml           # Render blueprint (web service + health check)
├── backend/server.js     # Express: /api/health + serves the built storefront
├── frontend/
│   ├── index.html        # app shell + boot/cold-start loading screen
│   ├── js/core/          # router.js (hash router), store.js (pub/sub + localStorage)
│   ├── js/pages/         # Home, Shop, Product, Cart, Checkout, Dashboard, Contact, Error
│   ├── js/components/    # Header, ProductCard, FilterSidebar, Toast, …
│   ├── js/data/          # product catalog
│   └── css/              # tokens, components, layouts, pages
├── scripts/
│   ├── seed.mjs          # demo account + sample orders/wishlist/cart
│   └── screenshots.mjs   # Playwright screenshots → docs/screenshots
└── docs/screenshots/
```

Arabic documentation: [README_AR.md](README_AR.md)
