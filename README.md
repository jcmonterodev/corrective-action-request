# Corrective Action Request (CAR) System

A Laravel 12 + Inertia + Vue 3 application for managing Corrective Action Requests, tracking assigned actions, follow-ups, and automated email reminders.

## About

This project is a CAR management system designed to:

- log corrective action reports and incident findings
- assign action owners to corrective tasks
- manage follow-ups and deadlines
- track CAR statuses and activity history
- send email notifications and reminders automatically

## Key Features

- CAR request creation and editing
- Corrective action assignments with owner-specific work items
- Dedicated `My Actions` workflow for action owners
- Role and permission checks for CAR management, user management, and activity logs
- Activity log auditing for traceability
- Automated email notifications for:
  - action owner assignment
  - overdue timelines
  - no timeline set reminders
  - CAR updates and escalations
  - CAR completion
- Status-driven workflow: `open`, `in-progress`, `escalated`, `closed`, `cancel`

## Tech Stack

- PHP 8.2+
- Laravel 12
- Laravel Fortify
- Inertia.js
- Vue 3
- Vite
- Tailwind CSS
- Pest for testing

## Installation

1. Clone the repository.
2. Install PHP dependencies:
   ```bash
   composer install
   ```
3. Install Node dependencies:
   ```bash
   npm install
   ```
4. Copy environment file:
   ```bash
   cp .env.example .env
   ```
5. Generate an application key:
   ```bash
   php artisan key:generate
   ```
6. Configure your database connection in `.env`.
7. Run migrations:
   ```bash
   php artisan migrate
   ```
8. Generate Route Wayfinder
   ```bash
   php artisan wayfinder:generate
   ```
9. Build the frontend assets:
   ```bash
   npm run build
   ```

## Local Development

- Start the Vite dev server:
  ```bash
  npm run dev
  ```
- If needed, run Laravel server and queue listeners together using composer script:
  ```bash
  composer run-script dev
  ```

## Environment Variables

Common `.env` settings required:

- `APP_NAME`
- `APP_URL`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`

## Database

This app uses standard Laravel migrations. Key models include:

- `CarRequest`
- `CarCorrectiveAction`
- `FollowUp`
- `Employee`
- `User`
- `UserPermission`

All database-related tables in this project use `car_` prefixes where applicable, including cache and queue tables. Examples include:

- `car_migrations`
- `car_cache`
- `car_cache_locks`
- `car_sessions`
- `car_jobs`
- `car_job_batches`
- `car_failed_jobs`
- `car_password_reset_tokens`

The primary authentication table is still `users`, and the `App\Models\User` model uses this table. The `users` table columns include:

- `id` int NO PRI
- `user_id` varchar(45) YES
- `username` varchar(255) NO
- `password` varchar(255) NO
- `email` varchar(255) YES
- `store_id` varchar(45) YES
- `status` varchar(45) YES
- `email_verified_at` timestamp YES
- `two_factor_secret` text YES
- `two_factor_recovery_codes` text YES
- `two_factor_confirmed_at` timestamp YES
- `remember_token` varchar(100) YES
- `created_at` timestamp YES
- `updated_at` timestamp YES
- `user_permission_id` varchar(45) YES

The CAR number format is generated per year: `YYYY-XXX` (for example, `2026-001`).

## Routes and Workflow

### Authentication

- Root route `/` redirects to login.
- All main application routes require `auth`, email verification, and rate limiting.

### Dashboard

- `/dashboard`
- Includes overview counts and a quick view of assigned actions.

### CAR Requests

- `/car-requests`
- `index`, `show`, `create`, `edit`, `store`, `update`, `destroy`
- Permissions:
  - `viewCarRequests`
  - `createCarRequests`
  - `updateCarRequests`
  - `deleteCarRequests`

### My Actions

- `/my-actions`
- Allows action owners to view and update assigned corrective actions.
- Permissions:
  - `viewMyActions`
  - `updateMyActions`

### User Management

- `/users`
- `/user-permissions`
- Permissions for viewing and editing users and permission profiles.

### Activity Logs

- `/activity-logs`
- Requires `viewActivityLogs` permission.

## Email Notifications

This project includes built-in email workflows handled by `App\Services\CarEmailService` and `App\Console\Commands\ProcessCarEmailReminders`.

### Event-driven emails

- Action owners notified when a CAR is created.
- Action owners notified when a CAR is updated by a creator.
- Action owners notified when a follow-up is added.
- Action owners notified when a CAR is escalated.
- Creator notified when all corrective actions are completed.
- Creator notified when action owners update timeline or remarks.

### Scheduled reminders

Run the reminder command manually or via scheduler:

```bash
php artisan car:send-reminders
```

This command sends:

- assigned reminder emails for new CARs
- overdue timeline reminders
- no-timeline reminders to CAR creators
- no-timeline reminders to action owners

## Development Scripts

### Composer scripts

- `composer setup` - install dependencies, prepare `.env`, run migrations, install npm and build assets
- `composer dev` - start Laravel server, queue listener, and Vite dev server in parallel
- `composer lint` - run Laravel Pint
- `composer test` - clear config, run lint, then run tests

### NPM scripts

- `npm run dev` - start Vite dev server
- `npm run build` - build frontend assets
- `npm run build:ssr` - build for SSR
- `npm run lint` - run ESLint
- `npm run format` - format frontend resources with Prettier
- `npm run format:check` - check formatting

## Testing

Run application tests with:

```bash
composer test
```

## Notes

- The system applies overdue action sync logic on authenticated routes using `App\Http\Middleware\SyncOverdueActions`.
- Action owners cannot edit CARs if the parent CAR is `closed` or `cancel`.
- CAR status is derived automatically based on action timelines and follow-ups.

## Recommended Next Steps

- Seed initial users, permissions, and employees for your environment.
- Configure a mail driver in `.env` for notification delivery.
- Add a cron job or scheduler entry for `php artisan car:send-reminders`.

---
