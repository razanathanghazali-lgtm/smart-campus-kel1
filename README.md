# Smart Campus

A web-based campus management system designed to centralize academic support services and campus facility operations in one platform.

> **Project repository:** [raiiisajaa/smart-campus-kel1](https://github.com/raiiisajaa/smart-campus-kel1)

## Overview

Smart Campus provides authenticated users with access to campus services such as facility booking, academic letter requests, complaints, announcements, and notifications. Administrative users can manage service workflows, facilities, users, academic synchronization, and reports according to their assigned roles.

The application includes a web interface and a versioned REST API under `/api/v1`.

## Key Features

- **Authentication and role-based access** for students, lecturers, staff, facility managers, office administrators, and administrators.
- **Facility booking** with availability checks, booking history, cancellation, approval, rejection, and completion workflows.
- **Academic letter services** for submitting and processing letter requests, including PDF downloads.
- **Complaint management** for submitting and handling campus facility complaints.
- **Facility management** for facilities, categories, and time sessions.
- **Announcements** for publishing and managing campus information.
- **Notifications** with individual and bulk read actions.
- **Dashboard and reports** including a CSV report export.
- **Academic data integration** through an academic client abstraction, with HTTP and mock implementations.
- **Legacy user import** support.

## Technology Stack

| Area                 | Technology                                        |
| -------------------- | ------------------------------------------------- |
| Backend framework    | Laravel `^13.17`                                  |
| Language             | PHP `^8.3`                                        |
| API authentication   | Laravel Sanctum `^4.5`                            |
| Database             | Configurable through Laravel database connections |
| Frontend build tool  | Vite `^8.0`                                       |
| CSS tooling          | Tailwind CSS `^4.0`                               |
| JavaScript animation | GSAP `^3.15.1`                                    |
| PDF generation       | barryvdh/laravel-dompdf `^3.1`                    |
| Testing framework    | PHPUnit `^12.5.12`                                |
| Code style           | Laravel Pint `^1.27`                              |

The repository's `.env.example` currently defaults to SQLite. MySQL and other Laravel-supported database connections can be configured through the environment variables.

## Application Architecture

The application follows Laravel's MVC foundation and separates business logic into service classes.

```text
app/
├── Console/Commands/       # Console commands, including legacy user import
├── Enums/                  # Domain status definitions
├── Exceptions/             # Domain-specific exceptions
├── Http/
│   ├── Controllers/
│   │   ├── Api/V1/         # Versioned REST API controllers
│   │   └── ...             # Web controllers
│   ├── Middleware/         # Role middleware
│   └── Requests/           # Form request validation
├── Models/                 # Eloquent models
├── Policies/               # Resource authorization policies
├── Providers/              # Application service providers
├── Services/
│   └── Academic/           # Academic API client and implementations
└── Support/                # Shared helpers and role/status definitions
```

### Main modules

| Module               | Responsibility                                                            |
| -------------------- | ------------------------------------------------------------------------- |
| Authentication       | Login, registration, logout, and authenticated user context               |
| Facilities           | Facility, category, and time-session management                           |
| Bookings             | Availability, booking requests, approvals, and booking lifecycle          |
| Letters              | Letter types, requests, processing, approval, rejection, and PDF download |
| Complaints           | Complaint submission, viewing, and status handling                        |
| Announcements        | Announcement publication and administration                               |
| Notifications        | Notification listing and read state management                            |
| Dashboard            | Dashboard summaries and reporting views                                   |
| Academic integration | Student lookup and synchronization with an academic data source           |
| User administration  | User management, role updates, and import operations                      |

## User Roles

The route definitions apply role middleware to restrict access to administrative workflows. The role constants are defined in `app/Support/Roles.php`.

Roles referenced by the application include:

- Student
- Lecturer
- Staff
- Facility Manager
- Office Administrator
- Administrator

Actual permissions should be reviewed alongside `app/Support/Roles.php`, middleware, and the relevant policies.

## Requirements

Before installing the project, make sure the development environment includes:

- PHP `8.3` or later, with the extensions required by Laravel and the installed Composer packages.
- Composer.
- Node.js and npm versions compatible with Vite `8`.
- A database supported by Laravel (SQLite is the current `.env.example` default; MySQL can also be configured).
- A web server or local development environment such as Laragon.

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/raiiisajaa/smart-campus-kel1.git
cd smart-campus-kel1
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Configure the environment

Create a local environment file:

```bash
cp .env.example .env
```

On Windows Command Prompt, use:

```cmd
copy .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Configure the database

The supplied `.env.example` uses SQLite:

```env
DB_CONNECTION=sqlite
```

Ensure the SQLite database file exists if your local setup does not create it automatically:

```bash

```

For a MySQL setup, configure the database variables in `.env` to match your local database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_campus
DB_USERNAME=root
DB_PASSWORD=
```

Create the database in your database management tool before running migrations. Use credentials appropriate for your environment.

### 5. Run database migrations

```bash
php artisan migrate
```

If the project provides seeders and you intend to populate development data, inspect the available seeders first, then run:

```bash
php artisan db:seed
```

### 6. Install frontend dependencies

```bash
npm install
```

### 7. Start the development environment

Run the Laravel application:

```bash
php artisan serve
```

In a separate terminal, run the Vite development server:

```bash
npm run dev
```

Open the local URL printed by `php artisan serve` in your browser.

### 8. Build frontend assets for production

```bash
npm run build
```

## Environment Configuration

Common environment variables include:

| Variable                      | Purpose                                      |
| ----------------------------- | -------------------------------------------- |
| `APP_NAME`                    | Application display name                     |
| `APP_ENV`                     | Environment, such as `local` or `production` |
| `APP_KEY`                     | Laravel application encryption key           |
| `APP_DEBUG`                   | Debug mode; disable in production            |
| `APP_URL`                     | Application base URL                         |
| `DB_CONNECTION`               | Database driver                              |
| `DB_HOST` / `DB_PORT`         | Database server connection                   |
| `DB_DATABASE`                 | Database name or SQLite database path        |
| `DB_USERNAME` / `DB_PASSWORD` | Database credentials                         |
| `MAIL_*`                      | Mail transport configuration                 |

Never commit the real `.env` file, credentials, API tokens, or private keys. Configure production secrets through the hosting environment.

## API

The versioned API is registered under:

```text
/api/v1
```

API routes are defined in `routes/api.php`. The route definitions use Laravel Sanctum authentication for protected endpoints. The API file documents the SPA session-authentication and CSRF approach.

### Endpoint overview

| Resource                       | Method    | Endpoint                                     |
| ------------------------------ | --------- | -------------------------------------------- |
| Login                          | POST      | `/api/v1/auth/login`                         |
| Logout                         | POST      | `/api/v1/auth/logout`                        |
| Current user                   | GET       | `/api/v1/auth/me`                            |
| Facilities                     | GET       | `/api/v1/facilities`                         |
| Facility availability          | GET       | `/api/v1/facilities/{facility}/availability` |
| Facility categories            | GET       | `/api/v1/facility-categories`                |
| Bookings                       | GET, POST | `/api/v1/bookings`                           |
| Booking detail                 | GET       | `/api/v1/bookings/{booking}`                 |
| Cancel booking                 | PATCH     | `/api/v1/bookings/{booking}/cancel`          |
| Approve booking                | PATCH     | `/api/v1/bookings/{booking}/approve`         |
| Reject booking                 | PATCH     | `/api/v1/bookings/{booking}/reject`          |
| Letter types                   | GET       | `/api/v1/letter-types`                       |
| Letter requests                | GET, POST | `/api/v1/letter-requests`                    |
| Process letter                 | PATCH     | `/api/v1/letter-requests/{letter}/process`   |
| Approve letter                 | PATCH     | `/api/v1/letter-requests/{letter}/approve`   |
| Reject letter                  | PATCH     | `/api/v1/letter-requests/{letter}/reject`    |
| Download letter                | GET       | `/api/v1/letter-requests/{letter}/download`  |
| Complaints                     | GET, POST | `/api/v1/complaints`                         |
| Update complaint status        | PATCH     | `/api/v1/complaints/{complaint}/status`      |
| Announcements                  | GET, POST | `/api/v1/announcements`                      |
| Update announcement            | PUT       | `/api/v1/announcements/{announcement}`       |
| Delete announcement            | DELETE    | `/api/v1/announcements/{announcement}`       |
| Notifications                  | GET       | `/api/v1/notifications`                      |
| Mark notification as read      | PATCH     | `/api/v1/notifications/{notification}/read`  |
| Mark all notifications as read | POST      | `/api/v1/notifications/read-all`             |
| Dashboard summary              | GET       | `/api/v1/dashboard/summary`                  |
| User administration            | GET, POST | `/api/v1/users`                              |
| Academic synchronization       | POST      | `/api/v1/academic/sync/{nim}`                |

Protected endpoints require authentication. Role restrictions apply to selected operations. For the exact middleware requirements and request/response payloads, refer to `routes/api.php`, the API controllers, and Form Request classes.

## Useful Commands

```bash
# List all registered routes
php artisan route:list

# Run automated tests
php artisan test

# Format PHP code with Laravel Pint
vendor/bin/pint

# Clear cached configuration
php artisan config:clear

# Build frontend assets
npm run build
```

## Testing

The project includes PHPUnit as its development testing framework.

Run the test suite with:

```bash
php artisan test
```

Tests should be added for critical flows, especially authentication, role authorization, booking availability and conflict prevention, letter processing, and complaint status transitions.

> The presence of the test command does not imply that all application workflows have already been covered by automated tests.

## Security Notes

- Keep `.env` out of version control.
- Set `APP_DEBUG=false` in production.
- Use strong, environment-specific credentials.
- Review policies and role middleware when adding or changing protected operations.
- Validate incoming data through Form Request classes where appropriate.
- Protect state-changing requests with the application's authentication and CSRF mechanisms.

## Project Status

This repository contains the Smart Campus application and its web and API implementation. For the latest implementation details, review the source code and commit history.

## License

The root Composer manifest declares the project license as **MIT**. If this application is distributed, ensure the repository includes the corresponding `LICENSE` file and that its terms are appropriate for the project.
