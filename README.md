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


## API Documentation

### Base URL

```text
http://127.0.0.1:8000/api/v1
```

### Authentication

The API uses Laravel Sanctum for authenticated endpoints.

Include the following headers in authenticated requests:

```http
Accept: application/json
Authorization: Bearer YOUR_TOKEN
```

### Events

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| GET | `/events` | Retrieve published events | No |
| GET | `/events/{event}` | Retrieve event details | No |

#### Available Filters

The events endpoint supports:

- `type`: `in_person` or `online`
- `community_id`: Filter by community
- `category_id`: Filter by category
- `date_from`: Events starting on or after this date
- `date_to`: Events starting on or before this date

Example:

```http
GET /api/v1/events?type=online&date_from=2026-12-01
```

Events are paginated with 12 results per page.

### Registrations

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| POST | `/events/{eventId}/registrations` | Register for an event | Required |
| DELETE | `/events/{eventId}/registrations` | Cancel registration | Required |
| POST | `/events/{eventId}/registrations/check-in` | Check in a registered attendee | Required |
| PATCH | `/events/{eventId}/registrations/{userId}/absent` | Mark attendee as absent | Required |

### Standard Response Format

Successful API responses use a consistent JSON structure:

```json
{
    "message": "Operation completed successfully.",
    "data": {}
}
```

Paginated event responses additionally include:

- `meta`: Pagination information.
- `links`: Navigation URLs.

Validation errors and authentication failures are returned as JSON responses.

### HTTP Status Codes

| Status | Description |
|---|---|
| 200 | Request successful |
| 201 | Resource created |
| 401 | Unauthenticated |
| 403 | Forbidden |
| 404 | Resource not found |
| 422 | Validation error |

### Testing

Run the test suite:

```bash
php artisan test
```
