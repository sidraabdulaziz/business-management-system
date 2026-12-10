<h1 align="center">Business Management System</h1>
<p align="center"><strong>Ledgerly — Business Operations Workspace</strong></p>
<p align="center">Laravel · PHP · MySQL · Blade</p>
<p align="center"><a href="app/Services/Operations.php">Transaction Service</a> · <a href="database/migrations/2026_01_01_000000_create_business_tables.php">Database Schema</a> · <a href="docs/ARCHITECTURE.md">Architecture Notes</a></p>

---

## Project Overview

Ledgerly is a single-business operations demonstration for managing customers, inventory, invoices, payment records and operating expenses. It combines a responsive administrative interface with relational data modelling and transactional business logic.

## Interface Preview

<a href="screenshots/dashboard.png"><img src="screenshots/dashboard.png" alt="Ledgerly dashboard" width="100%"></a>

<table>
<tr>
<td width="50%" align="center"><a href="screenshots/inventory.png"><img src="screenshots/inventory.png" alt="Inventory workspace" width="100%"></a><br><strong>Inventory workspace</strong></td>
<td width="50%" align="center"><a href="screenshots/invoice.png"><img src="screenshots/invoice.png" alt="Invoice and payment workspace" width="100%"></a><br><strong>Invoice and payment details</strong></td>
</tr>
</table>

[Mobile dashboard](screenshots/dashboard-mobile.png) · [Sign-in interface](screenshots/sign-in.png)

The dashboard and business screens are rendered from the actual Blade templates with synthetic fixtures. They are not screenshots of a verified MySQL-backed installation. The sign-in page was rendered by the local Laravel HTTP application.

## Business Modules

| Module | Functionality |
| :--- | :--- |
| Dashboard | Sales, receipts, outstanding balances, customer count and stock alerts |
| Customers | Customer directory, creation, search and pagination |
| Inventory | Product catalogue, SKU validation, stock receipt and low-stock filtering |
| Invoices | Multi-item invoices, inventory deduction and historical price snapshots |
| Payments | Partial payments, payment history and outstanding balance validation |
| Expenses | Operating expense recording and category-based data |
| Reports | Date-range sales, receipts, expenses and invoice CSV export |
| Access control | Session authentication and owner/staff permissions |
| Activity | Recorded business changes with actor and timestamp |

## Application Architecture

```mermaid
flowchart TD
    A[Blade Workspace] --> B[Laravel Routes and Middleware]
    B --> C[Business Controllers]
    C --> D[Domain Rules and Transaction Service]
    C --> E[Read Queries and Reporting]
    D --> F[(MySQL / InnoDB)]
    E --> F
```

- **Invoice transactions:** lock product rows in a consistent order, calculate totals on the server, deduct stock and create invoice records atomically.
- **Payment integrity:** lock the invoice, calculate its outstanding balance and reject overpayments.
- **Data modelling:** use foreign keys, unique constraints and immutable line-item price snapshots. Money is stored in integer cents.
- **Security:** Laravel session authentication, CSRF protection, input validation, escaped Blade rendering, rate-limited login and server-side role checks.

## Roles & Permissions

| Operation | Owner | Staff |
| :--- | :---: | :---: |
| Dashboard, customers and inventory | Yes | Yes |
| Create invoices and record payments | Yes | Yes |
| Expenses, reports and CSV export | Yes | No |
| Activity history | Yes | No |

Accounts are provisioned through a CLI command, not public registration. Staff share operational records within the same business workspace.

## Repository Structure

| Resource | Responsibility |
| :--- | :--- |
| [app/Http/Controllers](app/Http/Controllers) | Request validation and business workflows |
| [app/Services](app/Services) | Domain rules and database transactions |
| [app/Http/Middleware](app/Http/Middleware) | Role-based access enforcement |
| [database](database) | MySQL migrations and optional synthetic demo data |
| [resources/views](resources/views) | Responsive Blade interfaces |
| [public/app.css](public/app.css) | Interface styling |
| [tests](tests) | Domain checks and a MySQL integration test script |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Technical design and scope |

## Getting Started

**Requirements:** PHP 8.4+, Composer, Laravel 13 dependencies, MySQL 8 with InnoDB, PDO MySQL and standard Laravel-required PHP extensions (including DOM and mbstring). Use a dedicated empty local database.

```bash
git clone https://github.com/sidraabdulaziz/business-management-system.git
cd business-management-system
composer install
```

Copy `.env.example` to `.env` (`copy .env.example .env` in Windows Command Prompt), then configure the MySQL connection. Create the empty `business_management` database in MySQL or phpMyAdmin before running migrations.

```bash
php artisan key:generate
php artisan migrate
php artisan business:user owner@example.test --role=owner
php artisan db:seed
php artisan serve
```

The account command prompts for a name and password. Demo seeding is optional and only for an empty local business workspace with an existing owner account. Open `http://127.0.0.1:8000` and sign in with the account you created. Serve only the `public/` directory if using Apache. Do not expose `.env` or application source files.

Create an optional staff account with `php artisan business:user staff@example.test --role=staff`. Run standalone business-rule checks with `php tests/domain.php`. See [architecture notes](docs/ARCHITECTURE.md) for the dedicated MySQL integration test setup.

## Project Scope

This is a portfolio demonstration rather than a production accounting platform. It records payments but does not process real transactions. Tax calculation, refunds, editing/deleting existing records, invoice cancellation, multi-tenancy and double-entry accounting are outside the current scope. The interface and standalone domain rules have been exercised locally; the full MySQL-backed workflow and concurrency testing require a compatible runtime. Composer dependencies are installed separately; a lockfile has not been generated in the authoring environment.

---

<h2 align="center">Let's Work Together</h2>
<p align="center">PHP Development · Laravel Applications · Business Software</p>
<p align="center"><strong><a href="https://www.fiverr.com/s/jyo2807">Hire me on Fiverr</a> · <a href="https://www.linkedin.com/in/sidra-abdul-aziz/">Connect on LinkedIn</a></strong></p>
<p align="center">Portfolio project for <a href="https://github.com/sidraabdulaziz">Sidra Aziz</a></p>
