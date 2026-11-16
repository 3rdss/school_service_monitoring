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


### Public Portal

#### Landing Page

<img width="1917" height="972" alt="Screenshot 2026-11-16 115649" src="https://github.com/user-attachments/assets/50fe8037-8f7e-4240-b0dc-d461e267886d" />


#### Mobile App Access & QR Download

<img width="1917" height="972" alt="Screenshot 2026-11-16 115640" src="https://github.com/user-attachments/assets/10b8b738-bdb5-4534-b1fa-3de7b259731e" />


### Company Admin Portal

#### Control Center

<img width="1917" height="972" alt="Screenshot 2026-11-16 120655" src="https://github.com/user-attachments/assets/c2d74129-eef7-46f6-ba5f-6d7f30f7c16c" />


#### Management Modules

<img width="1917" height="987" alt="Screenshot 2026-11-16 120703" src="https://github.com/user-attachments/assets/fd843be2-42b8-4c38-8e75-49f52a55f8ab" />


#### System Tools

<img width="1917" height="980" alt="Screenshot 2026-11-16 120739" src="https://github.com/user-attachments/assets/c5ef11db-3ccf-40ee-b660-03e9ec852723" />


### Student Portal

#### Student Dashboard

<img width="1917" height="981" alt="Screenshot 2026-11-16 122721" src="https://github.com/user-attachments/assets/aaa098bf-abac-4921-8461-4d1f6cc8065b" />


#### Live Bus Tracking & Route Map

<img width="1792" height="897" alt="Screenshot 2026-09-19 195225" src="https://github.com/user-attachments/assets/e42deab0-b997-4eaa-bacc-8d3e4a84690d" />


#### Dynamic QR Boarding Pass

<img width="1902" height="983" alt="Screenshot 2026-11-16 132241" src="https://github.com/user-attachments/assets/2d6bc324-957a-434a-8370-c468a54ae65b" />



### Driver Portal

#### Driver Dashboard & Trip Controls

<img width="1917" height="982" alt="Screenshot 2026-11-16 133037" src="https://github.com/user-attachments/assets/b4e1ffa4-bf99-41c9-8629-10b33b6d3052" />


#### Live Bus Tracking & Route Map

<img width="2400" height="1792" alt="Driver_maps" src="https://github.com/user-attachments/assets/4830c075-c200-4c64-9963-278edd85d637" />


#### Real-Time Student Wait Requests

<img width="1697" height="796" alt="wait_request" src="https://github.com/user-attachments/assets/74c07f7f-767e-4a72-b6a3-4c9a6c1a004d" />


#### QR Scanner & Manual Fallback

<img width="1900" height="973" alt="Screenshot 2026-11-16 133136" src="https://github.com/user-attachments/assets/00dfd81f-d50f-4612-894c-f790fd532bfe" />


### Parent Portal

#### Parent Dashboard (Child Monitoring)

<img width="1905" height="975" alt="Screenshot 2026-11-16 133404" src="https://github.com/user-attachments/assets/0a4ba904-a2df-4f0b-9136-aad5037c45b7" />


#### Live Bus Tracking & Route Map

<img width="2752" height="1536" alt="Parent_LIve_Tracking" src="https://github.com/user-attachments/assets/1faeed06-e8c9-4b17-859a-345afe79913d" />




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
