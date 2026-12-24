# Sneaky DZ — Premium Sneaker Store (Monorepo)

Welcome to **Sneaky DZ**, a premium, high-fidelity e-commerce application designed to showcase modern footwear collections. The project is organized as a monorepo workspace containing clean separation between the user-facing web interface and the server-side API.

---

## 📂 Repository Workspace Structure

The project is structured into two main layers to support future scalability and clean deployment boundaries:

```
Sneaky-Dz/ (Root)
├── package.json            # Root Workspace Orchestrator (delegates npm scripts)
├── README.md               # English Documentation
├── README_AR.md            # Arabic Documentation (RTL)
├── frontend/               # Client-Side Application (Vanilla JS / Vite)
│   ├── index.html          # Main Web Entrypoint
│   ├── vite.config.ts      # Vite Dev Configuration
│   ├── package.json        # Frontend Dependencies
│   ├── css/                # Modular Styling System
│   │   └── main.css        # CSS Imports Registry
│   ├── js/                 # Application Logical Modules
│   │   ├── app.js          # App Bootstrapper & Main Controller
│   │   ├── core/           # Core Framework Layer (Router & State Store)
│   │   │   ├── router.js   # Custom Hash-based Client-Side Router
│   │   │   └── store.js    # Pub/Sub Reactive State Management Store
│   │   ├── data/           # Wilaya list and offline product fallback
│   │   └── pages/          # View Controllers (Home, Shop, Cart, Dashboard)
│   └── assets/             # Graphical Assets and Fonts
└── backend/                # Laravel 12 modular monolith (PostgreSQL)
    ├── app/Modules/
    │   ├── Product/        # Catalog API; shares prices through Contracts/
    │   └── Order/          # Guest checkout: server-side pricing, order lookup by token
    ├── database/           # Migrations and the product seeder
    ├── tests/Feature/      # API tests
    ├── deptrac.yaml        # Module boundary rules
    └── .env.example        # Environment variables template
```

---

## 🛠️ System Architecture & Tech Stack (Frontend)

The frontend is built purely with Vanilla JavaScript, native CSS imports, and Vite, demonstrating high-performance, framework-free SPA construction.

### 1. Custom Hash-Based Router
*   **Location:** [router.js](frontend/js/core/router.js)
*   **Pattern:** Front-Controller Router.
*   **Design Choice:** The [Router](frontend/js/core/router.js) class handles view transitions dynamically:
    *   Cleans up active page contexts to prevent memory leaks.
    *   Mounts loading skeletons during transitions to optimize Largest Contentful Paint (LCP).
    *   Asynchronously resolves, renders, and initializes new view controllers.

### 2. Pub/Sub State Store
*   **Location:** [store.js](frontend/js/core/store.js)
*   **Pattern:** Publisher-Subscriber (Pub/Sub) Singleton.
*   **Design Choice:** The global [Store](frontend/js/core/store.js) handles reactively synchronized state (cart count, totals, wishlist, user auth).
    *   Components subscribe to data changes (e.g. `store.subscribe('cart', cb)`).
    *   State mutations trigger micro-updates to only the relevant sub-trees of the page DOM.
    *   Provides automatic local data persistence using browser `localStorage` serialization.

---

## ⚙️ Backend (Laravel 12 + PostgreSQL)

| Endpoint | Purpose |
|---|---|
| `GET /api/v1/products` | List products; filter by `brand`, `category`, `gender`, `is_sale`, `is_new` |
| `GET /api/v1/products/{id}` | One product |
| `POST /api/v1/orders` | Place a guest order (5 per minute per IP) |
| `GET /api/v1/orders/{token}` | Look up an order by its private token |

*   **Prices are set by the server.** The browser sends product ids and quantities. The API takes names and prices from the database, then adds delivery (1,000 DA, free above 25,000 DA) and 19% TVA. A price sent by the client is ignored.
*   **Amounts are whole centimes** (1 DA = 100) everywhere.
*   **Modules talk through contracts.** Orders read prices through `ProductCatalogInterface`, never through the `Product` model. See [ADR-001](docs/adr/ADR-001-guest-checkout-rate-limiting.md) and [ADR-002](docs/adr/ADR-002-server-side-order-pricing.md).
*   **Payments:** Cash on Delivery, plus an Edahabia **demo** that never charges a card.

Not built yet: stock reservation, an admin panel and real online payment.

---

## 🚀 Setup & Local Execution

### Quickest: Docker
```bash
docker compose up --build
```
Open `http://localhost:8080`. This starts the store, the Laravel API and PostgreSQL with sample products. The steps below are for working on the code.

### Prerequisites: Node.js 20+, PHP 8.3.36+ or 8.4.27+, Composer, PostgreSQL

1.  **Start the API** (create an empty `sneaky_dz` database first):
    ```bash
    cd backend
    composer install
    cp .env.example .env          # then set DB_USERNAME and DB_PASSWORD
    php artisan key:generate
    php artisan migrate --seed
    php artisan serve --port=8000
    ```
2.  **Start the store**, in a second terminal from the root folder:
    ```bash
    npm install --prefix frontend
    npm run dev
    ```
    Open `http://localhost:3000`. Vite forwards `/api` to the Laravel server.

3.  **Build the store for production:**
    ```bash
    npm run build
    ```

4.  **Run the API tests.** ⚠️ They rebuild the database they run on, so use a separate one:
    ```bash
    createdb sneaky_dz_test
    cd backend
    DB_DATABASE=sneaky_dz_test DB_USERNAME=postgres vendor/bin/pest
    ```

Without the API, the store still shows its built-in catalog, but orders can't be placed.

---

## ☁️ Deploy to Render

One Docker service runs both the store and the API ([render.yaml](render.yaml)).

1.  **Get a PostgreSQL database** and copy its connection URL. Render's free database works, but it is limited to one per workspace and expires after 30 days, so a separate provider suits a long-running demo better.
2.  In Render, choose **New → Blueprint**, pick this repository, and paste the URL into `DB_URL`.
3.  Wait for the first deploy. It creates the tables and adds the sample products.
4.  Open the site and place a test order.

On the free plan the service sleeps when idle, so the next visitor waits while it starts. Online payment stays a demo: no card is ever charged.
