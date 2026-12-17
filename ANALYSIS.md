# Lamme Community Platform
## Technical Analysis Document

---

## 1. Project Overview

### Purpose and Objectives

Lamme is a community event management platform that connects local communities and enables them to organize events, manage memberships, accept registrations, handle waiting lists, and track attendance. The platform targets both end users through a server-rendered web interface and mobile clients through a versioned REST API.

### Main System Features

- Community creation and membership management with owner and organizer roles.
- Event creation, publishing, and cancellation by community organizers.
- Event registration with automatic capacity enforcement and waiting list management.
- Attendee check-in using unique one-time codes.
- Automatic promotion of waitlisted users when confirmed registrations are cancelled.
- Scheduled commands that complete expired events and send pre-event reminders.
- Comment and report submission against published events via the API.
- Audit logging of community lifecycle actions.
- An optional, configurable notifications module that delivers in-app notifications.

### Technology Stack

| Component | Technology |
|---|---|
| Language | PHP 8.5.13 |
| Framework | Laravel 13 (`laravel/framework ^13.17`) |
| API Authentication | Laravel Sanctum (`laravel/sanctum ^4.0`) |
| Queue Monitoring | Laravel Horizon (`laravel/horizon ^5.52`) |
| Default Database | SQLite (configurable to MySQL, MariaDB, PostgreSQL) |
| Queue Backend | Redis (default from `.env.example`, `QUEUE_CONNECTION=redis`) |
| Cache Backend | Database (default `CACHE_STORE=database`; Redis store configured but not active by default) |
| Testing | PHPUnit 12 |
| Code Style | Laravel Pint |

### Development Environment

The application uses SQLite as its default database for local development. The queue driver defaults to Redis as declared in `.env.example`. The cache store defaults to the database driver. Redis connection parameters are configured in `config/database.php` using the `phpredis` client.

---

## 2. System Architecture

### Overall Architecture

The platform follows a **modular monolith** architecture built on top of the standard Laravel MVC pattern. All modules run within the same Laravel process and share a single database; there is no micro-services separation. The architecture promotes module cohesion through dedicated Service Providers, contracts, and domain events, while accepting pragmatic direct dependencies between modules where the relationship is well-defined (for example, the Events module's `Event` model is imported directly by Registrations and Interactions).

Business logic is primarily concentrated in service classes. Authorization uses Laravel Policies for community operations and inline `abort_unless` guards for event and registration operations.

### Modular Architecture

Each feature is contained in a self-managed module under the `Modules/` directory. Modules register their own migrations, routes, views, and service bindings through dedicated Service Providers.

Module discovery and loading is handled by `App\Providers\ModulesServiceProvider`, which scans `Modules/*/app/Providers/*ServiceProvider.php` at boot time and registers only the providers listed in `config/modules.php`. This mechanism makes individual modules activatable and deactivatable without modifying application code.

The active modules declared in `config/modules.php` are:

```
Audit, Communities, Events, Interactions, Notifications, Registrations, Shared
```

### Module Organization

```
Modules/
├── Audit/
│   ├── app/
│   │   ├── Models/AuditLog.php
│   │   ├── Providers/AuditServiceProvider.php
│   │   └── Services/AuditService.php
│   └── database/migrations/
│
├── Communities/
│   ├── app/
│   │   ├── Enums/
│   │   ├── Http/Controllers/
│   │   ├── Http/Requests/
│   │   ├── Http/Resources/
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Providers/
│   │   └── Services/
│   ├── database/migrations/
│   ├── resources/views/
│   └── routes/
│
├── Events/
│   ├── app/
│   │   ├── Enums/
│   │   ├── Events/
│   │   ├── Http/Controllers/
│   │   ├── Http/Requests/
│   │   ├── Http/Resources/
│   │   ├── Models/
│   │   ├── Observers/
│   │   ├── Providers/
│   │   └── Support/
│   ├── database/migrations/
│   ├── resources/views/
│   └── routes/
│
├── Interactions/
│   ├── app/
│   │   ├── Enums/
│   │   ├── Http/Controllers/
│   │   ├── Http/Resources/
│   │   ├── Models/
│   │   └── Providers/
│   ├── database/migrations/
│   └── routes/
│
├── Notifications/
│   ├── app/
│   │   ├── Http/Controllers/
│   │   ├── Http/Resources/
│   │   ├── Listeners/
│   │   ├── Notifications/
│   │   └── Providers/
│   ├── config/
│   ├── database/migrations/
│   └── routes/
│
├── Registrations/
│   ├── app/
│   │   ├── Enums/
│   │   ├── Events/
│   │   ├── Http/Controllers/
│   │   ├── Http/Resources/
│   │   ├── Models/
│   │   ├── Observers/
│   │   ├── Providers/
│   │   └── Services/
│   ├── database/migrations/
│   ├── resources/views/
│   └── routes/
│
└── Shared/
    ├── app/
    │   ├── Contracts/
    │   ├── Providers/
    │   └── Support/
    └── (no migrations, no routes)
```

PSR-4 autoload paths for all modules are declared in `composer.json`, mapping each `Modules\<Name>\` namespace directly to `Modules/<Name>/app/`.

### Main Architectural Principles

- **Modular monolith**: all modules run in the same process and share one database, organized as self-contained units each with their own provider, routes, migrations, and views.
- **Bounded module communication**: modules prefer contracts and domain events for cross-module interaction, but direct model imports are used where the coupling is structurally unavoidable (e.g. `Event` model imported by Registrations and Interactions).
- **Contract-based communication**: cross-module service dependencies are expressed through interfaces defined in the Shared module and resolved through the Laravel Service Container.
- **Domain event communication**: modules publish domain events using `EventPublisherInterface`; other modules listen without tight coupling to the publisher.
- **Service-layer business logic**: significant business rules live in service classes rather than controllers. Some controllers (notably `EventController` and `CommunityController`) contain inline authorization and direct service calls where a formal service class was not created.
- **Mixed authorization strategy**: `CommunityPolicy` is registered via the Gate for community operations. Event and registration authorization is performed inline with `abort_unless` checks in controllers; no `EventPolicy` or `RegistrationPolicy` class exists.

---

## 3. Module Analysis

### 3.1 Shared Module

**Namespace**: `Modules\Shared`

**Responsibilities**: defines the cross-module contracts and their concrete implementations that do not belong to any single feature module.

**Contracts** (`Modules\Shared\Contracts\`):

| Interface | Purpose |
|---|---|
| `CommunityMembershipCheckerInterface` | Check whether a user is a member of a given community. |
| `EventRegistrationGatewayInterface` | Retrieve an event record for registration purposes, including a locking variant. |
| `EventPublisherInterface` | Dispatch a domain event object through the application event system. |

**Implementations**:

- `LaravelEventPublisher` wraps Laravel's `Illuminate\Contracts\Events\Dispatcher` and delegates to it via `dispatch()`. It is the sole implementation of `EventPublisherInterface`.

**Service Provider**: `SharedServiceProvider` binds `EventPublisherInterface` to `LaravelEventPublisher`.

---

### 3.2 Communities Module

**Namespace**: `Modules\Communities`

**Responsibilities**: manage communities, control membership, and expose community data to both web and API consumers.

**Models**:

- `Community`: fillable fields are `owner_id`, `name`, `slug`, `description`, `city`, `status`. Status is cast to `CommunityStatus`. Has a polymorphic `auditLogs()` relationship to `AuditLog`.
- `CommunityMembership`: fillable fields are `community_id`, `user_id`, `role`, `joined_at`. Role is cast to `MembershipRole`. `joined_at` defaults to the current timestamp via the database default.

**Controllers**:

- `CommunityController` handles web routes for CRUD operations plus `join` and `leave` actions. It calls `AuditService::log()` directly for all state-changing operations (community created, updated, deleted, joined, left).
- `CommunityApiController` handles Sanctum-authenticated API routes with the same CRUD and membership actions.

**Service**: `DatabaseCommunityMembershipChecker` implements `CommunityMembershipCheckerInterface` by querying the `community_memberships` table directly with `DB::table()`.

**Policy**: `CommunityPolicy` gates `view`, `create`, `update`, `delete`, `join`, and `leave` operations. Update is permitted to either the community owner or any organizer of that community. Only the owner may delete.

**Form Requests**:

- `StoreCommunityRequest` auto-generates a slug from the community name if one is not supplied, enforces uniqueness on the `communities.slug` column, and delegates authorization to the `create` policy check.
- `UpdateCommunityRequest` allows partial updates and applies a unique slug constraint that ignores the current record.

**Service Provider**: `CommunitiesServiceProvider` binds `CommunityMembershipCheckerInterface` to `DatabaseCommunityMembershipChecker`, loads migrations, and registers `CommunityPolicy` via `Gate::policy()`.

**Interactions with other modules**: reads `AuditService` from the Audit module directly (the Audit module exposes a concrete service rather than a contract).

---

### 3.3 Events Module

**Namespace**: `Modules\Events`

**Responsibilities**: manage events and categories, enforce event lifecycle transitions, serve event data to web and API clients, and store cover images.

**Models**:

- `Event`: fillable fields include `community_id`, `organizer_id`, `category_id`, `title`, `slug`, `description`, `type`, `visibility`, `status`, `starts_at`, `ends_at`, `location`, `online_url`, and `capacity`. All enum fields are cast to their respective PHP enum types. Provides three query scopes: `scopePublished()`, `scopeUpcoming()` (published and future, ordered by `starts_at`), and `scopeForCommunity()`.
- `Category`: fillable fields are `name`, `slug`, `description`.

**Controllers**:

- `EventController` handles web routes: public event listing with filtering (`index`), event detail (`show`), create form (`create`), store new event (`store`), edit form (`edit`), update event (`update`), publish transition (`publish`), cancel transition (`cancel`), and cover image serving (`cover`). Authorization for publish/cancel/update is performed inline with `abort_unless` on `organizer_id`. Cover images are served from the private disk with correct `Content-Type` headers.
- `EventApiController` handles read-only API routes: `index` with filtering and visibility enforcement, `show` with community-only event access control.
- `OrganizerDashboardController` returns a paginated list of events owned by the authenticated user.

**Domain Event**: `EventCancelled` carries `eventId` and `communityId`. Dispatched by `EventController::cancel()` using native `event()`.

**Observer**: `EventObserver` clears three cache keys — `events.index`, `events.upcoming`, and `events.show.{id}` — on every `created`, `updated`, and `deleted` callback. Registered in `EventsServiceProvider::boot()`.

**Support**: `EloquentEventRegistrationGateway` implements `EventRegistrationGatewayInterface`. `lockForRegistration()` uses Eloquent's `lockForUpdate()` to acquire a row lock.

**Form Requests**:

- `StoreEventRequest`: cover image validated as `image`, `mimes:jpg,jpeg,png,webp`, maximum 5120 KB. Location is `required_if:type,in_person`; `online_url` is `required_if:type,online`.
- `UpdateEventRequest`: partial update rules with the same conditional location/URL logic, extending to `prohibited_if` constraints to prevent setting a location on an online event and vice versa.

**Service Provider**: `EventsServiceProvider` binds `EventRegistrationGatewayInterface` to `EloquentEventRegistrationGateway` and registers `EventObserver`.

---

### 3.4 Registrations Module

**Namespace**: `Modules\Registrations`

**Responsibilities**: handle event registration, cancellation, waitlist management, check-in, and absent marking. All critical operations run inside database transactions with row-level locking.

**Model**: `Registration` has fields `event_id`, `user_id`, `status`, `check_in_code`, `checked_in_at`, and `waitlist_position`.

**Service**: `RegistrationService` is the central business logic class with four public methods:

| Method | Behaviour |
|---|---|
| `register(int $eventId, int $userId)` | Locks the event row, counts reserved seats, assigns `confirmed` or `waitlisted` status. Reuses an existing cancelled record by updating it in place and resetting `created_at`. Publishes `RegistrationConfirmed` after the transaction if the status is `confirmed`. |
| `cancel(int $eventId, int $userId)` | Locks the event and registration rows. Prevents cancellation of `attended` or `absent` registrations. If the cancelled registration was `confirmed`, calls `promoteNextWaitlisted()`. |
| `checkIn(string $checkInCode)` | Locks the event and registration rows. Validates that the code belongs to a `confirmed` registration. Sets status to `attended`, records `checked_in_at`, and clears `check_in_code`. |
| `markAbsent(int $eventId, int $userId)` | Locks both rows, verifies `confirmed` status, sets status to `absent`. |

The private `promoteNextWaitlisted()` method selects the next waitlisted registration ordered by `waitlist_position` then `id`, promotes it to `confirmed`, generates a new `check_in_code`, and publishes `WaitlistPromoted` via `DB::afterCommit()` to ensure the event is dispatched only after the outer transaction commits.

**Domain Events** (published by `RegistrationService`):

- `RegistrationConfirmed`: carries `registrationId`, `eventId`, `userId`.
- `WaitlistPromoted`: carries `registrationId`, `eventId`, `userId`.

**Controllers**:

- `RegistrationController` (API): `store`, `destroy`, `checkIn`, `markAbsent`. Organizer authorization for check-in and absent marking is verified inline by comparing `event.organizer_id` with the authenticated user.
- `RegistrationWebController` (web): `store` and `destroy`, both delegating to `RegistrationService`.
- `RegistrationOrganizerController` (web, behind `organizer` middleware): `index` (paginated registrations list), `checkIn`, `markAbsent`.

**Observer**: `RegistrationObserver` listens to the `updated` Eloquent event on the `Registration` model. In its `updated()` callback it checks `wasChanged('status')` and, only when the status attribute has changed, calls `AuditService::log()` with action `registration.status_changed`, recording the previous and new status values in `old_values` and `new_values`. Changes to other registration fields (such as `checked_in_at` or `waitlist_position`) do not produce an audit log entry. The observer is registered in `RegistrationsServiceProvider::boot()` via `Registration::observe(RegistrationObserver::class)`.

**Interactions with other modules**: uses `AuditService` from the Audit module directly (the same pattern as `CommunityController`).

---

### 3.5 Interactions Module

**Namespace**: `Modules\Interactions`

**Responsibilities**: manage comments and reports on published events, and store polymorphic file attachments.

**Models**:

- `Attachment`: polymorphic (`attachable`), stores `uploaded_by`, `collection`, `disk`, `path`, `original_name`, `mime_type`, `size`. Used by Events for cover images.
- `Comment`: polymorphic (`commentable`), stores `user_id` and `body`.
- `Report`: polymorphic (`reportable`), stores `reporter_id`, `reason`, `status` (cast to `ReportStatus`), and `admin_notes`.

**Controllers** (API only; no web routes exist for this module):

- `CommentApiController`: public listing of comments for published events, authenticated creation, and deletion by either the comment owner or the event organizer.
- `ReportApiController`: authenticated report creation. Prevents a user from submitting a second pending report for the same event. The `admin_notes` field is not exposed in `ReportResource`.

**Enums**: `ReportStatus` values are `pending`, `reviewed`, `resolved`, `rejected`.

---

### 3.6 Notifications Module

**Namespace**: `Modules\Notifications`

**Responsibilities**: listen to domain events from Registrations and Events, and deliver in-app database notifications to affected users. Provide an API for users to read and acknowledge their notifications.

**Notifications** (all implement `ShouldQueue`, use the `Queueable` trait, deliver via the `database` channel only):

| Class | Trigger | Payload stored |
|---|---|---|
| `RegistrationConfirmedNotification` | `RegistrationConfirmed` event | type, registration_id, event_id, message |
| `WaitlistPromotedNotification` | `WaitlistPromoted` event | type, registration_id, event_id, message |
| `EventCancelledNotification` | `EventCancelled` event | type, event_id, message |
| `EventReminderNotification` | `events:send-reminders` command | type, registration_id, event_id, event_title, starts_at, message |

**Listeners**:

- `SendRegistrationConfirmation`: handles `RegistrationConfirmed`, looks up the user by `userId`, sends `RegistrationConfirmedNotification` via `Notification::send()`.
- `SendWaitlistPromotion`: handles `WaitlistPromoted`, sends `WaitlistPromotedNotification`.
- `SendEventCancellation`: handles `EventCancelled`, queries confirmed and waitlisted registrations for the event and sends `EventCancelledNotification` to all affected users in a single batch.

**API Controller**: `NotificationsApiController` exposes `index` (paginated, includes `unread_count` in meta), `markAsRead`, and `markAllAsRead`. All endpoints require Sanctum authentication.

**Configuration**: `config/notifications.php` reads the `NOTIFICATIONS_ENABLED` environment variable (defaults to `true`). When set to `false`, `NotificationsServiceProvider::boot()` returns early without registering any listeners or loading migrations. The API routes for notifications are **always registered** when the Notifications module is enabled in `config/modules.php`, because `ModulesServiceProvider` loads all route files for every enabled module unconditionally, without checking `notifications.enabled`.

---

### 3.7 Audit Module

**Namespace**: `Modules\Audit`

**Responsibilities**: record structured change logs for auditable entities.

**Model**: `AuditLog` has fields `user_id` (nullable FK to users), `auditable_type`, `auditable_id` (polymorphic), `action`, `old_values` (JSON), `new_values` (JSON), `ip_address`. Both JSON fields are cast to arrays.

**Service**: `AuditService::log()` accepts a nullable `User`, any Eloquent `Model` as the auditable entity, an action string, optional old and new values arrays, and captures the request IP address. The service creates an `AuditLog` record using `associate()` for the polymorphic relationship.

**Usage**: `AuditService` is called directly in `CommunityController` for all community state changes (`community.created`, `community.updated`, `community.deleted`, `community.joined`, `community.left`), and in `RegistrationObserver` whenever a registration's `status` attribute changes (`registration.status_changed`).

---

## 4. Module Dependencies and Boundaries

### Cross-Module Communication Rules

The architecture targets bounded module communication but includes pragmatic direct dependencies. Cross-module coupling takes three forms:

1. **Contracts**: a module declares a need through an interface in the Shared module. The implementing module binds its concrete class to that interface in its Service Provider.
2. **Domain events**: a module dispatches a plain PHP object through `EventPublisherInterface`. Listening modules register event listeners in their own Service Providers.
3. **Direct model and service access**: the `Event` model is imported directly by the Registrations and Interactions modules; `AuditService` is called directly by `CommunityController` and by `RegistrationObserver`. These are accepted coupling points where introducing a contract was not warranted.

### Dependency Map

| Module | Depends On | Mechanism |
|---|---|---|
| Shared | — | Provides contracts and `LaravelEventPublisher` |
| Audit | — | Provides `AuditService` and `AuditLog` as a standalone facility |
| Communities | Shared (binds `CommunityMembershipCheckerInterface`), Audit (uses `AuditService` directly) | Contract binding; direct service call |
| Events | Shared (binds `EventRegistrationGatewayInterface`), Interactions (uses `Attachment` model for cover images), Registrations (uses `Registration` model in `EventController`) | Contract binding; direct model import |
| Registrations | Shared (`EventRegistrationGatewayInterface`, `EventPublisherInterface`), Events (`Event` model), Audit (`AuditService` via `RegistrationObserver`) | Injected contracts; direct model import; direct service call |
| Interactions | Events (`Event` model for comment/report targets) | Direct model import |
| Notifications | Registrations (`RegistrationConfirmed`, `WaitlistPromoted` events), Events (`EventCancelled` event) | Event listeners registered in `NotificationsServiceProvider` |

### Service Container Bindings

| Interface | Concrete Class | Bound in |
|---|---|---|
| `EventPublisherInterface` | `LaravelEventPublisher` | `SharedServiceProvider` |
| `CommunityMembershipCheckerInterface` | `DatabaseCommunityMembershipChecker` | `CommunitiesServiceProvider` |
| `EventRegistrationGatewayInterface` | `EloquentEventRegistrationGateway` | `EventsServiceProvider` |

### Domain Event Communication

| Event Class | Published By | Listened By | Listener Class |
|---|---|---|---|
| `RegistrationConfirmed` | `RegistrationService` | Notifications | `SendRegistrationConfirmation` |
| `WaitlistPromoted` | `RegistrationService` (via `DB::afterCommit`) | Notifications | `SendWaitlistPromotion` |
| `EventCancelled` | `EventController::cancel()` | Notifications | `SendEventCancellation` |

The Notifications module registers all three listeners only when `config('notifications.enabled')` is `true`. When notifications are disabled, all three domain events continue to be dispatched without error; there are simply no listeners.

---

## 5. Database Design

### Database Entities and Schema

#### `users` (Laravel default)

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | |
| `email` | string | unique |
| `email_verified_at` | timestamp | nullable |
| `password` | string | hashed |
| `remember_token` | string | nullable |
| `created_at`, `updated_at` | timestamps | |

#### `communities`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `owner_id` | bigint FK → users | cascade delete |
| `name` | string | |
| `slug` | string | unique |
| `description` | text | nullable |
| `city` | string | nullable |
| `status` | string | default `active` |
| `created_at`, `updated_at` | timestamps | |

#### `community_memberships`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `community_id` | bigint FK → communities | cascade delete |
| `user_id` | bigint FK → users | cascade delete |
| `role` | string | default `member` |
| `joined_at` | timestamp | default current |
| `created_at`, `updated_at` | timestamps | |

Unique constraint: `(community_id, user_id)`.

#### `categories`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | unique |
| `slug` | string | unique |
| `description` | text | nullable |
| `created_at`, `updated_at` | timestamps | |

#### `events`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `community_id` | bigint FK → communities | cascade delete |
| `organizer_id` | bigint FK → users | cascade delete |
| `category_id` | bigint FK → categories | nullable, set null on delete |
| `title` | string | |
| `slug` | string | unique |
| `description` | text | |
| `type` | string | default `in_person` |
| `visibility` | string | default `public` |
| `status` | string | default `draft` |
| `starts_at` | datetime | |
| `ends_at` | datetime | |
| `location` | string | nullable |
| `online_url` | string | nullable |
| `capacity` | unsigned int | |
| `created_at`, `updated_at` | timestamps | |

Indexes: `(status, starts_at)`, `(community_id, status)`.

#### `registrations`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `event_id` | bigint FK → events | cascade delete |
| `user_id` | bigint FK → users | cascade delete |
| `status` | string | default `confirmed` |
| `waitlist_position` | unsigned bigint | nullable |
| `check_in_code` | string | nullable, unique |
| `checked_in_at` | timestamp | nullable |
| `created_at`, `updated_at` | timestamps | |

Unique constraints: `(event_id, user_id)`, `(event_id, waitlist_position)`. Index: `(event_id, status)`.

The `waitlist_position` column was added in a separate migration (`2026_12_16_014855`) after the initial registrations table migration.

#### `attachments`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `uploaded_by` | bigint FK → users | cascade delete |
| `attachable_type` | string | polymorphic |
| `attachable_id` | bigint | polymorphic |
| `collection` | string | default `default` |
| `disk` | string | default `private` |
| `path` | string | |
| `original_name` | string | nullable |
| `mime_type` | string | nullable |
| `size` | unsigned bigint | nullable |
| `created_at`, `updated_at` | timestamps | |

#### `comments`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `user_id` | bigint FK → users | cascade delete |
| `commentable_type` | string | polymorphic |
| `commentable_id` | bigint | polymorphic |
| `body` | text | |
| `created_at`, `updated_at` | timestamps | |

#### `reports`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `reporter_id` | bigint FK → users | cascade delete |
| `reportable_type` | string | polymorphic |
| `reportable_id` | bigint | polymorphic |
| `reason` | text | |
| `status` | string | default `pending` |
| `admin_notes` | text | nullable |
| `created_at`, `updated_at` | timestamps | |

#### `audit_logs`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `user_id` | bigint FK → users | nullable, set null on delete |
| `auditable_type` | string | polymorphic |
| `auditable_id` | bigint | polymorphic |
| `action` | string | |
| `old_values` | json | nullable |
| `new_values` | json | nullable |
| `ip_address` | string(45) | nullable (supports IPv6) |
| `created_at`, `updated_at` | timestamps | |

Index: `(action, created_at)`.

#### `notifications` (Laravel standard)

| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `type` | string | |
| `notifiable_type` | string | polymorphic |
| `notifiable_id` | bigint | polymorphic |
| `data` | text (JSON) | |
| `read_at` | timestamp | nullable |
| `created_at`, `updated_at` | timestamps | |

### Model Relationships

| Relationship | Type | Details |
|---|---|---|
| `User` → `Community` (owned) | One-to-many | `User::ownedCommunities()` via `owner_id` |
| `User` → `CommunityMembership` | One-to-many | `User::communityMemberships()` |
| `Community` → `CommunityMembership` | One-to-many | `Community::memberships()` |
| `Community` → `Event` | One-to-many | via `community_id` |
| `Category` → `Event` | One-to-many | via `category_id` |
| `Event` → `Registration` | One-to-many | `Event::registrations()` |
| `User` → `Registration` | One-to-many | via `user_id` |
| `Event` → `Attachment` (cover) | Polymorphic one | `Event::coverImage()` with `collection = cover` |
| `Event` → `Attachment` | Polymorphic many | `Event::attachments()` |
| `Event` → `Comment` | Polymorphic many | `Event::comments()` |
| `Event` → `Report` | Polymorphic many | `Event::reports()` |
| `Community` → `AuditLog` | Polymorphic many | `Community::auditLogs()` |
| `AuditLog` → auditable | Polymorphic belongs-to | `AuditLog::auditable()` |
| `User` → `Notification` | Polymorphic many | Laravel built-in `Notifiable` trait |

### Enums

| Enum | Values | Location |
|---|---|---|
| `CommunityStatus` | `active`, `inactive` | `Modules\Communities\Enums` |
| `MembershipRole` | `member`, `organizer` | `Modules\Communities\Enums` |
| `EventType` | `in_person`, `online` | `Modules\Events\Enums` |
| `EventVisibility` | `public`, `community_only` | `Modules\Events\Enums` |
| `EventStatus` | `draft`, `published`, `cancelled`, `completed` | `Modules\Events\Enums` |
| `RegistrationStatus` | `confirmed`, `waitlisted`, `cancelled`, `attended`, `absent` | `Modules\Registrations\Enums` |
| `ReportStatus` | `pending`, `reviewed`, `resolved`, `rejected` | `Modules\Interactions\Enums` |

All enums are PHP 8.1 backed string enums and are cast directly on their respective Eloquent models.

---

## 6. Authentication and Authorization

### Authentication Mechanism

**Web**: session-based authentication. Login is handled by a closure route in `routes/web.php` that validates credentials with `Auth::attempt()`, regenerates the session, and redirects the user. Organizers are redirected to `organizer.dashboard`; regular users go to `events.index`.

**API**: Laravel Sanctum token authentication on all API routes that require authentication. Sanctum is applied via the `auth:sanctum` middleware.

### User Roles

Roles are not stored as global attributes on the `users` table. They are contextual to a community and stored in `community_memberships.role`:

| Role | Description |
|---|---|
| Guest | Unauthenticated visitor |
| Member | Authenticated user with a `member` role in a community |
| Organizer | Authenticated user with an `organizer` role in a community |
| Owner | The user referenced by `community.owner_id` |

The community owner is automatically assigned the organizer role in `community_memberships` when a community is created.

### Authorization Middleware

| Middleware Class | Alias | Behavior |
|---|---|---|
| `EnsureOrganizer` | `organizer` | Aborts with 403 if the authenticated user has no organizer memberships in any community (`User::communityMemberships()->where('role', 'organizer')->exists()`). Applied to the organizer dashboard and organizer-specific registration routes. |

### Policies and Permission Checks

`CommunityPolicy` is registered via `Gate::policy(Community::class, CommunityPolicy::class)` in `CommunitiesServiceProvider`. It governs:

| Policy Method | Allowed When |
|---|---|
| `viewAny` | Always (authenticated users) |
| `view` | Community is active, or the user is a member |
| `create` | Always (authenticated users) |
| `update` | User is the owner or has the organizer role |
| `delete` | User is the owner |
| `join` | Community is active and user is not already a member |
| `leave` | User is a member and is not the owner |

Authorization for event operations (publish, cancel, update) is performed inline in `EventController` using `abort_unless($event->organizer_id === $request->user()->id, 403)`. No formal `EventPolicy` class exists in the implemented codebase.

Authorization for registration check-in and absent marking is performed inline in `RegistrationController` and `RegistrationOrganizerController` by comparing `event.organizer_id` to the authenticated user's id.

### Protected Routes and API Endpoints

All web routes for community management are grouped under `middleware('auth')`. Organizer-specific registration routes additionally require the `organizer` middleware.

All API routes under `api/v1/communities`, `api/v1/events/{id}/registrations`, `api/v1/notifications`, and `api/v1/events/{id}/comments` (store/destroy) are protected by `auth:sanctum`. Public API routes (event listing and detail, comment listing) do not require authentication.

---

## 7. API Architecture

### API Versioning

All API routes are prefixed with `/api/v1/`. The prefix is applied by each module's `api.php` route file. Routes registered through `ModulesServiceProvider` are wrapped in the `api` middleware group, which applies `throttle:api`.

### Routes Grouped by Module

#### Communities (`Modules\Communities\routes\api.php`) — Sanctum required

| Method | URI | Action |
|---|---|---|
| GET | `/api/v1/communities` | `CommunityApiController@index` |
| POST | `/api/v1/communities` | `CommunityApiController@store` |
| GET | `/api/v1/communities/{community}` | `CommunityApiController@show` |
| PUT | `/api/v1/communities/{community}` | `CommunityApiController@update` |
| DELETE | `/api/v1/communities/{community}` | `CommunityApiController@destroy` |
| POST | `/api/v1/communities/{community}/join` | `CommunityApiController@join` |
| DELETE | `/api/v1/communities/{community}/leave` | `CommunityApiController@leave` |

#### Events (`Modules\Events\routes\api.php`) — Public

| Method | URI | Action |
|---|---|---|
| GET | `/api/v1/events` | `EventApiController@index` |
| GET | `/api/v1/events/{event}` | `EventApiController@show` |

#### Registrations (`Modules\Registrations\routes\api.php`) — Sanctum required

| Method | URI | Action |
|---|---|---|
| POST | `/api/v1/events/{eventId}/registrations` | `RegistrationController@store` |
| DELETE | `/api/v1/events/{eventId}/registrations` | `RegistrationController@destroy` |
| POST | `/api/v1/events/{eventId}/registrations/check-in` | `RegistrationController@checkIn` |
| PATCH | `/api/v1/events/{eventId}/registrations/{userId}/absent` | `RegistrationController@markAbsent` |

#### Interactions (`Modules\Interactions\routes\api.php`) — Public for listing; Sanctum for mutations

| Method | URI | Action |
|---|---|---|
| GET | `/api/v1/events/{event}/comments` | `CommentApiController@index` |
| POST | `/api/v1/events/{event}/comments` | `CommentApiController@store` |
| DELETE | `/api/v1/events/{event}/comments/{commentId}` | `CommentApiController@destroy` |
| POST | `/api/v1/events/{event}/reports` | `ReportApiController@store` |

#### Notifications (`Modules\Notifications\routes\api.php`) — Sanctum required; always registered when Notifications module is enabled

| Method | URI | Action |
|---|---|---|
| GET | `/api/v1/notifications` | `NotificationsApiController@index` |
| PATCH | `/api/v1/notifications/read-all` | `NotificationsApiController@markAllAsRead` |
| PATCH | `/api/v1/notifications/{notificationId}/read` | `NotificationsApiController@markAsRead` |

### API Resources

| Resource Class | Module | Exposed Fields |
|---|---|---|
| `CommunityResource` | Communities | id, name, slug, description, city, status, owner (when loaded), members_count (when counted), timestamps |
| `EventResource` | Events | id, title, slug, description, type, visibility, status, starts_at, ends_at, location, online_url, capacity, community (when loaded), organizer (when loaded), category (when loaded), timestamps |
| `RegistrationResource` | Registrations | id, event_id, user_id, status, waitlist_position, checked_in_at, event (when loaded), user (when loaded), timestamps |
| `CommentResource` | Interactions | id, body, user (always included), timestamps |
| `ReportResource` | Interactions | id, reason, status, reporter (always included), created_at. `admin_notes` is not exposed. |
| `NotificationResource` | Notifications | id, type (from data payload), data, read_at, created_at |

`check_in_code` is not included in `RegistrationResource` and is therefore never exposed through the API.

### Request Validation

All form requests use `Illuminate\Foundation\Http\FormRequest` with explicit `rules()` and `authorize()` methods. Inline validation uses `$request->validate()`. Validation errors return HTTP 422 with a JSON structure containing `errors` keyed by field name when the request expects JSON.

### Response Structure

All JSON responses follow a consistent envelope:

```json
{
    "message": "Human-readable status message.",
    "data": { ... } | [ ... ] | null,
    "meta": { ... },
    "links": { ... }
}
```

Paginated responses include `meta` (current_page, last_page, per_page, total) and `links` (first, last, prev, next).

### Pagination

Events and communities are paginated at 12 and 10 records per page respectively. Comments and notifications use 15 records per page. Organizer registrations use 20 records per page. The `withQueryString()` method preserves filter parameters in pagination links.

### Rate Limiting

The `api` middleware group appends `throttle:api`. The `api` rate limiter is defined in `AppServiceProvider::boot()` as 60 requests per minute, keyed by user ID for authenticated requests and by IP address for guests.

---

## 8. Business Logic and Workflows

### Community Creation and Membership Management

1. An authenticated user submits a `StoreCommunityRequest`.
2. `CommunityController::store()` wraps community creation and membership assignment in a `DB::transaction()`.
3. The community is created with `owner_id` set to the authenticated user.
4. A `CommunityMembership` record with `role = organizer` is created for the owner.
5. `AuditService::log()` records `community.created` with the new field values.
6. The user is redirected to the community detail page.

Joining: authenticated users may join any active community they do not already belong to (enforced by `CommunityPolicy::join()`). Membership is created with `role = member`. The join is logged as `community.joined`.

Leaving: a member may leave any community as long as they are not the owner (enforced by `CommunityPolicy::leave()`). The membership record is deleted. The action is logged as `community.left`.

### Event Creation and Lifecycle

An authenticated organizer fills `StoreEventRequest`, which requires `community_id` to belong to a community where the user holds the `organizer` role (verified inline in `EventController::store()`). Events are created in `draft` status.

Transitions:
- `draft` → `published`: via `PATCH /events/{event}/publish`, restricted to the event's `organizer_id`.
- `published` → `cancelled`: via `PATCH /events/{event}/cancel`. Dispatches `EventCancelled`.
- `published` → `completed`: set by the `events:complete-expired` command.

### Event Registration

1. `RegistrationService::register()` starts a transaction and locks the event row with `lockForUpdate()`.
2. It verifies the event is `published` and `starts_at` is in the future.
3. It checks for an existing non-cancelled registration and returns it without modification.
4. It counts seats with `confirmed` or `attended` status.
5. If `reservedSeats >= capacity`, the status is `waitlisted` and a `waitlist_position` is assigned as the current maximum plus one.
6. Otherwise, the status is `confirmed` and a UUID `check_in_code` is generated.
7. If a cancelled registration exists for the same user and event, it is updated in place. Otherwise a new record is created.
8. After the transaction, `RegistrationConfirmed` is published if the status is `confirmed`.

### Waitlist Management and Promotion

When a confirmed registration is cancelled, `RegistrationService::promoteNextWaitlisted()` is called inside the same transaction. It selects the registration with the lowest `waitlist_position` (then lowest `id` as a tiebreaker), changes its status to `confirmed`, generates a new `check_in_code`, and clears `waitlist_position`. The `WaitlistPromoted` event is dispatched through `DB::afterCommit()` to guarantee the event fires only after all database changes are committed.

Cancelling a waitlisted registration does not trigger promotion because no confirmed seat was released.

### Registration Cancellation

`RegistrationService::cancel()` locks both the event row and the registration row. It throws a `ValidationException` if the registration does not exist, is already cancelled, or has status `attended` or `absent`. After cancellation, `check_in_code` and `waitlist_position` are cleared.

### Check-In

`RegistrationService::checkIn()` accepts a plain-text code, looks up the matching registration, then locks the event row and re-locks the registration to prevent concurrent check-ins. It verifies the code still matches and the status is `confirmed`. On success, the status becomes `attended`, `checked_in_at` is recorded, and `check_in_code` is set to null, making the code single-use.

### Absence Handling

`RegistrationService::markAbsent()` requires the target registration to be in `confirmed` status. It sets the status to `absent` and clears `check_in_code`. This method is called both by `RegistrationOrganizerController` for manual marking and by the `events:complete-expired` command for automatic batch processing after events end.

---

## 9. Notifications and Domain Events

### Available Notification Types

| Notification | Channel | Delivery |
|---|---|---|
| `RegistrationConfirmedNotification` | `database` | Queued (`ShouldQueue`) |
| `WaitlistPromotedNotification` | `database` | Queued (`ShouldQueue`) |
| `EventCancelledNotification` | `database` | Queued (`ShouldQueue`) |
| `EventReminderNotification` | `database` | Queued (`ShouldQueue`) |

All four notifications are delivered exclusively to the `database` channel. No email or broadcast channel is configured.

### Domain Events

| Domain Event | Publisher | Payload |
|---|---|---|
| `RegistrationConfirmed` (`Modules\Registrations\Events`) | `RegistrationService` | registrationId, eventId, userId |
| `WaitlistPromoted` (`Modules\Registrations\Events`) | `RegistrationService` via `DB::afterCommit` | registrationId, eventId, userId |
| `EventCancelled` (`Modules\Events\Events`) | `EventController::cancel()` | eventId, communityId |

### Event Listeners

All listeners are registered in `NotificationsServiceProvider::boot()`:

```
RegistrationConfirmed  →  SendRegistrationConfirmation
WaitlistPromoted       →  SendWaitlistPromotion
EventCancelled         →  SendEventCancellation
```

`SendEventCancellation` queries the `registrations` table directly to find all users with `confirmed` or `waitlisted` status for the cancelled event, then calls `Notification::send()` with the full user collection.

### Notification Delivery Mechanism

Notifications are delivered through Laravel's standard `Notifiable` trait on the `User` model. Because all notification classes implement `ShouldQueue`, they are dispatched to the configured queue (Redis by default) rather than sent synchronously.

`EventReminderNotification` is sent using `notifyNow()` inside the `events:send-reminders` command, bypassing the queue for the reminder path.

### Configuration and Disabling

The `NOTIFICATIONS_ENABLED` environment variable (default `true`) controls whether listeners and migrations are active. When set to `false`:

- `NotificationsServiceProvider::boot()` returns immediately.
- No listeners are registered for `RegistrationConfirmed`, `WaitlistPromoted`, or `EventCancelled`.
- No notification migrations are loaded.
- **API routes are still registered**: `ModulesServiceProvider` loads route files for all modules listed in `config/modules.php` unconditionally. The notification API routes remain active even when `NOTIFICATIONS_ENABLED=false`. To fully disable route registration, the Notifications module must be removed from the `enabled` array in `config/modules.php`.
- Core registration and event operations continue without interruption.

This listener behavior is verified by `NotificationModuleTest`.

---

## 10. Security

### CSRF Protection

All web forms use `@csrf` Blade directives. Laravel's default CSRF middleware is active on all web routes. API routes are exempt from CSRF as they use stateless Sanctum token authentication.

### Security Headers

The `SecurityHeaders` middleware is registered globally via `$middleware->append(SecurityHeaders::class)` in `bootstrap/app.php`. It sets the following response headers on every request:

| Header | Value |
|---|---|
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `DENY` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (HTTPS only) |

The `X-Powered-By` header is removed.

### API Rate Limiting

Defined in `AppServiceProvider`: 60 requests per minute per user ID (authenticated) or per IP address (guest). Applied to all API routes via the `throttle:api` middleware appended to the `api` middleware group.

### Mass Assignment Protection

The `User` model uses `#[Fillable]` and `#[Hidden]` PHP attributes. All other models declare explicit `$fillable` arrays. No model uses `$guarded = []`.

### Input Validation

All user input entering create or update operations passes through dedicated `FormRequest` classes or inline `$request->validate()` calls before reaching business logic. Enum fields are validated with `Rule::enum()`.

### File Upload Security

Cover images are validated with `mimes:jpg,jpeg,png,webp` and a maximum size of 5120 KB (5 MB). Files are stored with paths generated by Laravel's `store()` method (which produces random filenames) on the `private` filesystem disk. Files on the private disk are not directly accessible via URL. The `events/cover` route serves them through `EventController::cover()`, which reads the file from storage and sets the `Content-Type` and `X-Content-Type-Options` headers explicitly.

### Blade Output Escaping

All Blade templates use `{{ }}` syntax for rendering user-generated content, which applies `htmlspecialchars` escaping. No `{!! !!}` unescaped output is used for user-supplied data.

### Authentication and Authorization Checks

Sensitive web routes are wrapped in `middleware('auth')` or `middleware('organizer')`. Policy checks in `CommunityController` use `$this->authorize()`. Direct `abort_unless()` checks guard event publish/cancel/update and all check-in/absent operations.

---

## 11. Caching and Performance

### Cache Implementation

The default cache store is `database` as configured via `CACHE_STORE=database` in `.env.example`. A `redis` cache store is configured in `config/cache.php` and would be active if `CACHE_STORE=redis` is set in the environment. No explicit `Cache::remember()` calls are present in controllers; cache population and retrieval are therefore not currently implemented in the application code.

### Cache Invalidation

`EventObserver` is registered in `EventsServiceProvider` and clears three cache keys after every `created`, `updated`, and `deleted` event:

- `events.index`
- `events.upcoming`
- `events.show.{event->id}`

Additionally, `EventController::storeCoverImage()` explicitly clears the same three keys after a cover image is stored or replaced.

### Event Observers

Two observers are registered in the application:

- `EventObserver` is attached to the `Event` model via `Event::observe(EventObserver::class)` in `EventsServiceProvider::boot()`. It clears cache keys on `created`, `updated`, and `deleted`.
- `RegistrationObserver` is attached to the `Registration` model via `Registration::observe(RegistrationObserver::class)` in `RegistrationsServiceProvider::boot()`. It writes an audit log entry when a registration's `status` attribute changes.

### Eager Loading

Controllers load relationships using `with()` before returning views or resources to prevent N+1 queries:

- `EventController::index()`: `with(['community', 'organizer', 'category', 'coverImage'])`
- `EventApiController::index()`: `with(['community', 'organizer', 'category'])`
- `CommunityController::show()`: `load(['owner', 'memberships.user'])`
- `RegistrationOrganizerController::index()`: `with('user')`

### Database Indexes

Explicitly defined in migrations:

- `events`: composite `(status, starts_at)` and `(community_id, status)`
- `registrations`: composite `(event_id, status)`, unique `(event_id, user_id)`, unique `(event_id, waitlist_position)`
- `audit_logs`: composite `(action, created_at)`
- Unique indexes on `communities.slug`, `events.slug`, `registrations.check_in_code`, `categories.name`, `categories.slug`

### Queue and Horizon

Laravel Horizon is installed (`laravel/horizon ^5.52`) and configured to use the `redis` connection. `HorizonServiceProvider` is registered in `bootstrap/providers.php`. The queue default connection is `redis` as set in `.env.example`. Horizon configuration in `config/horizon.php` defines a single `supervisor-1` with `maxProcesses: 3` for local and `maxProcesses: 10` for production environments.

**Note**: Queue processing with Redis and Horizon is configured but requires a running Redis instance and an active Horizon process (`php artisan horizon`). Whether these are operational in any given deployment cannot be determined from the source code alone.

---

## 12. Console Commands and Scheduling

### Artisan Commands

#### `events:send-reminders`

**Class**: `App\Console\Commands\SendEventReminders`

**Purpose**: send `EventReminderNotification` to users with confirmed registrations for events starting within the next 24 hours.

**Logic**:
1. Returns early if `config('notifications.enabled')` is `false`.
2. Queries `published` events with `starts_at` between `now()` and `now()->addHours(24)`.
3. For each confirmed registration, checks whether a notification of type `event_reminder` for that exact `registration_id` and `event_id` already exists in the `notifications` table.
4. Skips registrations that already received a reminder (deduplication).
5. Calls `$user->notifyNow(new EventReminderNotification(...))` for new reminders.
6. Reports the count of sent reminders to output.

#### `events:complete-expired`

**Class**: `App\Console\Commands\CompleteExpiredEvents`

**Purpose**: mark all ended published events as completed and mark their confirmed registrations as absent.

**Logic**:
1. Queries `published` events where `ends_at <= now()`.
2. For each confirmed registration, calls `RegistrationService::markAbsent()`.
3. Updates the event status to `completed`.
4. Reports counts of completed events and absent registrations.

### Scheduled Tasks

Defined in `routes/console.php`:

| Command | Frequency | Overlap Protection |
|---|---|---|
| `events:send-reminders` | Hourly | `withoutOverlapping()` |
| `events:complete-expired` | Hourly | `withoutOverlapping()` |

Both scheduled tasks use `withoutOverlapping()` to prevent concurrent executions if a previous run takes longer than the interval.

---

## 13. Testing Strategy

### Test Organization

The test suite contains both Feature tests and Unit tests. Feature tests cover end-to-end behaviour through HTTP requests, database interactions, and service calls. Unit tests isolate individual classes without touching the database or HTTP layer.

Feature test classes use `RefreshDatabase` to reset state between tests. Unit tests use mocks and do not interact with the database. The base `TestCase` class extends `Illuminate\Foundation\Testing\TestCase` without customizations. API tests authenticate using `actingAs($user)` with the Sanctum guard.

### Test Files and Coverage

**Feature tests** (`tests/Feature/`):

| Test File | Category | Test Count |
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

**Unit tests** (`tests/Unit/`):

| Test File | Category | Test Count |
|---|---|---|
| `Unit/DatabaseCommunityMembershipCheckerTest.php` | Unit | 2 |
| `Unit/LaravelEventPublisherTest.php` | Unit | 1 |
| `Unit/ExampleTest.php` | Unit (placeholder) | 1 |

**Verified test results** (from `php artisan test --no-coverage`): **115 tests, 115 passed, 353 assertions**.

### Key Test Scenarios

**Registration tests** (`RegistrationTest`):
- Successful registration with confirmed status and check-in code generation.
- Waitlisted registration when capacity is full.
- Waitlist promotion when a confirmed registration is cancelled.
- FIFO ordering of waitlist promotion (oldest waitlist position promoted first).
- Re-registration after cancellation reuses the same database record.
- Duplicate registration prevention (same user, same event).
- Attended and absent registrations cannot be cancelled.
- Cancelling a waitlisted registration does not promote another user.
- Check-in transitions status to `attended` and clears the code.
- Check-in codes cannot be reused.
- Capacity is never exceeded regardless of concurrency.
- API endpoints: authenticated register, cancel, check-in, mark absent, and appropriate authorization failures.
- `check_in_code` is not exposed through the API response.

**Event tests** (`EventTest`):
- Organizer can create, publish, cancel, and update events.
- Non-organizer receives 403 on publish.
- Public and cancelled event visibility.
- Cover image upload stored on the private disk.
- `EventObserver` clears all three cache keys on create, update, and delete.
- API: event listing with pagination (12 per page), filtering by type/community/category/date range, community-only visibility enforcement, and filter validation errors.

**Community tests** (`CommunityTest`):
- Create community automatically creates organizer membership.
- Join and leave flows with correct membership records.
- Owner and non-owner update/delete permission enforcement.
- API CRUD with pagination (10 per page).
- Audit log creation on community.created, community.updated, community.deleted, community.joined, community.left with correct old/new values.

**Notification tests** (`NotificationTest`):
- Each domain event triggers the correct notification to the correct user.
- `EventCancelled` notifies confirmed and waitlisted users but not cancelled users.
- API: view own notifications with unread count, mark single/all as read, isolation between users.

**Module toggle test** (`NotificationModuleTest`):
- When Notifications is excluded from `modules.enabled`, its service provider is not loaded.
- When `notifications.enabled` is `false`, no listeners are registered.

**Blade component tests** (`BladeComponentsTest`):
- Anonymous `alert` component renders with correct CSS classes and attributes.
- Class-based `Badge` component renders correctly.
- `app` layout renders the named `header` slot and default slot.
- `organizer` layout wraps the `app` layout and renders its content.
- `@datetime` directive formats a date string and returns empty output for `null`.
- `@organizer` directive grants access to community owners and denies access to users without communities and to guests.

**Command tests** (`EventCommandsTest`):
- Reminder command sends notifications only to confirmed registrations for events within the 24-hour window.
- Reminder command does not send duplicate notifications.
- Reminder command outputs a disabled message and sends nothing when notifications are disabled.
- Expire command marks ended events as completed and only their confirmed registrations as absent.
- Expire command does not affect future events.

**Registration observer tests** (`RegistrationObserverTest`):
- A registration status change creates an audit log entry with the correct `old_values` and `new_values`.
- An update to a non-status field (e.g. `checked_in_at`) does not create an audit log entry.

**Unit tests**:

- `DatabaseCommunityMembershipCheckerTest` (2 tests): verifies that `DatabaseCommunityMembershipChecker::isMember()` returns `true` for a user who belongs to the community and `false` for a user who does not, querying the database directly.
- `LaravelEventPublisherTest` (1 test): verifies that `LaravelEventPublisher::publish()` dispatches the supplied event exactly once through the Laravel event dispatcher, using a mock.

### No Coverage Report

No code coverage percentage has been measured or verified. The test suite does not currently include a coverage report, and no metric is claimed here.

---

## 14. Limitations and Identified Gaps

### Implemented and Tested

- Full registration lifecycle with concurrent-safe capacity enforcement.
- Waitlist management with FIFO promotion and `DB::afterCommit` safety.
- Community and event CRUD with policies and audit logging.
- Registration status changes audited via `RegistrationObserver`.
- Notifications module with configurable disabling.
- Scheduled commands with deduplication and overlap protection.
- Security headers, CSRF, rate limiting, and private file serving.

### Configured but Not Verified in Production

- **Redis for queues**: the queue connection is set to `redis` in `.env.example`, and Horizon is installed and configured, but whether a Redis instance is running and Horizon is active depends on the deployment environment.
- **Redis for caching**: a `redis` cache store is defined in `config/cache.php`, but the application defaults to the `database` cache store. Switching to Redis requires setting `CACHE_STORE=redis`.
- **Queued notification delivery**: all notification classes implement `ShouldQueue`, meaning actual delivery requires an active queue worker or Horizon process.

### Missing or Incomplete Functionality

- **No `Cache::remember()` in controllers**: the `EventObserver` correctly clears cache keys, but no code populates those keys on cache miss. As a result, the caching layer currently only invalidates keys that were never set by the application, making the cache infrastructure ineffective without additional implementation.
- **No formal `EventPolicy`**: event authorization (publish, cancel, update) is performed with inline `abort_unless` checks rather than a registered Policy class. This is functional but inconsistent with the Communities module approach.
- **No `@seats` directive**: the `@seats` custom directive described in the original design document was not implemented. Only `@datetime` and `@organizer` are present.
- **No web routes for Interactions**: comments and reports are accessible through the API only. No Blade views exist for these features.
- **No cancellation time restriction**: the design described a rule preventing cancellation within three hours of the event. `RegistrationService::cancel()` does not enforce this restriction.
- **No global admin role**: there is no platform-level administrator. Report management (`admin_notes`, status transitions beyond `pending`) has no implemented administrative interface.
- **Audit logging scope**: community lifecycle actions and registration status changes are audited. Event cancellations, check-in events, and other significant operations are not recorded in `audit_logs`.
- **Limited unit test coverage**: unit tests cover `DatabaseCommunityMembershipChecker` and `LaravelEventPublisher`. The majority of the test suite consists of feature tests. No code coverage measurement has been performed.

---

*This document was produced by directly inspecting all source files in the repository. All class names, method names, field names, and behavioral descriptions are verified against the actual implementation.*
