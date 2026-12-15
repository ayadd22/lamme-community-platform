# Lamme Community Platform
## Architecture & Technical Analysis

## 1. Project Overview

Lamme is a community event management platform that connects local communities and allows them to organize events, manage memberships, accept registrations, handle waiting lists, and track attendance.

The platform is built with Laravel and Blade using a modular architecture.

### Main Goals

- Organize communities and their members.
- Allow community organizers to create and manage events.
- Support limited event capacity and automatic waiting lists.
- Allow attendees to check in using unique codes.
- Provide web pages and a versioned API.
- Keep modules independent through Contracts and Domain Events.
- Apply centralized authorization, validation, and security rules.

---

## 2. Existing Problems and Proposed Solutions

| Existing Problem | Proposed Solution |
|---|---|
| Large controllers | Move business logic into Services and use focused Controllers |
| One large routes file | Separate routes by Module |
| Modules depend on each other's internal services | Use Contracts and Domain Events |
| Repeated Blade HTML | Create reusable Blade components |
| Repeated authorization conditions | Use Laravel Policies |
| Inconsistent date formatting | Create a shared date formatting directive |
| Unsafe rendering using unescaped Blade output | Use escaped Blade output |
| Duplicate business logic | Centralize rules in Services |
| N+1 database queries | Use eager loading and appropriate indexes |
| Uncontrolled registration capacity | Use database transactions and row locking |
| Notifications tightly coupled to core features | Use event listeners and an optional Notifications Module |

---

## 3. Architecture

The project uses a manual modular architecture.

Each feature Module has its own structure and Service Provider.

### Module Structure

```text
Modules/
├── Communities/
│   ├── app/
│   │   ├── Contracts/
│   │   ├── Enums/
│   │   ├── Events/
│   │   ├── Http/
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Providers/
│   │   └── Services/
│   ├── database/
│   │   └── migrations/
│   ├── resources/
│   │   └── views/
│   ├── routes/
│   │   ├── web.php
│   │   └── api.php
│   └── tests/
│
├── Events/
├── Registrations/
├── Notifications/
├── Interactions/
├── Audit/
└── Shared/
```

Each Module is responsible for registering its own:

- Web and API routes.
- Namespaced Blade views.
- Database migrations.
- Event listeners.
- Artisan commands.
- Module-specific services and bindings.

Registration is handled through the Modules' Service Providers rather than manually loading every feature from the main application files.

### Module Responsibilities

| Module | Responsibility | Main Tables |
|---|---|---|
| Communities | Community management, memberships, organizer roles | communities, community_memberships |
| Events | Event management, categories, publishing | events, categories |
| Registrations | RSVP, cancellation, waiting list, attendance | registrations |
| Notifications | Optional notification delivery and preferences | notifications |
| Interactions | Comments, reports, attachments | comments, reports, attachments |
| Audit | Recording important changes | audit_logs |
| Shared | Shared Contracts, components, directives, support | None |

Laravel's standard database notifications table is used instead of creating a custom notifications table.

---

## 4. Module Boundaries and Dependencies

Modules must not directly call another Module's internal Services or Repositories.

Cross-module communication is handled through:

1. Contracts registered in the Laravel Service Container.
2. Domain Events and Event Listeners.
3. Public interfaces exposed by the responsible Module.

### Dependency Map

```mermaid
flowchart TD
    Shared[Shared Contracts]

    Communities[Communities]
    Events[Events]
    Registrations[Registrations]
    Interactions[Interactions]
    Notifications[Notifications]
    Audit[Audit]

    Communities --> Shared
    Events --> Shared
    Events --> Communities

    Registrations --> Shared
    Registrations --> Events
    Registrations --> Communities

    Interactions --> Shared
    Notifications --> Shared
    Audit --> Shared

    Events -. Domain Events .-> Notifications
    Registrations -. Domain Events .-> Notifications

    Events -. Domain Events .-> Audit
    Registrations -. Domain Events .-> Audit
```

The dependency arrows represent dependencies on public contracts or interfaces, not direct access to internal implementations.

### Example: Registration and Community Membership

When a user registers for a private event:

1. Registrations checks the event's registration rules.
2. Registrations uses a Community membership Contract.
3. Communities provides the membership verification implementation.
4. Registrations continues or rejects the operation.

Registrations does not access a private Communities Repository or Service.

### Notifications Module Disabling

Notifications can be disabled through configuration.

When disabled:

- Notification listeners are not registered.
- Notification-specific routes and views are not loaded.
- Core registration and event operations continue working.
- Domain Events can still be dispatched without notification listeners.

The application must include a Feature Test proving that disabling Notifications does not break the core platform.

---

## 5. Database Design

### Main Entities

#### Users

Uses Laravel's default users table.

Important fields:

- id
- name
- email
- email_verified_at
- password
- remember_token
- timestamps

Community roles are not global user roles. They are stored in community_memberships.

#### Communities

- id
- owner_id
- name
- slug
- description
- city
- status
- timestamps

The owner is also stored as an organizer in community_memberships.

#### Community Memberships

- id
- community_id
- user_id
- role
- joined_at
- timestamps

Roles:

- member
- organizer

A unique constraint on community_id and user_id prevents duplicate memberships.

#### Categories

- id
- name
- slug
- timestamps

#### Events

- id
- community_id
- organizer_id
- category_id
- title
- slug
- description
- type
- visibility
- status
- starts_at
- ends_at
- location
- capacity
- timestamps

The cover image is stored through the polymorphic attachments relationship, using the cover collection.

#### Registrations

- id
- event_id
- user_id
- status
- check_in_code
- checked_in_at
- timestamps

A unique constraint on event_id and user_id ensures one registration record per user per event.

Cancelled registrations can be reactivated rather than creating duplicate records. Status changes are recorded in the audit log.

The waiting list uses FIFO ordering based on created_at and id. A separate waitlist_position field is not stored because it can be derived from the queue order.

#### Attachments

- id
- attachable_type
- attachable_id
- uploaded_by
- collection
- file_path
- original_name
- mime_type
- size
- timestamps

Supports polymorphic attachments for Events and Communities.

#### Comments

- id
- user_id
- commentable_type
- commentable_id
- content
- timestamps

#### Reports

- id
- user_id
- reportable_type
- reportable_id
- reason
- status
- timestamps

#### Audit Logs

- id
- user_id
- auditable_type
- auditable_id
- action
- old_values
- new_values
- created_at

The user_id identifies the actor when available. The auditable relationship is polymorphic.

#### Notifications

Uses Laravel's standard notifications table and database notification mechanism.

---

## 6. Entity Relationships

- User owns many Communities.
- User belongs to many Communities through CommunityMembership.
- Community has many Memberships.
- Community has many Events.
- User can create many Events.
- Category has many Events.
- Event has many Registrations.
- User has many Registrations.
- Event and Community have polymorphic Attachments.
- Event and Community have polymorphic Comments.
- Event and Community have polymorphic Reports.
- Auditable entities have polymorphic Audit Logs.
- User has many Notifications.

### ERD

```mermaid
erDiagram
    USERS ||--o{ COMMUNITIES : owns
    USERS ||--o{ COMMUNITY_MEMBERSHIPS : joins
    COMMUNITIES ||--o{ COMMUNITY_MEMBERSHIPS : has

    COMMUNITIES ||--o{ EVENTS : organizes
    USERS ||--o{ EVENTS : creates
    CATEGORIES ||--o{ EVENTS : categorizes

    EVENTS ||--o{ REGISTRATIONS : receives
    USERS ||--o{ REGISTRATIONS : submits

    USERS ||--o{ COMMENTS : writes
    USERS ||--o{ REPORTS : submits
    USERS ||--o{ ATTACHMENTS : uploads
    USERS ||--o{ AUDIT_LOGS : performs

    EVENTS ||--o{ ATTACHMENTS : attachable
    COMMUNITIES ||--o{ ATTACHMENTS : attachable

    EVENTS ||--o{ COMMENTS : commentable
    COMMUNITIES ||--o{ COMMENTS : commentable

    EVENTS ||--o{ REPORTS : reportable
    COMMUNITIES ||--o{ REPORTS : reportable
```

Polymorphic relationships are represented conceptually in the ERD.

---

## 7. Enums and Statuses

### CommunityStatus

- active
- inactive

### MembershipRole

- member
- organizer

### EventType

- in_person
- online

### EventVisibility

- public
- community_only

### EventStatus

- draft
- published
- cancelled
- completed

Event fullness is calculated from confirmed registrations and is not stored as an Event status.

### RegistrationStatus

- confirmed
- waitlisted
- cancelled
- attended
- absent

### ReportStatus

- pending
- reviewed
- resolved
- rejected

---

## 8. Business Rules

### Communities

- A user can create a community.
- The community owner is automatically assigned the organizer role.
- A community can have multiple organizers and members.
- Only authorized organizers can manage community events.
- Only the owner can change ownership and manage organizer assignments.

### Events

- Only community organizers can create events for their community.
- Every event belongs to one community.
- Every event belongs to one category.
- Events can be public or community-only.
- Community-only events are visible only to community members.
- Only published events accept registrations.
- Event capacity must be greater than zero.
- Event end time must be later than its start time.
- Published event changes must respect existing registrations.
- Cancelled and completed events cannot be reopened through ordinary editing.

### Registrations

- Users can register only for published events that have not started.
- Users cannot register twice for the same event.
- Private event registration requires community membership.
- Confirmed registrations count toward event capacity.
- When capacity is reached, new registrations enter the waiting list.
- Registration and capacity checks run inside a database transaction.
- The event row is locked using lockForUpdate to prevent overselling.
- Waiting list promotion follows FIFO order.

### Cancellation and Waiting List

- Users can cancel their registration at least three hours before the event starts.
- A confirmed cancellation releases one seat.
- The first waiting user is promoted automatically.
- The promoted registration receives a new check-in code.
- A cancelled waiting-list registration does not release a seat.
- Cancelling an event cancels its active confirmed and waiting-list registrations.
- Event cancellation does not trigger waiting-list promotion.

### Check-in

- Every confirmed registration receives a unique check-in code.
- Only an authorized organizer can check in attendees.
- A check-in code can be used only once.
- A successful check-in changes the registration status to attended.
- Cancelled or waiting-list registrations cannot check in.

### Absentees

- After the event ends, confirmed registrations without check-in are marked absent.
- The scheduled process also marks completed events appropriately.

---

## 9. State Transitions

### Event Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Published
    Published --> Cancelled
    Published --> Completed
    Cancelled --> [*]
    Completed --> [*]
```

### Registration Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Confirmed
    [*] --> Waitlisted

    Waitlisted --> Confirmed: Seat becomes available
    Waitlisted --> Cancelled: User cancels

    Confirmed --> Cancelled: User cancels
    Confirmed --> Attended: Check-in
    Confirmed --> Absent: Event ends without check-in

    Cancelled --> Confirmed: Re-register if capacity allows
    Cancelled --> Waitlisted: Re-register if full

    Attended --> [*]
    Absent --> [*]
```

Re-registration reuses the existing registration record and resets its relevant fields. Previous status changes remain available through Audit Logs.

---

## 10. Authorization and Permission Matrix

Authorization is implemented using Laravel Policies.

Roles:

- Guest: unauthenticated visitor.
- Member: authenticated community member.
- Organizer: community organizer.
- Owner: community owner.

| Operation | Guest | Member | Organizer | Owner |
|---|---|---|---|---|
| View public events | Yes | Yes | Yes | Yes |
| View private events | No | If member | Yes | Yes |
| Register for events | No | Yes | Yes | Yes |
| Cancel own registration | No | Yes | Yes | Yes |
| Create community events | No | No | Yes | Yes |
| Manage community events | No | No | Yes | Yes |
| View registrations | No | No | Yes | Yes |
| Check in attendees | No | No | Yes | Yes |
| Manage community settings | No | No | No | Yes |
| Assign organizers | No | No | No | Yes |

Organizer permissions apply only to the community where the user has the organizer role.

The application does not introduce a global Admin role because it is not required by the assignment.

### Policies

- CommunityPolicy
- EventPolicy
- RegistrationPolicy
- CheckInPolicy
- InteractionPolicy

---

## 11. Blade Architecture

The application uses Blade without Livewire, Vue, or React.

### Layouts

- x-layouts.app
- Organizer layout

The main layout supports:

- Default slot
- Named title slot
- Named actions slot

### Reusable Components

At least six reusable components are required.

Examples:

- Event card (class-based)
- Status badge (class-based)
- Button (anonymous)
- Form input (anonymous)
- Alert (anonymous)
- Pagination wrapper (anonymous)

Module-specific components use namespaced tags such as:

- x-events::card

### Custom Directives

At least three custom directives:

- datetime: consistent date and time formatting.
- seats: displays remaining seats.
- organizer: conditional rendering for organizers.

User-generated content must always be rendered using escaped Blade output. Raw unescaped output is prohibited for user content.

Anonymous components use @props and $attributes->merge() where appropriate.

---

## 12. Web Pages

### Public Pages

- Upcoming events listing.
- Event details.
- Community details.
- Event search and filters.

Upcoming events support:

- City
- Category
- Event type
- Date
- Pagination

### Member Pages

- Registration status.
- Cancel registration.
- Waiting-list status.
- Check-in information.

### Organizer Dashboard

- Create events.
- Edit events.
- Publish or cancel events.
- Upload cover images.
- View event registrations.
- View waiting-list entries.
- Check in attendees.

---

## 13. API V1

The platform provides a versioned API for mobile clients.

### Endpoints

- GET /api/v1/events
- GET /api/v1/events/{event}
- POST /api/v1/events/{event}/registrations
- DELETE /api/v1/events/{event}/registrations

The API uses:

- Laravel API Resources.
- Pagination.
- Consistent response structure.
- Authentication and authorization.
- Validation and appropriate HTTP status codes.

Web routes and API routes remain separated.

---

## 14. Security

- CSRF protection for web forms.
- Authentication and authorization through Laravel.
- Policies for protected actions.
- Rate limiting for login and registration.
- Secure image upload validation.
- Maximum cover image size: 2 MB.
- Validate actual image content and MIME type.
- Generate random stored filenames.
- Store uploaded files on an appropriate disk.
- Protect against mass assignment.
- Escape user-generated content in Blade.
- Apply security headers.
- Keep private files inaccessible to unauthorized users.

---

## 15. Events, Listeners, and Notifications

Important domain events:

- RegistrationConfirmed
- WaitlistPromoted
- EventCancelled

Notifications listens to these events and handles notification delivery.

Audit listens to relevant domain events and records important changes.

Core Modules must not directly depend on notification delivery.

---

## 16. Observers

### EventObserver

- Generate a unique slug.
- Clear relevant event caches after changes.

### RegistrationObserver

- Record registration status changes through the audit mechanism.
- Preserve relevant old and new values.

---

## 17. Queues and Horizon

Redis is used as the queue backend.

Laravel Horizon monitors and manages queued jobs.

Notification delivery is queued so that it does not unnecessarily delay user requests.

The application must document Redis and Horizon setup.

---

## 18. Artisan Commands and Scheduler

Required commands:

### Event Reminders

Send reminders 24 hours before an event.

### Expire Past Events

- Find events that have ended.
- Mark events as completed.
- Mark un-checked-in confirmed registrations as absent.

Scheduled tasks must use appropriate protections such as withoutOverlapping.

---

## 19. Caching

Redis caching is used for:

- Upcoming events.
- Community pages.

Cache invalidation is required when relevant events or community data change.

Published event queries must use the appropriate scopes and eager loading.

---

## 20. Eloquent Scopes and Query Optimization

Required scopes:

- Published events scope.
- Event filtering scope.

Query optimization includes:

- Eager loading relationships.
- Pagination.
- Appropriate database indexes.
- Avoiding N+1 queries.

---

## 21. Testing Strategy

Tests are organized within their respective Modules.

### Minimum Testing Requirements

- At least 4 Unit Tests.
- At least 12 Feature Tests.
- At least 4 Component or Directive Tests.
- At least 75% coverage for the Services layer.

### Important Test Cases

- Public event listing.
- Private event authorization.
- Successful registration.
- Full capacity and waiting-list registration.
- Concurrent capacity protection.
- Registration cancellation.
- Automatic waiting-list promotion.
- Cancellation restriction within three hours.
- Check-in authorization.
- Invalid check-in code.
- Event cancellation.
- Notifications disabled without breaking core features.
- Unauthorized organizer access.
- CSRF protection.
- Secure cover image upload.

Component tests use Laravel's Blade testing methods, including $this->blade() and $this->component() where appropriate.

External dependencies and queued operations are tested using fakes or mocks where appropriate.

---

## 22. Delivery Requirements

### GitHub

- Public repository.
- Repository name: Aya-Dawood-10.
- Meaningful commits organized by Module or feature.
- Do not commit vendor or real environment secrets.

### README

Must document:

- Project overview.
- Requirements and installation.
- Environment configuration.
- Database setup.
- Redis setup.
- Horizon startup.
- Scheduler setup.
- Module activation and deactivation.
- Blade components and directives.
- API endpoints.
- Testing and coverage report.
- Screenshots.

### Postman

Provide an API collection grouped by Module, with an appropriate environment.

### ANALYSIS.md

This document records:

- Existing problems and proposed solutions.
- Module boundaries.
- Dependency map.
- Database design and ERD.
- Business rules.
- State transitions.
- Permission matrix.

---

## 23. Implementation Order

The implementation will follow this order:

1. Architecture and Analysis.
2. Manual Modular Architecture and Service Providers.
3. Shared Contracts and Enums.
4. Communities Module.
5. Events Module.
6. Registrations Module.
7. Notifications Module.
8. Interactions and Audit Modules.
9. Blade layouts, components, and directives.
10. Web Controllers and pages.
11. API V1.
12. Policies and security.
13. Observers, Domain Events, and Listeners.
14. Redis, Horizon, caching, and scheduled commands.
15. Automated tests.
16. README, Postman, and GitHub delivery.

---

## 24. Final Architectural Principles

- Every Module owns its internal implementation.
- Cross-module communication uses Contracts and Domain Events.
- Business rules belong in Services, not large Controllers.
- Authorization belongs in Policies.
- Database transactions protect critical operations.
- Notifications remain optional and independent.
- Blade components reduce duplication.
- User-generated content must be escaped.
- Tests verify both functionality and module independence.
