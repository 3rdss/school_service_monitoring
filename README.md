# School Service Monitoring System

A school transportation monitoring and management system built with Laravel. The web application provides role-based tools for managing school transport operations, student service requests, and trip activity.

> **Repository scope:** This repository contains the Laravel web application and backend. The companion Flutter mobile application is a separate project and is not included or verified here.

## Features

- Role-based access for Super Admins, Company Admins, Drivers, Students, and Parents.
- Company-scoped transport management and student service workflows.
- Trip, boarding, waiting-request, and activity history views.
- Student and Parent registration and account workflows.
- Driver and vehicle operations, with selected live bus tracking.
- Email notifications and account verification flows.
- Responsive web UI built with Blade and Bootstrap.

## Architecture

- **MySQL** is the system of record.
- **Laravel** handles validation, authorization, writes, and business logic for the web app and API.
- **Firestore** is reserved for selected live operational tracking; it is not the source of truth for application records.
- Sensitive uploaded documents are stored through Laravel's private/local storage, not Firebase Storage.
- The Flutter companion app is maintained separately and must use Laravel APIs for writes. Do not assume its current implementation or verification status from this repository.

## Technology

- Laravel 12 and PHP 8.2+
- Blade and Bootstrap
- MySQL
- Vite, Node.js, and npm
- Firebase/Firestore for the selected live-tracking functionality

## Screenshots

Replace each `YOUR_IMAGE_URL_HERE` placeholder with the corresponding GitHub image URL after uploading sanitized screenshots.

### Public Portal

#### Landing Page

![Public Portal - Landing Page](YOUR_IMAGE_URL_HERE)

#### Mobile App Access & QR Download

![Public Portal - Mobile App Access and QR Download](YOUR_IMAGE_URL_HERE)

### Company Admin Portal

#### Control Center

![Company Admin Portal - Control Center](YOUR_IMAGE_URL_HERE)

#### Management Modules

![Company Admin Portal - Management Modules](YOUR_IMAGE_URL_HERE)

#### System Tools

![Company Admin Portal - System Tools](YOUR_IMAGE_URL_HERE)

### Student Portal

#### Student Dashboard

![Student Portal - Student Dashboard](YOUR_IMAGE_URL_HERE)

#### Live Bus Tracking & Route Map

![Student Portal - Live Bus Tracking and Route Map](YOUR_IMAGE_URL_HERE)

#### Dynamic QR Boarding Pass

![Student Portal - Dynamic QR Boarding Pass](YOUR_IMAGE_URL_HERE)

### Driver Portal

#### Driver Dashboard & Trip Controls

![Driver Portal - Driver Dashboard and Trip Controls](YOUR_IMAGE_URL_HERE)

#### QR Scanner & Manual Fallback

![Driver Portal - QR Scanner and Manual Fallback](YOUR_IMAGE_URL_HERE)

### Parent Portal

#### Parent Dashboard (Child Monitoring)

![Parent Portal - Parent Dashboard (Child Monitoring)](YOUR_IMAGE_URL_HERE)

## Local development

### Requirements

- PHP 8.2 or newer and Composer
- MySQL (for example, through XAMPP)
- Node.js and npm

### Setup

1. Clone the repository and enter its folder.
2. Install PHP dependencies:

   ```sh
   composer install
   ```

3. Create a local environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Configure `.env` for a **dedicated local development database** and the local services you intend to use. Never put real credentials in Git.
5. Generate the local application key:

   ```sh
   php artisan key:generate
   ```

6. Only after confirming the configured database is your empty local development database, run migrations:

   ```sh
   php artisan migrate
   ```

7. Install frontend dependencies and build the assets:

   ```sh
   npm ci
   npm run build
   ```

8. Start the Laravel development server:

   ```sh
   php artisan serve
   ```

Open the local URL printed by Artisan. Some features require appropriate mail and Firebase configuration; do not copy production credentials into a public repository.

## Tests

Run automated tests only after verifying that Laravel resolves to a dedicated isolated testing database. Never point test runs at a development database containing needed data or at production.

```sh
php artisan test
```

## Mobile application

The Flutter companion application is not part of this repository. Its source, build instructions, screenshots, and verification status should be documented in its own repository. This Laravel repository does not claim that the Flutter application is currently complete or tested.

## Security and privacy

- Never commit `.env`, local environment backups, database exports, real credentials, personal records, or private uploads.
- `.env.example` is a configuration template; keep actual values blank or use safe placeholders.
- Keep repositories containing personal data private and follow the project's school privacy and data-handling requirements.

## Project status

This repository documents the Laravel implementation. Deployment status, production readiness, and the separate Flutter application's status are not implied by the presence of this source code.
