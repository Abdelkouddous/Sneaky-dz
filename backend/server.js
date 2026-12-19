const path = require('path');
const express = require('express');
const cors = require('cors');
require('dotenv').config();

const app = express();
const PORT = Number(process.env.PORT) || 5000;
const HOST = process.env.HOST || '0.0.0.0';
// When set (e.g. in Docker), the API also serves the built frontend from this folder.
const STATIC_DIR = process.env.STATIC_DIR ? path.resolve(process.env.STATIC_DIR) : null;
const CORS_ORIGIN = process.env.CORS_ORIGIN || '*';

app.disable('x-powered-by');
app.use(cors({ origin: CORS_ORIGIN === '*' ? true : CORS_ORIGIN.split(',').map(s => s.trim()) }));
app.use(express.json());

// Health check (used by Docker HEALTHCHECK and Render's healthCheckPath)
app.get('/api/health', (req, res) => {
  res.json({ status: 'ok', message: 'Sneaky DZ Backend API is running', uptime: Math.round(process.uptime()) });
});

if (STATIC_DIR) {
  // Vite emits content-hashed files under /assets, so they can be cached for a long time.
  app.use('/assets', express.static(path.join(STATIC_DIR, 'assets'), { maxAge: '7d' }));
  app.use(express.static(STATIC_DIR, { maxAge: 0 }));
  // Hash-based router: every non-API path gets the app shell.
  app.get(/^\/(?!api\/).*/, (req, res) => res.sendFile(path.join(STATIC_DIR, 'index.html')));
}

app.use('/api', (req, res) => res.status(404).json({ status: 'error', message: 'Not found' }));

const server = app.listen(PORT, HOST, () => {
  console.log(`Server running on http://${HOST}:${PORT}${STATIC_DIR ? ` (serving ${STATIC_DIR})` : ''}`);
});

// Let Docker/Render stop the container cleanly.
for (const signal of ['SIGTERM', 'SIGINT']) {
  process.on(signal, () => server.close(() => process.exit(0)));
}
