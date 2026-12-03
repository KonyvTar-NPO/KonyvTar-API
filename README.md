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

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Desktop offline sync API

The desktop application uses the API over HTTPS and stores its own SQLite cache. It must not connect to the server's MySQL database. Authenticate with Sanctum, then send `POST /api/v1/sync/commands` with up to 100 queued commands (1 MiB batch, 64 KiB per payload):

```json
{"commands":[{"command_id":"client-generated-uuid","type":"book.update","target":"9780000000000","expected_version":3,"payload":{"title":"Updated title"}}]}
```

Supported types are `book.update`, `copy.update`, `borrowing.create`, `borrowing.update`, `borrowing.return`, and `borrowing.delete`. `target` is the ISBN, inventory code, or borrowing UUID for the relevant update/delete/return; `payload` contains the fields accepted by the corresponding existing API operation. `expected_version` is required for updates, returns, and deletes. Book, copy, and borrowing resources expose `sync_version`; send the cached value. If the record changed since it was cached or disappeared, the command returns a `conflict` result with current version details when available. Resolve the conflict against fresh server data and submit the edited command with a new ID.

Each result includes `command_id`, `success`, `status`, `result`, and `replayed`. Results are processed in submitted order and processing continues after a failure. Successes, validation/authorization failures, and conflicts are recorded per authenticated user and command ID. Retrying the same ID with the same type, target, expected version, and payload returns the stored result; reusing the ID with different content returns `conflict` (`command_id_reused`). Unexpected server failures roll back both the business operation and command claim, so the client can safely retry. Failed commands remain in the client queue for review. Idempotency records have no automatic expiry.

After synchronization, apply successful returned records and refresh from the canonical `GET /api/v1/books`, `GET /api/v1/book-copies`, authenticated `GET /api/v1/borrowings`, and `GET /api/v1/users` endpoints where the user's role permits access (follow pagination links until complete). In production the sync endpoint rejects non-HTTPS requests. The server stores hashes and outcomes, not submitted payloads, and does not log command contents or credentials.
