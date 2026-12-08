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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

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

## JalanYuk Trip Management API

The trip catalog reads from the database tables for hotels, flights, trains, and buses, plus the category-specific `layanan_antar_bandara` and `atraksi_wisata` tables. Apply schema changes with:

```sh
php artisan migrate
```

### Endpoints

All endpoints return JSON. `GET /api/trips` lists trips and accepts `category`, `q`, `origin`, `destination`, `location`, `date` (`YYYY-MM-DD`), `guests`, `available`, `page`, and `per_page` (maximum 50). Results include pagination links and totals. `GET /api/trips/{category}/{id}` returns one trip.

The supported category slugs are `hotel`, `pesawat`, `kereta-api`, `bus-travel`, `antar-bandara`, and `atraksi`.

Create with `POST /api/trips/{category}`, replace with `PUT /api/trips/{category}/{id}`, and delete with `DELETE /api/trips/{category}/{id}`. Writes require an authenticated session for a user whose `role` is `admin`; because these routes use the web session middleware, same-origin browser clients must send the session cookie and CSRF token. Unauthenticated requests receive 401 and non-admin requests receive 403.

Write payloads share `price`, `capacity`, and optional boolean `available`. Category-specific required fields:

- `hotel`: `name`, `location`, `room_type`; optional `facilities`, `check_in_date`, `check_out_date`, and `guest_capacity` (defaults to 2). `capacity` is the available room count. The current MySQL `kamar_hotel` table does not contain location, stay-date, or guest-capacity columns, so hotel results are excluded when those filters are requested; keyword search uses the hotel name, room type, and facilities.
- `pesawat`: `provider`, `code`, `origin`, `destination`, `departure_at`.
- `kereta-api`: `name`, `origin`, `destination`, `departure_at`.
- `bus-travel`: `provider`, `origin`, `destination`, `departure_at`.
- `antar-bandara`: `name`, `airport`, `pickup_location`, `destination`, `vehicle_type`, `departure_at`.
- `atraksi`: `name`, `location`; optional `description`, `operating_from`, `operating_until`. Search supports the database's single `tanggal_operasional` field or the start/end date fields when that schema is used.

The category pages at `/layanan/{category}` and the search form/results at `/` and `/search` use these same database records. The search form submits `location`, `date`, and `guests`; the result page supports an additional category filter. Run the focused feature tests with:

```sh
php artisan test --filter "TripManagementTest|ServicePagesTest"
```

## Registration

`GET /register` displays the registration form and `POST /register` validates and creates a customer account in the existing `users` table. Name, unique email, an eight-character minimum password, matching confirmation, and acceptance of the terms are required. The server assigns the customer role and stores a hashed password. Successful registration signs in the new account and redirects to `/`.

`GET /login` displays the login form, `POST /login` authenticates an existing user through Laravel's session guard, and authenticated users can `POST /logout`. The Blade forms include CSRF tokens and use Laravel's `web` middleware; sessions use the configured session driver. Login and logout redirect to `/`.

Authenticated customers can view `/profil`, edit their details at `/profil/edit`, view their database-backed order history at `/pesanan`, and change their password at `/pengaturan-akun`. These pages require the `user` role. Profile updates allow a unique email, name, optional phone number, and an optional JPG/JPEG/PNG profile image up to 2 MB. Images are stored on Laravel's public disk; run `php artisan storage:link` to serve them. The additive users migration adds nullable `nomor_telepon` and `foto_profil` columns. On an existing installation, apply only this migration with:

```sh
php artisan migrate --path=database/migrations/2026_12_07_000000_add_profile_fields_to_users_table.php
php artisan storage:link
```
