# Deploy notes — Sneaky DZ (`deploy/portfolio` branch)

Prepared 2026-12-19. Nothing was pushed or deployed; connect the repo to Render yourself (see README → "Deploy to Render").

## Assumptions (made without asking, per the brief)

1. **Project** = `Abdelkouddous/Sneaky-dz`; **stack** = vanilla JS + Vite frontend, Express backend stub, Node 20.
2. **One Render web service, not two.** The frontend never calls the backend, so the simplest honest setup is one container: Express serves the built site plus `/api/health`. This gives the health check and PORT binding the brief asked for, with one service to manage.
   - *Alternative:* deploy `frontend/` as a Render **Static Site** (build `npm ci && npm run build`, publish `frontend/dist`). It's on a CDN and never sleeps, but has no Docker or health check. Worth switching to if cold starts annoy clients.
3. **Free plan** in `render.yaml` (sleeps after ~15 min idle). Change `plan:` for always-on.
4. **`branch: main`** in `render.yaml`. After you merge `deploy/portfolio`, or point it at that branch.
5. **"Demo login"**: the app has no real auth; the dashboard signs in a mock user. I kept that behaviour, and the seed replaces the mock user with a documented demo account (Amina Benali, `demo@sneakydz.example`, no password). It's documented only in the README.
6. **"Seed script"**: all user data lives in the browser's localStorage (`sneakydz_state`), so `scripts/seed.mjs` builds that state (3 orders, wishlist, cart) from the real catalog. It prints either JSON or a paste-into-console snippet; the screenshot script injects it directly. There is no database to seed.
7. **Cold-start loading state**: a CSS-only splash inside `#app` in `index.html`. It shows as soon as the HTML arrives and is replaced when the router renders. After 4 s it adds "Waking up the store…". Limitation: during a Render free-tier cold start, Render's edge holds the request until the container is up, so the browser shows its own loading spinner first, and the splash covers the remaining JS and CSS load. Only a Static Site or a paid plan removes the wait completely.
8. **Screenshots** are JPEG (quality 82) to keep the repo light; desktop is 1440×900 rendered at 2×, mobile is the Playwright "iPhone 13" profile, dark theme, seeded data.
9. Playwright is **not** added as a dependency (it would add ~100 MB to every install); the script loads it via `require` so a global or local install works. README says how to install it.
10. `README_AR.md` was **not** updated. It still describes the old setup and has the same `file:///Users/…` links. Worth a refresh if you show it to Arabic-speaking clients.

## Changes to app code (kept minimal)

| File | Change | Why |
|---|---|---|
| `frontend/js/data/products.js` | Fixed UUIDs instead of `generateUUID()` | Blocker B1: deep links, refresh and wishlist broke on every reload |
| `frontend/js/app.js` | 404/500 routes use `ErrorPage` subclasses | Blocker B2: blank page on bad URLs |
| `frontend/index.html` | Boot splash + `<noscript>` | Cold-start loading state (brief step 2) |
| `backend/server.js` | Binds `PORT` on `0.0.0.0`, optional `STATIC_DIR` static serving, JSON 404 for unknown `/api/*`, graceful SIGTERM, `CORS_ORIGIN` env | Docker/Render wiring; `/api/health` response kept (adds `uptime`) |

No other features or business logic were changed.

## Secrets & sensitive data

- **No secrets in the code or the git history.** I scanned all 4 commits on `main` for AWS, Google, OpenAI/Anthropic and GitHub key patterns, private keys and committed `.env` files. Only `.env.example` placeholders (`GEMINI_API_KEY="MY_GEMINI_API_KEY"`, not a real key) were found.
- ⚠️ **`.antigravity/e239b5d0-….pbtxt` (3.5 MB) is committed.** It's an AI-agent session transcript, apparently from another project ("Dzair-Craft"). It contains email addresses (e.g. `slimane.b@gmail.com`, `yacine_belk@gmail.com`, `warda.bou@yahoo.fr`) that look like mock data. Even so, it doesn't belong in a public portfolio repo. I left it alone because deleting your files wasn't in scope. Recommended:
  ```bash
  git rm -r --cached .antigravity && echo ".antigravity/" >> .gitignore && git commit -m "chore: stop tracking agent transcripts"
  ```
  It will still be in history; this repo is **public**, so if those addresses are real people, rewrite history with `git filter-repo --path .antigravity --invert-paths` and force-push.
- `.vscode/` is committed (harmless; consider ignoring it).
- `.github/workflows/deploy.yml` still deploys `frontend/dist` to GitHub Pages on every push to `main`. That keeps working alongside Render; delete it if you only want Render.

## Verification (all run in this session)

| Check | Result |
|---|---|
| `npm ci && npm run build` (frontend) | ✅ built in about 0.3 s, 3 harmless chunking warnings |
| `docker build --no-cache .` | ✅ image `sneaky-dz:local`, 214 MB, runs as non-root `node` |
| `docker compose up` | ✅ container `healthy`; `GET /api/health` → 200 `{"status":"ok",…}` |
| Render-style `PORT=10000` | ✅ binds and passes HEALTHCHECK on 10000 |
| App shell / unknown path / unknown API | ✅ `/` 200, `/shop` 200 (shell), `/api/nope` 404 JSON |
| Hashed assets caching | ✅ `Cache-Control: public, max-age=604800` |
| Journeys re-walked against the container | ✅ product deep link + reload, wishlist after reload, `#/nope` → 404 page, `#/500`; no console errors |
| Boot splash with JS delayed 6 s | ✅ visible, hint appears, removed once the app renders |
| Screenshots | ✅ 7 files in `docs/screenshots/` |

**Sandbox caveat:** the build container here can only reach npm through this session's TLS-intercepting proxy. For the build I used a **local-only** `node:20-alpine` tag that adds the proxy's CA certificate, plus `--network host --build-arg HTTPS_PROXY=…`. The committed `Dockerfile` has none of that and builds normally on Render or any machine with direct internet.

**Not verified here:** an actual Render deploy (out of scope), and the Mermaid diagram in README (written by hand, not run through a renderer: check it on GitHub after you push).

## Follow-ups I didn't do (out of scope)

- Add a "Demo — no real payment" notice on the checkout payment step (M1 in `MVP_READINESS.md`).
- Clean `frontend/package.json`: rename from `react-example`, drop unused `react`, `react-dom`, `@google/genai`, `motion`, `express`, `lucide-react`, Tailwind.
- Remove unused duplicate images in `frontend/public/assets/images/`.
- Desktop hero: the headline overlaps the tilted product image at 1440 px (visible in `01-home.jpg`).
- Add a few tests (store reducers, checkout validation) and a CI job that builds the Docker image.
