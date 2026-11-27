# Inventory & Warehouse Management

The React frontend provides staff sign-in and an inventory workspace for managing stock items, warehouse records, stock-in/stock-out movements, low-stock alerts, and inventory reports.

## Run locally

1. Start the Laravel backend and configure its database connection. From `laravel-backend`, run `php artisan migrate` after database credentials are set.
2. From `react-frontend`, install dependencies with `npm install`.
3. Set `VITE_API_URL` to the Laravel backend URL (for example `http://127.0.0.1:8002`) and run `npm run dev`.
4. Open the Vite URL and sign in or register a staff account. The root route redirects to the protected inventory workspace.

Stock-in increases the current quantity and stock-out decreases it. Each movement is recorded with its resulting balance; stock cannot be released beyond the available amount.
