# ScanJO React frontend

The public ScanJO pages are a React single-page application. Laravel remains the API and serves the production React shell.

## Local development

1. Start Laravel from `backend` with `php artisan serve`.
2. Start the frontend from `forntend` with `npm.cmd run dev`.
3. Open the Vite URL (normally `http://localhost:5173`). Vite proxies `/api`, `/sanctum`, and `/scanjo` requests to Laravel.

The frontend uses Sanctum's stateful cookie authentication. Axios obtains the CSRF cookie before login, registration, booking, uploads, and logout; it checks the current session through `GET /api/user`. No bearer tokens are stored in browser storage.

## Production build

Run `npm.cmd run build` in `forntend`. Vite writes the app to `backend/public/scanjo-react`, which Laravel's public routes load. Build output is generated and is not committed.
