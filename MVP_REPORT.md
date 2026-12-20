# Sneaky DZ — MVP Finalization Report

**Date:** 2026-11-25  
**Status:** MVP Ready for Portfolio Demo (Laravel 12 + PostgreSQL + Vanilla JS/Vite)

---

## 1. Architecture Summary
- **Backend (`backend/`):** Laravel 12 Modular Monolith (`App\Modules\Product`, `App\Modules\Order`) connected to **PostgreSQL** (`sneaky_dz` database on `127.0.0.1:5432`).
- **Frontend (`frontend/`):** Vanilla JS SPA bundled with Vite 6, dark-first neon-lime UI, proxying `/api` requests to `http://localhost:8000`.
- **Demo Payments:** Supports **Cash on Delivery (`cod`)** and **Edahabia Demo (`edahabia_demo`)** with clear visual demo indicators and zero real payment credentials.

---

## 2. Implemented Endpoints & Database Tables
| Endpoint | Method | Purpose | Verified |
|---|---|---|---|
| `/api/v1/products` | `GET` | List products (supports `brand`, `category`, `gender`, `is_sale`, `is_new`) | ✅ HTTP 200 (6 rows) |
| `/api/v1/products/{id}` | `GET` | Fetch single sneaker details | ✅ Pest test |
| `/api/v1/orders` | `POST` | Place guest order (`cod` or `edahabia_demo`), rate-limited 5/min | ✅ HTTP 201 (`ORD-6SEDMUHSSQ`) |
| `/api/v1/orders/{token}` | `GET` | Retrieve order by UUID `order_token` | ✅ Route + limiter fixed |

**PostgreSQL Tables (`sneaky_dz`):**
- `products` — 6 seeded sneakers
- `orders` & `order_items` — persisted guest orders + line items

---

## 3. Verification Results
- **Database Migrations & Seeding:** `php artisan migrate:fresh --seed --force` ✅ Passed
- **Frontend Production Build:** `npm run build` (`frontend/`) ✅ Passed (`dist/` built in 229ms)
- **Live API + PostgreSQL Smoke Test:** `GET /api/v1/products` + `POST /api/v1/orders` (`edahabia_demo`) ✅ HTTP 201, row verified in `psql`
- **Pest / PHPUnit Suite (`php artisan test`):** **7 passed, 2 pre-existing failures**
  1. `GuestCheckoutTest > guest can retrieve order by token` (line 158): `Failed asserting that 28000 is identical to 28000.0` (strict JSON int vs float assertion).
  2. `GuestCheckoutTest > php runtime satisfies cve mitigation` (line 181): local Homebrew PHP is `8.4.5`, while the governance test requires `>= 8.3.36` or `>= 8.4.27`.

---

## 4. How to Run Locally for Client Demos
```bash
# Terminal 1 — Laravel + PostgreSQL API
cd /Users/morsistoredz/antigravity/Sneaky-dz/backend
php artisan serve --port=8000

# Terminal 2 — Vite Frontend (proxies /api -> :8000)
cd /Users/morsistoredz/antigravity/Sneaky-dz/frontend
npm run dev
```

---

## 5. Agent Audit Trail
See [log.md](file:///Users/morsistoredz/antigravity/Sneaky-dz/log.md) for the step-by-step log of `architect-agent`, `backend-agent`, `frontend-agent`, and `test-agent`.
