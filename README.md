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

## Referral planner

Open /understand-prescription and choose Try demo to process a synthetic image using real browser OCR with fictional centers and a sample address. Sign in as a patient for actual recommendations. Select a full JPG, PNG or PDF (10 MB, up to five pages) and click Read referral & find centers. No API key is required for this path. Vite copies the Arabic and English trained models from npm packages on startup and build. Deploy the generated scanjo/ocr directory with the frontend.

The local reader uses PaddleOCR v3 text detection, English PP-OCRv5 recognition and bilingual Tesseract with keyword matching. It processes up to 80 text regions per page with PaddleOCR. English handwriting recognition is experimental. The browser loads models from public/scanjo/paddle and runs ONNX Runtime Web in a dedicated worker. Keep these model files in deployments. Model source: https://huggingface.co/monkt/paddleocr-onnx (detection/v3/det.onnx and languages/english/rec.onnx, dict.txt). It cannot verify medical orders, anatomy, side, contrast, or completeness. Confirm the request with the provider. Center suggestions use records from the ScanJO database and are restricted to the city resolved from the saved patient address. Full coverage ranks first, followed by availability and price. Each procedure needs a separate booking.

Scan requests are read on the device. The browser renders PDFs locally, with a limit of five pages and 10 MB per file. Saving a private copy is a separate action.

Run php artisan test --filter=ReferralTest in backend and node --test tests/referral.test.js in forntend.
