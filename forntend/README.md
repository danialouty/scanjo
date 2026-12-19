# ScanJO React frontend

The public ScanJO pages are a standalone React single-page application. Laravel runs separately as the API and admin server. The React build and public assets stay inside this frontend folder.

## Local development

1. In a terminal, start Laravel from `backend` with `php artisan serve --host=127.0.0.1 --port=8000`.
2. In a second terminal, start React from `forntend` with `npm.cmd run dev`.
3. Open `http://localhost:5173`. Vite proxies API, Sanctum, admin dashboard, and password-reset requests to Laravel on port 8000. Site styles, images, and translations are served from `forntend/public/scanjo`.

The frontend uses Sanctum's stateful cookie authentication. Axios obtains the CSRF cookie before login, registration, booking, uploads, and logout; it checks the current session through `GET /api/user`. No bearer tokens are stored in browser storage.

## Separate production build

Run `npm.cmd run build` in `forntend`. Vite writes a standalone static site to `forntend/dist`; it no longer writes into Laravel's `public` directory. Set `VITE_BACKEND_URL` to the Laravel origin before building for a separately hosted frontend and backend. Laravel must allow that frontend origin in CORS and Sanctum stateful domains, and the session cookie must be configured for the deployment domains.
