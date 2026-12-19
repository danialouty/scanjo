# ScanJO local development

The React frontend and Laravel backend run as two separate apps.

## Run the backend

In terminal 1:

```powershell
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Laravel provides the API and admin dashboard on `http://127.0.0.1:8000`.

## Run the React frontend

In terminal 2:

```powershell
cd forntend
npm.cmd run dev
```

Open `http://localhost:5173`. Vite serves React directly, while proxying API, Sanctum, and admin-dashboard requests to Laravel. Frontend CSS, images, and translations are under `forntend/public/scanjo`.

## Build the frontend separately

```powershell
cd forntend
npm.cmd run build
```

The standalone static frontend is written to `forntend/dist`; it is not copied into Laravel's `public` directory. For separate production hosts, set `VITE_BACKEND_URL` when building, set Laravel's `FRONTEND_URL` to the frontend origin, and configure Sanctum stateful domains and session cookies for the deployed domains.

## Seed the Jordan scan directory

Run this from the backend folder to add the verified Jordanian provider directory:

```powershell
cd backend
php artisan db:seed --class=JordanMedicalDirectorySeeder
```

This adds provider names, published imaging services, and contact details. It does not create appointment slots; centers must provide real availability through the admin dashboard before patients can book.
