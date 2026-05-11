# ClientFlow CRM

ClientFlow CRM is a compact Laravel + Vue.js business application built to demonstrate production-minded full-stack development. It includes CRM workflows, REST APIs, MySQL relationships, role-based access, activity logging, and a plugin-style module system where modules can be installed, enabled, disabled, and automatically added to the sidebar navigation.

The project is intentionally small in product scope, but structured like a maintainable client application: thin controllers, Form Requests, domain actions, API resources, policies, reusable Vue components, module boundaries, tests, and clear operational documentation.

## Why This Exists

ClientFlow CRM is a portfolio project for Laravel, PHP, Vue.js, MySQL, REST API, admin dashboard, modular business system, and third-party-integration contract work. It shows how a compact business application can stay understandable while still handling real concerns such as authentication, role-based permissions, module enablement, validation, transactional imports, activity logging, and tested API behavior.

## Tech Stack

- PHP 8.3+
- Laravel 13
- MySQL-compatible migrations
- Vue 3 Composition API
- Vue Router
- Pinia
- Vite
- Tailwind CSS
- Axios shared API client
- Laravel session authentication
- PHPUnit
- Vitest + Vue Test Utils
- Lucide Vue icons

## Features

- Session login/logout with seeded demo users
- `admin`, `sales`, and `viewer` roles
- Permission-aware sidebar loaded from `/api/v1/navigation`
- Admin module manager for install/enable/disable actions
- Internal module architecture with module manifests
- Companies CRUD with search, status filter, and pagination
- Contacts CRUD with search, company filter, and pagination
- Deals CRUD with stage/owner filtering and inline stage updates
- Tasks CRUD with status/priority/overdue filtering and completion action
- Activity log for important CRM events
- Dashboard summary cards and recent activity
- Lead Intake REST endpoint for external lead payloads
- Reports module disabled by default, with summary dashboard when enabled
- Central Vue UI system for consistent module screens
- Backend feature tests and frontend unit tests

## Demo Credentials

After seeding:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `secretPwd123` |
| Sales | `sales@example.com` | `password` |
| Viewer | `viewer@example.com` | `password` |

Admin can manage modules and all CRM data. Sales can manage CRM records. Viewer can view CRM data but cannot create, update, or delete records.

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env`. The example file is set up for a MySQL-compatible database named `clientflow_crm`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clientflow_crm
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed demo data:

```bash
php artisan migrate --seed
```

Start the app with two terminals:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

```bash
npm run dev -- --host 127.0.0.1 --port 5173
```

Open:

```text
http://127.0.0.1:8000
```

## Testing

```bash
php artisan test
npm run test:unit
npm run build
./vendor/bin/pint --test app database routes tests
```

The project also includes a frontend boundary test that prevents module pages from owning raw layout/control/table markup or Tailwind styling for standard UI. Module screens are expected to compose shared components from `resources/js/app/ui`.

## Module Architecture

ClientFlow uses internal feature modules, not external Composer packages or runtime-loaded frontend bundles.

```text
app/
  Domain/
    Crm/
      Actions/
      Events/
      Listeners/
      Services/
  Modules/
    Core/
      module.php
      routes.php
      Controllers/
      Requests/
    Crm/
      module.php
      routes.php
      Controllers/
      Requests/
      Resources/
    LeadIntake/
      module.php
      routes.php
      Controllers/
      Requests/
      Resources/
    Reports/
      module.php
      routes.php
      Controllers/
  Support/
    Modules/
      ModuleRegistry.php
      ModuleManager.php
      NavigationBuilder.php
      EnsureModuleEnabled.php
      ModuleRouteLoader.php
```

The rule is simple:

```text
Modules own feature entry points.
Domain owns shared business behavior.
Support owns infrastructure.
```

Modules may use domain actions, events, services, models, support utilities, and Laravel framework APIs. A module must not call another module's controllers, requests, resources, or route files. If two modules need the same behavior, that behavior belongs in `app/Domain`, `app/Models`, or `app/Support`.

This keeps modules well separated without creating an over-abstract plugin framework.

Disabled module endpoints return `403` with a stable error payload:

```json
{
  "message": "The [reports] module is disabled.",
  "error": {
    "code": "module_disabled",
    "module_key": "reports"
  }
}
```

## Module Manifests

Each module has a `module.php` manifest. The registry discovers manifests under `app/Modules/*/module.php`.

Example:

```php
<?php

return [
    'key' => 'reports',
    'name' => 'Reports',
    'description' => 'Show CRM reporting summaries and pipeline metrics.',
    'version' => '1.0.0',
    'enabled_by_default' => false,
    'navigation' => [
        [
            'label' => 'Reports',
            'route' => '/reports',
            'icon' => 'chart-column',
            'permission' => 'reports.view',
        ],
    ],
];
```

## Module Commands

```bash
php artisan module:list
php artisan module:install reports
php artisan module:enable reports
php artisan module:disable reports
```

Core, CRM, and Lead Intake are installed/enabled by default. Reports is discovered but disabled by default.

## How Sidebar Navigation Works

The sidebar is not hardcoded in Vue.

1. Vue loads the authenticated app shell.
2. The navigation store calls `GET /api/v1/navigation`.
3. `NavigationBuilder` reads installed and enabled modules.
4. It filters manifest navigation items by the current user's permissions.
5. Vue renders the sidebar from the API response.
6. If Reports is disabled, Reports is not returned.
7. If Admin enables Reports, Reports appears in the sidebar after navigation refresh.

## API Examples

Session-protected endpoints are easiest to exercise through the Vue app, or through an HTTP client that first loads the app, captures the CSRF token, and preserves the Laravel session cookie. The Lead Intake endpoint is designed for direct external JSON calls.

### Login

The SPA uses Laravel session auth. Browser requests include the CSRF token from the Blade layout.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"secretPwd123"}'
```

### List Modules

Requires an authenticated admin session.

```bash
curl http://127.0.0.1:8000/api/v1/modules
```

### Enable Reports

Requires an authenticated admin session.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/modules/reports/enable
```

### Dashboard Summary

Requires an authenticated session and the CRM module enabled.

```bash
curl http://127.0.0.1:8000/api/v1/dashboard
```

### Lead Intake

`POST /api/v1/lead-intake/leads` is designed as an external integration endpoint. It is module-gated, validates the payload, creates or reuses CRM records in a transaction, dispatches a `LeadImported` domain event, and writes an activity log entry.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/lead-intake/leads \
  -H "Content-Type: application/json" \
  -d '{
    "company_name": "Acme Inc",
    "contact_first_name": "Sarah",
    "contact_last_name": "Lee",
    "email": "sarah@acme.com",
    "phone": "+1 555 123 4567",
    "deal_title": "Website redesign",
    "deal_value": 2500,
    "source": "website_form"
  }'
```

Example response:

```json
{
  "message": "Lead imported successfully.",
  "data": {
    "company": {
      "id": 1,
      "name": "Acme Inc",
      "status": "lead"
    },
    "contact": {
      "id": 1,
      "first_name": "Sarah",
      "last_name": "Lee",
      "email": "sarah@acme.com",
      "phone": "+1 555 123 4567"
    },
    "deal": {
      "id": 1,
      "title": "Website redesign",
      "value": "2500.00",
      "stage": "new_lead"
    }
  }
}
```

### Reports Summary

Reports must be enabled first.

```bash
curl http://127.0.0.1:8000/api/v1/reports/summary
```

## Adding a New Module

1. Create a new folder under `app/Modules`.
2. Add `module.php` manifest.
3. Add `routes.php` for backend routes.
4. Add controllers, requests, resources, and services as needed.
5. Add frontend page files under `resources/js/modules/{module-key}/pages` when the module has UI.
6. Register the Vue route in `resources/js/router.js`.
7. Install the module with `php artisan module:install {moduleKey}`.
8. Enable it with `php artisan module:enable {moduleKey}`.
9. Refresh the app and verify the sidebar item appears.

When adding shared business logic, place it under `app/Domain` or `app/Support`, not inside another module.

When adding module UI, compose shared components from `resources/js/app/ui`. If the central UI layer does not cover the needed table, form, empty, loading, or documentation pattern, add or extend a shared component first.

## Architecture Decisions

- Controllers stay thin and delegate business behavior to domain actions/services.
- Form Requests own validation and authorization checks.
- API Resources shape JSON responses for frontend stability.
- Policies enforce role-based CRM access.
- Form Requests validate related CRM records together, such as ensuring a deal contact belongs to the selected company.
- Domain events and a small listener layer keep activity logging decoupled from feature entry points.
- The module system is intentionally internal and practical: manifests, database state, route gating, and navigation composition.
- Vue module pages compose shared UI components to keep the visual language consistent across modules.
- Reports is disabled by default to demonstrate installable module behavior.
- Lead Intake is unauthenticated by design because it represents an external integration endpoint; imported records are assigned to the default CRM owner.

## What This Project Demonstrates

- Laravel API design with versioned routes
- MySQL-friendly migrations and Eloquent relationships
- Role-based authorization
- Modular application boundaries
- Dynamic navigation from backend module state
- Transactional REST integration workflow
- Activity logging through domain events
- Vue 3 dashboard UI with reusable components
- TDD-style staged implementation
- Practical tests for important behavior without turning the app into a huge CRM

## Known Limitations

- Docker support is not included.
- The app uses a compact role model rather than a full permission package.
- Reports are intentionally summary-level and do not include charting or export features.
- The dashboard focuses on operational metrics and recent activity, not deep analytics.
