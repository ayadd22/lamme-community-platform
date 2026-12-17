# Lamme Community Platform

A community event management platform built with Laravel. It connects local communities, lets organizers create and manage events, handles registrations with automatic waitlist management, supports attendee check-in, and delivers in-app notifications — all through a server-rendered web interface and a versioned REST API.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Technology Stack](#technology-stack)
- [Features](#features)
- [Project Structure](#project-structure)
- [Installation and Setup](#installation-and-setup)
- [Running the Application](#running-the-application)
- [API Documentation](#api-documentation)
- [Postman Collection](#postman-collection)
- [Testing](#testing)
- [Security](#security)
- [Known Limitations](#known-limitations)
- [License](#license)

---

## Project Overview

Lamme is a modular monolith built on Laravel. All modules run in a single process and share one database, and each module owns its routes, migrations, views, and service provider. Cross-module communication primarily uses shared contracts and domain events, but pragmatic direct model and service dependencies also exist where the coupling is structurally clear — for example, `AuditService` is called directly by `CommunityController`, and the `Event` model is imported directly by both Registrations and Interactions.

### Modules

| Module | Responsibility |
|---|---|
| **Communities** | Community CRUD, membership management (join/leave), owner and organizer roles |
| **Events** | Event creation, publishing, cancellation, cover images, organizer dashboard |
| **Registrations** | RSVP, waitlist, cancellation, check-in, absence marking |
| **Interactions** | Comments and reports on published events, polymorphic file attachments |
| **Notifications** | In-app database notifications triggered by domain events; optionally disabled |
| **Audit** | Structured change logs for community lifecycle actions |
| **Shared** | Cross-module contracts (`CommunityMembershipCheckerInterface`, `EventRegistrationGatewayInterface`, `EventPublisherInterface`) and their implementations |

Modules are loaded by `App\Providers\ModulesServiceProvider`, which scans `Modules/*/app/Providers/*ServiceProvider.php` and registers only the providers listed in `config/modules.php`. Removing a module name from that array deactivates it without changing any other file.

---

## Technology Stack

| Component | Version / Details |
|---|---|
| PHP | ^8.3 (tested on 8.5.13) |
| Laravel | ^13.17 |
| Laravel Sanctum | ^4.0 — API authentication |
| Laravel Horizon | ^5.52 — queue monitoring dashboard |
| Laravel Tinker | ^3.0 |
| PHPUnit | ^12.5 |
| Laravel Pint | ^1.27 — code style |
| Mockery | ^1.6 |
| Database (default) | SQLite (configurable to MySQL, MariaDB, PostgreSQL) |
| Queue backend (default) | Redis (`QUEUE_CONNECTION=redis` in `.env.example`) |
| Cache backend (default) | Database (`CACHE_STORE=database`) |
| Session backend | Database (`SESSION_DRIVER=database`) |

---

## Features

### Communities

- Any authenticated user can create a community and becomes its owner automatically.
- The owner receives the `organizer` role in the new community's membership table.
- Communities support two roles: `member` and `organizer`.
- Members can join and leave active communities.
- The owner can update and delete the community. Organizers of that specific community can also update it.
- Community status: `active` or `inactive`.

### Events

- Organizers create events in `draft` status and publish them when ready.
- Events belong to one community and optionally one category.
- Event types: `in_person` (requires `location`) or `online` (requires `online_url`).
- Visibility: `public` or `community_only` (visible only to community members).
- Cover images are stored on the private disk and served through a dedicated route.
- Event lifecycle: `draft` → `published` → `cancelled` or `completed`.
- `completed` status is set automatically by the `events:complete-expired` command.

### Registrations and Waitlist

- Users can register for published events that have not yet started.
- When capacity is reached, new registrations receive `waitlisted` status and a `waitlist_position`.
- Cancelling a confirmed registration automatically promotes the first waitlisted user (FIFO).
- Cancelling a waitlisted registration does not trigger promotion.
- Registration records are reused on re-registration rather than creating duplicates.
- Registration statuses: `confirmed`, `waitlisted`, `cancelled`, `attended`, `absent`.
- `attended` and `absent` registrations cannot be cancelled.

### Check-In and Absence

- Confirmed registrations receive a unique one-time UUID check-in code (never exposed through the API).
- Only the event organizer can perform check-in via `POST /api/v1/events/{id}/registrations/check-in`.
- After successful check-in, the code is cleared and the status becomes `attended`.
- Organizers can manually mark confirmed registrations as `absent`.
- The `events:complete-expired` command automatically marks all un-checked-in confirmed registrations as `absent` after the event ends.

### Comments and Reports

- Any user can view comments on published events (public endpoint).
- Authenticated users can post comments (`body`: 2–5000 characters).
- The comment author or the event organizer can delete a comment.
- Authenticated users can report events (`reason`: 5–3000 characters).
- A user cannot submit a second report for the same event while a `pending` report already exists.
- `admin_notes` are stored on reports but never exposed through the API.

### Notifications

- Four notification types delivered to the `database` channel:
  - `registration_confirmed` — sent when a registration is confirmed. Queued (`ShouldQueue`).
  - `waitlist_promoted` — sent when a waitlisted user is promoted. Queued (`ShouldQueue`).
  - `event_cancelled` — sent to all confirmed and waitlisted registrants when an event is cancelled. Queued (`ShouldQueue`).
  - `event_reminder` — sent by the `events:send-reminders` command using `notifyNow()`, which persists the notification synchronously rather than dispatching it through the queue.
- Notifications are toggled globally by `NOTIFICATIONS_ENABLED` in `.env`. When set to `false`, no listeners are registered and no notifications are sent. The API routes remain available.
- Reminder deduplication: the command checks the `notifications` table before sending to avoid duplicate reminders.

### Audit Logging

- Community lifecycle actions are recorded in `audit_logs`: `community.created`, `community.updated`, `community.deleted`, `community.joined`, `community.left`.
- Each log entry captures `old_values`, `new_values`, the acting user's ID, and the request IP address.

### Organizer Dashboard

- Accessible at `/organizer/dashboard` (requires the `organizer` middleware).
- Lists all events owned by the authenticated user.
- Linked organizer pages show registrations, support check-in, and allow marking absences.

---

## Project Structure

```
lamme-community-platform/
├── app/
│   ├── Console/Commands/
│   │   ├── CompleteExpiredEvents.php
│   │   └── SendEventReminders.php
│   ├── Http/Middleware/
│   │   ├── EnsureOrganizer.php
│   │   └── SecurityHeaders.php
│   ├── Models/User.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── HorizonServiceProvider.php
│   │   └── ModulesServiceProvider.php
│   └── View/Components/Badge.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── modules.php          ← controls which modules are active
│   └── ...
├── database/
│   ├── migrations/          ← core Laravel migrations
│   └── database.sqlite      ← default SQLite file
├── Modules/
│   ├── Audit/
│   ├── Communities/
│   ├── Events/
│   ├── Interactions/
│   ├── Notifications/
│   ├── Registrations/
│   └── Shared/
├── postman/
│   ├── Lamme_Community_Platform.postman_collection.json
│   └── Lamme_Local.postman_environment.json
├── resources/views/
│   ├── auth/login.blade.php
│   └── components/
│       ├── alert.blade.php
│       ├── badge.blade.php
│       └── layouts/
│           ├── app.blade.php
│           └── organizer.blade.php
├── routes/
│   ├── console.php          ← scheduler definitions
│   └── web.php              ← login/logout + root redirect
└── tests/
    ├── Feature/
    └── Unit/
```

Each module under `Modules/` follows this internal structure:

```
Modules/<Name>/
├── app/
│   ├── Enums/
│   ├── Events/              ← domain events (Registrations, Events modules)
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Listeners/           ← Notifications module
│   ├── Models/
│   ├── Notifications/       ← Notifications module
│   ├── Observers/           ← Events module
│   ├── Policies/            ← Communities module
│   ├── Providers/
│   └── Services/
├── config/                  ← Notifications module only
├── database/migrations/
├── resources/views/         ← Communities, Events, Registrations modules
└── routes/
    ├── api.php
    └── web.php
```

---

## Installation and Setup

### Prerequisites

| Requirement | Minimum version |
|---|---|
| PHP | 8.3 |
| Composer | 2.x |
| Node.js | 18+ (for asset compilation) |
| Redis | Any current release (required for the default queue driver) |

> **Queue driver**: `.env.example` sets `QUEUE_CONNECTION=redis`. If you do not have Redis available locally, change this to `QUEUE_CONNECTION=database` before running migrations. The database queue driver works without any additional services.

### 1. Clone the repository

```bash
git clone <repository-url> lamme-community-platform
cd lamme-community-platform
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Install Node dependencies and build assets

```bash
npm install
npm run build
```

### 4. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and review these values before continuing:

```dotenv
APP_NAME=Lamme
APP_URL=http://127.0.0.1:8000

# Database — SQLite is the default; no changes needed for local development
DB_CONNECTION=sqlite

# Queue — change to 'database' if Redis is not available
QUEUE_CONNECTION=redis

# Cache — 'database' by default; change to 'redis' to use Redis
CACHE_STORE=database

# Notifications — set to false to disable all notification delivery
NOTIFICATIONS_ENABLED=true
```

### 5. Create the SQLite database file

The default database is `database/database.sqlite`. If the file does not exist, create it:

```bash
# Linux / macOS
touch database/database.sqlite

# Windows (PowerShell)
New-Item -ItemType File -Path database/database.sqlite
```

### 6. Run migrations

```bash
php artisan migrate
```

This runs all core and module migrations in a single step. Modules load their own migrations through their service providers.

### 7. Create the storage symlink

Cover images are served from the private disk through a dedicated controller route. No symlink is required for private files.

If you need to serve public files:

```bash
php artisan storage:link
```

### 8. (Optional) Seed the database

A basic `DatabaseSeeder` is included. Run it to create initial records for local development:

```bash
php artisan db:seed
```

---

## Running the Application

### Development server

```bash
php artisan serve
```

The application will be available at `http://127.0.0.1:8000`.

### Queue worker

Three of the four notification types implement `ShouldQueue` and are delivered through the queue (`registration_confirmed`, `waitlist_promoted`, `event_cancelled`). Without a running queue worker, these will not be delivered. The fourth type (`event_reminder`) is sent synchronously by the scheduler command and does not require a queue worker. Start a worker with:

```bash
php artisan queue:work
```

If you are using Redis and have Horizon configured:

```bash
php artisan horizon
```

Horizon's dashboard is available at `/horizon` in non-production environments.

> **Note**: The default `QUEUE_CONNECTION` in `.env.example` is `redis`. If you changed it to `database`, use `php artisan queue:work` with no additional configuration.

### Scheduler

Two commands run on an hourly schedule (defined in `routes/console.php`):

| Command | Purpose |
|---|---|
| `events:send-reminders` | Sends `event_reminder` notifications to confirmed registrants for events starting within 24 hours |
| `events:complete-expired` | Marks ended published events as `completed` and un-checked-in registrations as `absent` |

Both commands use `withoutOverlapping()` to prevent concurrent executions.

To run the scheduler continuously:

```bash
php artisan schedule:work
```

To run a single scheduler tick manually (useful for testing):

```bash
php artisan schedule:run
```

To run either command directly:

```bash
php artisan events:send-reminders
php artisan events:complete-expired
```

### Module activation and deactivation

Modules are listed in `config/modules.php`. To deactivate a module, remove its name from the `enabled` array. All seven modules are active by default:

```php
'enabled' => [
    'Audit',
    'Communities',
    'Events',
    'Interactions',
    'Notifications',
    'Registrations',
    'Shared',
],
```

---

## API Documentation

### Base URL

```
http://127.0.0.1:8000/api/v1
```

### Authentication

Protected endpoints use **Laravel Sanctum bearer token** authentication. Send the token in the `Authorization` header:

```http
Accept: application/json
Authorization: Bearer <your-token>
```

> **Important limitation**: The `User` model does not currently include the `Laravel\Sanctum\HasApiTokens` trait. Without it, `createToken()` is not available and personal access tokens cannot be issued. To enable token creation, add the trait to `app/Models/User.php`:
>
> ```php
> use Laravel\Sanctum\HasApiTokens;
>
> class User extends Authenticatable
> {
>     use HasApiTokens, HasFactory, Notifiable;
> }
> ```
>
> Then generate a token in Tinker:
>
> ```bash
> php artisan tinker
> ```
>
> ```php
> $user = \App\Models\User::first();
> echo $user->createToken('api')->plainTextToken;
> ```
>
> The `personal_access_tokens` table already exists and `auth:sanctum` middleware is fully configured. Only the trait on `User` is missing.

### Standard response envelope

All API responses wrap their payload in a consistent structure:

```json
{
    "message": "Human-readable status message.",
    "data": {}
}
```

Paginated responses include two additional top-level keys:

```json
{
    "message": "...",
    "data": [],
    "meta": {
        "current_page": 1,
        "last_page": 3,
        "per_page": 12,
        "total": 30
    },
    "links": {
        "first": "...",
        "last": "...",
        "prev": null,
        "next": "..."
    }
}
```

### HTTP status codes

| Code | Meaning |
|---|---|
| `200` | Success |
| `201` | Resource created |
| `401` | Unauthenticated (no token or invalid token) |
| `403` | Forbidden (authenticated but not authorized) |
| `404` | Not found |
| `422` | Validation error |

Validation error responses include an `errors` object keyed by field name. All API error responses are JSON (the application detects `api/*` paths and JSON-expecting requests automatically).

### Rate limiting

API routes are limited to **60 requests per minute** per authenticated user (by user ID) or per IP address for unauthenticated requests.

---

### Communities

All community endpoints require a Sanctum bearer token (`auth:sanctum`).

| Method | Endpoint | Authorization | Description |
|---|---|---|---|
| `GET` | `/api/v1/communities` | Any authenticated user | Paginated list of communities (10 per page) |
| `POST` | `/api/v1/communities` | Any authenticated user | Create a community; creator becomes owner and organizer |
| `GET` | `/api/v1/communities/{id}` | Any authenticated user (member required for inactive) | Get a single community |
| `PUT` | `/api/v1/communities/{id}` | Owner or organizer of **that specific community** | Update community details |
| `DELETE` | `/api/v1/communities/{id}` | Owner only | Delete a community |
| `POST` | `/api/v1/communities/{id}/join` | Any authenticated non-member | Join an active community |
| `DELETE` | `/api/v1/communities/{id}/leave` | Member who is not the owner | Leave a community |

**Create / Update request fields:**

| Field | Required | Rules |
|---|---|---|
| `name` | Yes (create) | string, max 255 |
| `slug` | No | auto-generated from `name` on create; lowercase alphanumeric with hyphens, unique |
| `description` | No | string |
| `city` | No | string, max 255 |

---

### Events

Event listing and detail are **public** (no authentication required). Authenticated users additionally see `community_only` events for communities they belong to.

| Method | Endpoint | Auth required | Description |
|---|---|---|---|
| `GET` | `/api/v1/events` | No | Paginated list of published upcoming events (12 per page) |
| `GET` | `/api/v1/events/{id}` | No (required for `community_only`) | Get a single published event |

#### Filters for `GET /api/v1/events`

All filter parameters are optional:

| Parameter | Type | Description |
|---|---|---|
| `type` | `in_person` or `online` | Filter by event type |
| `community_id` | integer | Filter by community |
| `category_id` | integer | Filter by category |
| `date_from` | date (YYYY-MM-DD) | Events starting on or after this date |
| `date_to` | date (YYYY-MM-DD) | Events starting on or before this date (must be ≥ `date_from`) |
| `page` | integer | Page number |

Example:

```http
GET /api/v1/events?type=in_person&date_from=2027-01-01&page=2
```

---

### Registrations

All registration endpoints require a Sanctum bearer token. The `{eventId}` parameter is an integer.

| Method | Endpoint | Authorization | Description |
|---|---|---|---|
| `POST` | `/api/v1/events/{eventId}/registrations` | Any authenticated user | Register for an event; returns `confirmed` or `waitlisted` status |
| `DELETE` | `/api/v1/events/{eventId}/registrations` | The registered user | Cancel own registration |
| `POST` | `/api/v1/events/{eventId}/registrations/check-in` | Event organizer only | Check in an attendee using their code |
| `PATCH` | `/api/v1/events/{eventId}/registrations/{userId}/absent` | Event organizer only | Mark a confirmed registration as absent |

**Check-in request body:**

```json
{
    "check_in_code": "550e8400-e29b-41d4-a716-446655440000"
}
```

> `check_in_code` is never included in registration API responses.

---

### Interactions (Comments and Reports)

| Method | Endpoint | Auth required | Description |
|---|---|---|---|
| `GET` | `/api/v1/events/{event}/comments` | No | Paginated comments for a published event (15 per page) |
| `POST` | `/api/v1/events/{event}/comments` | Yes | Post a comment |
| `DELETE` | `/api/v1/events/{event}/comments/{commentId}` | Yes (author or organizer) | Delete a comment |
| `POST` | `/api/v1/events/{event}/reports` | Yes | Submit a report against an event |

**Comment body field:** `body` — required string, 2–5000 characters.

**Report reason field:** `reason` — required string, 5–3000 characters. Only one pending report per user per event is allowed.

---

### Notifications

All notification endpoints require a Sanctum bearer token. Notification IDs are UUIDs.

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/notifications` | Paginated list of own notifications (15 per page); `meta.unread_count` included |
| `PATCH` | `/api/v1/notifications/{notificationId}/read` | Mark a single notification as read |
| `PATCH` | `/api/v1/notifications/read-all` | Mark all notifications as read |

Notification `type` values in `data`: `registration_confirmed`, `waitlist_promoted`, `event_cancelled`, `event_reminder`.

> These endpoints are always registered when the `Notifications` module is enabled in `config/modules.php`. Setting `NOTIFICATIONS_ENABLED=false` stops listeners from registering (no new notifications will be created) but does not remove the routes.

---

## Postman Collection

A Postman collection and environment are included in the `postman/` directory:

```
postman/
├── Lamme_Community_Platform.postman_collection.json
└── Lamme_Local.postman_environment.json
```

### Importing

1. Open Postman.
2. Click **Import** and select both JSON files.
3. The collection `Lamme Community Platform API` and the environment `Lamme Local Environment` will appear.
4. Select `Lamme Local Environment` as the active environment.

### Variables

| Variable | Default | Purpose |
|---|---|---|
| `base_url` | `http://127.0.0.1:8000` | Server root URL |
| `token` | *(empty)* | Sanctum bearer token — see note below |
| `community_id` | `1` | Sample — replace with an actual community ID |
| `event_id` | `1` | Sample — replace with an actual published event ID |
| `comment_id` | `1` | Sample — replace with an actual comment ID |
| `user_id` | `1` | Sample — replace with the ID of a user with a confirmed registration |
| `notification_id` | *(empty)* | Auto-populated by the List Notifications test script |

### Obtaining a token

The `User` model does not currently include `HasApiTokens`. Before calling `createToken()`, add the trait (see [Authentication](#authentication) in the API Documentation section above). Then:

```bash
php artisan tinker
```

```php
$user = \App\Models\User::first();
echo $user->createToken('postman')->plainTextToken;
```

Paste the output into the `token` variable in the `Lamme Local Environment`.

### Scripts

The **List Notifications** request includes a test script that automatically saves the first returned notification's UUID to the `notification_id` collection variable, so the mark-as-read requests work without manual copy-paste.

---

## Testing

### Running all tests

```bash
php artisan test
```

### Running tests without coverage

```bash
php artisan test --no-coverage
```

### Running a specific test file

```bash
php artisan test tests/Feature/Registrations/RegistrationTest.php
php artisan test tests/Feature/Events/EventTest.php
php artisan test tests/Feature/Communities/CommunityTest.php
php artisan test tests/Unit/DatabaseCommunityMembershipCheckerTest.php
php artisan test tests/Unit/LaravelEventPublisherTest.php
```

### Running a specific test group by directory

```bash
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

### Latest verified result

```
115 tests, 115 passed, 353 assertions
```

All tests pass with no failures or errors.

### Test organization

The test suite contains both Feature tests and Unit tests.

**Feature tests** cover end-to-end behaviour through HTTP requests, database interactions, and service calls. They live under `tests/Feature/`, organized by module:

| File | Type | Tests |
|---|---|---|
| `Feature/Registrations/RegistrationTest.php` | Feature | 27 |
| `Feature/Events/EventTest.php` | Feature | 22 |
| `Feature/Communities/CommunityTest.php` | Feature | 19 |
| `Feature/Notifications/NotificationTest.php` | Feature | 9 |
| `Feature/Interactions/CommentApiTest.php` | Feature | 8 |
| `Feature/Interactions/ReportApiTest.php` | Feature | 5 |
| `Feature/Commands/EventCommandsTest.php` | Feature | 5 |
| `Feature/Components/BladeComponentsTest.php` | Component/Blade | 9 |
| `Feature/Notifications/NotificationModuleTest.php` | Feature | 2 |
| `Feature/Audit/AuditServiceTest.php` | Feature | 2 |
| `Feature/Audit/RegistrationObserverTest.php` | Feature | 2 |
| `Feature/ExampleTest.php` | Feature (placeholder) | 1 |

**Unit tests** isolate individual classes without touching the database or HTTP layer. They live under `tests/Unit/`:

| File | Type | Tests |
|---|---|---|
| `Unit/DatabaseCommunityMembershipCheckerTest.php` | Unit | 2 |
| `Unit/LaravelEventPublisherTest.php` | Unit | 1 |
| `Unit/ExampleTest.php` | Unit (placeholder) | 1 |

Per-file totals sum to **115**, matching the verified run result.

No code coverage measurement has been performed; no coverage percentage is claimed.

All Feature test classes use `RefreshDatabase` to reset state between tests. Unit tests use mocks and do not interact with the database. The base `TestCase` has no customizations. API tests authenticate using `actingAs($user)` with the Sanctum guard.

---

## Security

### Authentication

- **Web**: session-based authentication. Login at `POST /login`; session is regenerated on success. Organizers are redirected to the organizer dashboard; regular users to the event listing.
- **API**: Laravel Sanctum bearer tokens via `auth:sanctum` middleware. See the [Authentication limitation](#authentication) above regarding `HasApiTokens`.

### Authorization

- `CommunityPolicy` gates all community operations (`view`, `create`, `update`, `delete`, `join`, `leave`).
- Event operations (publish, cancel, update) are authorized inline in `EventController` by comparing the authenticated user's ID to `event.organizer_id`.
- Registration check-in and absent marking are authorized inline in `RegistrationController` by the same comparison.
- The `organizer` middleware (`EnsureOrganizer`) blocks access to organizer dashboard routes if the user holds no organizer role in any community.

### CSRF

All web forms include `@csrf`. Laravel's CSRF middleware is active on all web routes. API routes are exempt (stateless token auth).

### Security headers

Applied globally by `SecurityHeaders` middleware on every response:

| Header | Value |
|---|---|
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `DENY` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (HTTPS only) |

The `SecurityHeaders` middleware calls `$response->headers->remove('X-Powered-By')` on every response. This removes the header when it is set by the application layer, but whether it appears in practice depends on the web server and PHP configuration — a server-level `expose_php` setting or server header can re-add it independently of Laravel. The middleware makes a best-effort attempt to suppress it at the application level.

### Input validation

All create and update operations pass through `FormRequest` classes or inline `$request->validate()` calls. Enum fields use `Rule::enum()`. Validation errors return `422` with a JSON `errors` object.

### Rate limiting

60 requests per minute per user ID (authenticated) or IP address (unauthenticated), applied to all `api/*` routes via `throttle:api`.

### Mass assignment protection

The `User` model uses `#[Fillable]` and `#[Hidden]` PHP attributes. All other models declare explicit `$fillable` arrays.

### Output escaping

All Blade templates use `{{ }}` syntax, which applies `htmlspecialchars`. No `{!! !!}` unescaped rendering is used for user-supplied content.

### File uploads

Cover images are validated as `image`, `mimes:jpg,jpeg,png,webp`, maximum 5120 KB. Stored using Laravel's random-filename `store()` method on the `private` disk. Files are served through `EventController::cover()`, which sets `Content-Type` and `X-Content-Type-Options` explicitly.

---

## Known Limitations

The following limitations are verified against the source code.

| Limitation | Detail |
|---|---|
| `HasApiTokens` not on `User` | `createToken()` is unavailable without adding `Laravel\Sanctum\HasApiTokens` to `app/Models/User.php`. The `personal_access_tokens` table exists and `auth:sanctum` middleware works, but token issuance requires the trait. |
| No token issuance endpoint | There is no `POST /api/v1/tokens` or similar endpoint. Tokens must be created via Tinker after adding the trait. |
| Cache population not implemented | `EventObserver` clears cache keys (`events.index`, `events.upcoming`, `events.show.*`) on model changes, but no `Cache::remember()` calls exist in controllers. The cache invalidation infrastructure is in place but the cache is never populated by application code. |
| No formal `EventPolicy` | Event authorization (publish, cancel, update) uses inline `abort_unless` checks rather than a registered Policy class, unlike the Communities module which uses `CommunityPolicy`. |
| No `@seats` directive | The design planned a `@seats` Blade directive. Only `@datetime` and `@organizer` are implemented. |
| Interactions are API-only | Comments and reports have no Blade views or web routes. They are accessible through the API only. |
| No cancellation time restriction | The original design described a rule preventing cancellation within three hours of the event start. `RegistrationService::cancel()` does not enforce this restriction. |
| No admin interface | The `admin_notes` column on `reports` and report status transitions beyond `pending` have no implemented management interface. |
| Audit scope | Community lifecycle actions and registration status changes are recorded in `audit_logs`. Event cancellations, check-in events, and other operations are not audited. |
| Redis required for default queue | `.env.example` sets `QUEUE_CONNECTION=redis`. Without a Redis instance, change this to `database` before running the application. |
| Notifications disabled = routes still active | Setting `NOTIFICATIONS_ENABLED=false` stops listener registration but does not remove the notification API routes, because routes are loaded by `ModulesServiceProvider` unconditionally for all enabled modules. |
| No code coverage measurement | The test suite passes (115 tests, 353 assertions) but no coverage report has been generated. No coverage percentage is claimed. |

---

## License

The `composer.json` declares this project as MIT licensed. No `LICENSE` file is present in the repository root.

```
MIT License
```
