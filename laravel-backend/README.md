<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Inventory and Warehouse API

The authenticated API is available under `/api/v1` and requires a Sanctum bearer token. Run `php artisan migrate` to create the warehouse, inventory, and stock movement tables.

### Warehouses

- `GET /api/v1/warehouses` — list warehouses with inventory item counts
- `POST /api/v1/warehouses` — create with `code`, `name`, and optional `description` and `address`
- `GET`, `PUT`, `PATCH`, and `DELETE /api/v1/warehouses/{warehouse}` — retrieve, update, or delete a warehouse; warehouses with inventory items cannot be deleted

### Inventory

- `GET /api/v1/inventory-items` — list items; optional filters: `warehouse_id`, `search`, and `stock_status` (`available`, `low_stock`, or `out_of_stock`)
- `POST /api/v1/inventory-items` — create an item with `warehouse_id`, `sku`, `name`, and optional `category`, `unit`, `description`, `low_stock_threshold`, and `initial_stock`
- `GET`, `PUT`, `PATCH`, and `DELETE /api/v1/inventory-items/{inventoryItem}` — retrieve, update item details, or delete an item without movement history

Inventory quantity is changed only through stock movement endpoints. Creating an item with `initial_stock` records an opening stock-in movement.

### Stock records

- `POST /api/v1/inventory-items/{inventoryItem}/stock-in` — record incoming stock using positive `quantity`, optionally with `reference` and `notes`
- `POST /api/v1/inventory-items/{inventoryItem}/stock-out` — record outgoing stock using positive `quantity`, optionally with `reference` and `notes`; stock cannot go below zero
- `GET /api/v1/stock-movements` — list movement history; optional filters: `inventory_item_id`, `type` (`in` or `out`), `from_date`, and `to_date`
- `GET /api/v1/inventory-reports` — item, stock, warehouse, and stock movement totals; optional movement date filters: `from_date` and `to_date`

Quantities support up to three decimal places. Movement records capture the before and after balances and the authenticated user who recorded them.
