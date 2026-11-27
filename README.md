<div align="center">

# SMEIC

### School Canteen Management System

A full-featured, role-based web application for managing school canteen operations — from menu browsing and food ordering by students, to wallet management by parents, to order processing by canteen staff, to full administrative oversight.

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/TailwindCSS-3.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![JavaScript](https://img.shields.io/badge/Vanilla_JS-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

**Everything a school canteen needs, in one clean dashboard.**

[Getting Started](#getting-started) &bull; [Features](#features) &bull; [Architecture](#architecture) &bull; [Security](#security) &bull; [API Reference](#api-reference) &bull; [Contributors](#contributors)

</div>

---

## Table of Contents

- [About](#about)
- [Key Highlights](#key-highlights)
- [Getting Started](#getting-started)
- [Default Accounts](#default-accounts)
- [Features](#features)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Database Schema](#database-schema)
- [Order Lifecycle](#order-lifecycle)
- [Security](#security)
- [API Reference](#api-reference)
- [Configuration](#configuration)
- [Troubleshooting](#troubleshooting)
- [Scalability](#scalability)
- [Deployment](#deployment)
- [Contributors](#contributors)

---

## About

SMEIC (School Canteen Management System) is a complete, production-ready web application built for schools to digitize and streamline their canteen operations. It supports **four distinct roles** — Admin, Student, Parent, and Canteen Staff — each with a dedicated dashboard and role-specific functionality.

The system handles the entire canteen workflow: administrators manage students and parents, students browse menus and place orders with digital wallet payments, parents top up their children's wallets and track spending, and canteen staff process orders with real-time status tracking and pickup token verification.

Built with **pure PHP** (no framework), **MySQL**, and **TailwindCSS**, SMEIC is designed to run on any LAMP/XAMPP stack — including affordable shared hosting — making it accessible for schools with limited IT infrastructure.

---

## Key Highlights

| Feature | Detail |
|---|---|
| **4 Role-Based Dashboards** | Admin, Student, Parent, Canteen Staff — each with tailored KPIs and charts |
| **Digital Wallet System** | Atomic fund transfers, top-ups, and real-time balance tracking |
| **Live Order Tracking** | Visual timeline from Pending → Accepted → Preparing → Ready → Picked Up |
| **Pickup Tokens** | 6-digit cryptographically secure tokens verified by canteen staff |
| **3-Minute Pickup Reminders** | Automatic notifications when food is ready but uncollected |
| **CSV & PDF Export** | Admin reports exportable in multiple formats |
| **In-App Notifications** | Real-time notification polling with toast alerts and bell badge |
| **Atomic Financial Operations** | `SELECT ... FOR UPDATE` row locks + PDO transactions for wallet integrity |
| **Enterprise-Grade Security** | CSRF, XSS prevention, bcrypt passwords, prepared statements, security headers |
| **Zero Framework Dependencies** | Runs on PHP 8.5+ and MySQL |

---

## Getting Started

### Prerequisites

- **XAMPP** (or any Apache + MySQL + PHP setup)
- **PHP 8.5** or higher
- **MySQL 8.0+** / MariaDB 10.6+
- **Composer** (required for production mail delivery and PDF reports)

### Installation

**Step 1: Clone or copy the project**

```bash
git clone https://github.com/your-username/SMEIC.git C:\xampp\htdocs\SMEIC
```

Or place the project folder directly in `C:\xampp\htdocs\SMEIC`.

**Step 2: Start XAMPP**

Launch XAMPP Control Panel and start both **Apache** and **MySQL**.

**Step 3: Create the database**

Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin) in your browser:

1. Go to the **Import** tab
2. Click **Choose File** and select `database.sql` from the project root
3. Click **Go** to import

This creates the application schema without dropping an existing database or adding demo accounts. Use a new, empty database.

Alternatively, use the command line:
```bash
mysql -u <database-admin> < database.sql
```

**Step 4: Install locked Composer dependencies**

```bash
cd C:\xampp\htdocs\SMEIC
composer install --no-dev --prefer-dist --optimize-autoloader
```

This installs the locked PDF and SMTP-mail dependencies. Commit and deploy `composer.lock`; production installs should use `composer install`, not `composer update`.

**Step 5: Launch the application**

Open [http://localhost/SMEIC/public/](http://localhost/SMEIC/public/) in your browser.

> **Local development only:** the app defaults to XAMPP database settings. Production requires explicit environment variables and rejects the MySQL `root` account.

---

No sample accounts or default passwords are bundled. Create accounts through the application's administrator workflows.

---

## Features

### Admin Dashboard

- **KPI Overview** — Total students, today's orders, monthly & all-time revenue, pending order count
- **Interactive Charts** — Weekly order bar chart, monthly revenue trend line chart (Chart.js)
- **Student Management** — Full CRUD with auto-generated `S#####` IDs, random password assignment, soft delete, password reset
- **Parent Management** — Full CRUD with auto-generated `P#####` IDs, linked to children
- **Wallet Top-Up** — Credit parent or student wallets with audit trail
- **Order Management** — Filterable order list by date range, status, and student
- **Transaction Ledger** — Filterable wallet transaction history
- **Menu Viewer** — Read-only access to canteen menu
- **Reports** — Summary statistics across all metrics
- **Audit Log** — Complete trail of every admin action
- **Data Export** — CSV and PDF export for orders, transactions, and menu items

### Student Experience

- **Smart Dashboard** — Wallet balance, monthly spending, behavior score, low-balance warnings (threshold: Rs. 50)
- **Menu Browsing** — Category filters (Veg / Non-Veg / Snacks / Drinks / Desserts), search, daily special banner
- **AJAX Cart** — Add-to-cart with live badge updates, quantity controls, wallet balance check
- **Atomic Checkout** — Secure order placement with wallet deduction, transaction recording, and instant notifications
- **Live Order Tracking** — Visual timeline showing real-time order status
- **Pickup Token** — 6-digit secure token verified by canteen staff
- **Transaction History** — Complete wallet transaction log
- **Notifications** — Real-time in-app notifications with 10-second polling
- **Order Feedback** — 1-5 star rating with comment on completed orders
- **Profile** — View personal information

### Parent Portal

- **Dual Wallet View** — See own wallet balance alongside each child's wallet and behavior score
- **Fund Transfer** — Atomic transfer to child's wallet with double transaction record (debit + credit)
- **Menu Access** — Browse the canteen menu in read-only mode
- **Meal Preferences** — Send daily meal suggestions/notes to child
- **Child Order Tracking** — Filterable order history with full timeline and detail view
- **Notifications** — Stay updated on child's activity
- **Profile** — View personal information

### Canteen Staff Panel

- **Operations Dashboard** — Today's earnings, orders completed, pending count, monthly chart, top 5 selling items
- **Order Processing** — Accept orders (with prep time estimate), mark ready, mark picked up, cancel with auto-refund
- **Token Verification** — Staff verifies a 6-digit token with rate limiting (5 attempts per 15 minutes)
- **Menu Management** — Full CRUD with image upload (validated MIME type, size, and dimensions)
- **Daily Specials** — Highlight one menu item per day (auto-deactivates previous)
- **Earnings Reports** — Today, 7-day, and 30-day breakdowns
- **Staff Management** — Manager-only: create/edit staff accounts, set granular permissions (verify tokens, complete orders, view pending), toggle active status

### System Features

- **CSRF Protection** — Token-based protection on every form submission
- **XSS Prevention** — All output escaped via `htmlspecialchars()`
- **Session Security** — Regenerated on login, HttpOnly, SameSite=Lax
- **Security Headers** — X-Content-Type-Options, X-Frame-Options, X-XSS-Protection, CSP, HSTS
- **File Upload Security** — MIME validation, size limits, dimension checks, renamed filenames
- **Audit Logging** — Every admin action tracked with timestamp and details
- **Flash Messages** — Auto-dismissing success/error notifications
- **Mobile Responsive** — Collapsible sidebar, responsive layout for all screen sizes

---

## Architecture

SMEIC follows a **Front Controller** pattern — every HTTP request enters through a single `public/index.php` file, which routes the request to the appropriate controller method.

```
HTTP Request
    │
    ▼
public/index.php  ──► Extracts "action" parameter
    │
    ├──► AuthController::login()
    ├──► AdminController::dashboard()
    ├──► StudentController::checkout()
    ├──► ParentController::transfer()
    ├──► CanteenController::acceptOrder()
    │
    ▼
Controller Method
    ├──► require_role(['student'])   ◄── Access control
    ├──► CSRF check                  ◄── Security
    ├──► Business logic (PDO queries)
    ├──► Database operations
    ├──► Notifications
    └──► View rendering (header + sidebar + content + footer)
```

### Design Principles

- **No Framework** — Pure PHP 8.5+ for maximum portability and zero learning curve
- **Convention over Configuration** — One controller per role, one view file per page
- **Security by Default** — Prepared statements, CSRF, XSS prevention, role guards on every method
- **Atomic Operations** — Database transactions with row-level locks for all financial operations
- **Graceful Degradation** — Works without Composer dependencies (falls back to online services)

---

## Project Structure

```
SMEIC/
│
├── config/                          # Application configuration (NOT web-accessible)
│   ├── constants.php                # App name, URLs, paths, thresholds, currency (Rs.)
│   ├── database.php                 # PDO database connection singleton
│   └── functions.php                # All global helper functions (394 lines)
│
├── controllers/                     # Business logic — one class per role
│   ├── AuthController.php           # Login, logout, password change/reset
│   ├── AdminController.php          # Dashboard, CRUD, reports, exports
│   ├── StudentController.php        # Menu, cart, checkout, orders, tracking
│   ├── ParentController.php         # Transfers, preferences, child orders
│   └── CanteenController.php        # Order processing, menu CRUD, earnings
│
├── views/                           # PHP + HTML templates (no template engine)
│   ├── layouts/                     # header.php, sidebar.php, footer.php
│   ├── auth/                        # Login, forgot-password, reset-password
│   ├── admin/                       # Admin dashboard, students, parents, etc.
│   ├── student/                     # Student dashboard, menu, cart, orders
│   ├── parent/                      # Parent dashboard, transfers, preferences
│   └── canteen/                     # Canteen dashboard, orders, menu, earnings
│
├── public/                          # Web root — only this folder is HTTP-accessible
│   ├── index.php                    # Front controller / router (348 lines)
│   ├── assets/
│   │   ├── css/style.css            # Custom CSS design system (1,276 lines)
│   │   ├── js/app.js                # AJAX helper, toasts, password toggle
│   │   ├── js/notifications.js      # 10s notification poll + pickup reminder
│   │   ├── img/                     # Favicon, placeholder images
│   │   └── uploads/menu/            # Uploaded menu item images
│   └── api/                         # JSON-only AJAX endpoints
│       ├── _bootstrap.php           # Shared API initialization
│       ├── update-cart.php          # Cart operations
│       ├── transfer-funds.php       # Parent-to-child fund transfer
│       ├── check-notifications.php  # Unread notification count
│       ├── get-order-status.php     # Live order status
│       └── ...                      # Other API endpoints
│
├── database.sql                     # Schema only; no demo accounts or sample data
├── scripts/                         # CLI-only production admin/migration tools
├── composer.json                    # PHP dependencies
├── .htaccess                        # Root access control rules
└── README.md                        # This file
```

---

## Database Schema

The database `smeic_canteen` contains **21 tables** built on MySQL/InnoDB:

### Core Tables

| Table | Purpose |
|---|---|
| `users` | Unified authentication table for admin, parent, and canteen roles |
| `students` | Student profiles with class, roll number, behavior score, parent link |
| `parents` | Parent profiles with wallet balance |
| `canteen_staff` | Canteen staff accounts with granular permissions |
| `student_parent_links` | Many-to-many bridge for future multi-parent support |

### Financial Tables

| Table | Purpose |
|---|---|
| `wallets` | Student wallet balances (linked to students table) |
| `transactions` | Complete ledger of all wallet movements (credits and debits) |

### Order & Menu Tables

| Table | Purpose |
|---|---|
| `orders` | Food orders with status tracking and pickup tokens |
| `order_items` | Individual items within each order (snapshot at time of purchase) |
| `menu_items` | Canteen menu with name, price, category, image, availability |
| `daily_specials` | Today's highlighted menu item |
| `carts` | Active student shopping cart |

### System Tables

| Table | Purpose |
|---|---|
| `notifications` | In-app notification feed for all users |
| `feedback` | Student ratings and comments on completed orders |
| `password_resets` | Time-limited password reset tokens (1-hour expiry) |
| `audit_logs` | Complete trail of admin actions |
| `parent_preferences` | Meal suggestions from parents to children |
| `behavioral_scores` | Audit trail of behavior score changes |
| `staff_activity_log` | Canteen staff activity tracking |
| `token_verification_log` | Pickup token verification audit |
| `login_attempts` | Persistent login, reset, and token rate-limit counters |

---

## Order Lifecycle

```
┌─────────┐     ┌──────────┐     ┌───────────┐     ┌─────────┐     ┌────────────┐
│ PENDING │ ──► │ ACCEPTED │ ──► │ PREPARING │ ──► │  READY  │ ──► │ PICKED_UP  │
└─────────┘     └──────────┘     └───────────┘     └─────────┘     └────────────┘
     │               │                │                 │
     └───────────────┴────────────────┴─────────────────┘
                              │
                              ▼
                     ┌────────────┐
                     │ CANCELLED  │  (Full refund to student wallet)
                     └────────────┘
```

**Flow:**
1. **Pending** — Student places the order; wallet is debited; canteen and parent are notified
2. **Accepted** — Canteen staff acknowledges the order with prep time estimate
3. **Preparing** — Food is being prepared
4. **Ready** — Food is done; student receives notification; 3-minute pickup reminder timer starts
5. **Picked Up** — Canteen staff verifies the token when the student collects food
6. **Cancelled** — Available at any stage before pickup; full refund issued to student wallet

**3-Minute Pickup Reminder:**
When an order reaches "ready" status, a background check runs every 60 seconds. If the order remains uncollected for 3+ minutes, the student receives up to 3 pickup reminder notifications.

---

## Security

SMEIC implements a comprehensive security model:

| Layer | Implementation |
|---|---|
| **SQL Injection** | All database queries use PDO prepared statements — zero string concatenation |
| **Cross-Site Scripting (XSS)** | All output escaped via `htmlspecialchars()` through the `e()` helper |
| **Cross-Site Request Forgery (CSRF)** | `bin2hex(random_bytes(32))` token per session, validated with `hash_equals()` |
| **Session Fixation** | `session_regenerate_id(true)` on every successful login |
| **Password Storage** | bcrypt hashing with `PASSWORD_BCRYPT` (cost 10) |
| **Session Cookie** | HttpOnly, SameSite=Lax, 4-hour lifetime, custom session name `SMEIC_SESSID` |
| **Security Headers** | X-Content-Type-Options, X-Frame-Options, X-XSS-Protection, Referrer-Policy, Permissions-Policy, HSTS, Content-Security-Policy |
| **File Upload** | MIME validation via `mime_content_type()`, `getimagesize()` check, max 4MB, filenames renamed with `uniqid()` |
| **Wallet Integrity** | `SELECT ... FOR UPDATE` row-level locks inside PDO transactions |
| **Access Control** | `require_role()` guard on every controller method |
| **Directory Protection** | `.htaccess` blocks direct access to config/, controllers/, logs/, etc. |
| **Rate Limiting** | Token verification limited to 5 attempts per 15-minute window |
| **Password Reset** | 48-char random tokens with 1-hour expiry |
| **Force Password Change** | All new accounts require password change on first login |
| **Audit Trail** | Every admin action logged with timestamp, action, and details |

---

## API Reference

### Page Routes (`?action=...`)

All page routes go through `public/index.php?action=<route>`.

**Authentication:**
| Route | Description |
|---|---|
| `login` | Login page (GET) / Authenticate (POST) |
| `logout` | Destroy session and redirect |
| `forgot-password` | Request password reset |
| `reset-password` | Set new password via token |
| `change-password` | Change current password |

**Admin:**
| Route | Description |
|---|---|
| `admin/dashboard` | KPI dashboard with charts |
| `admin/students` | Student list with search |
| `admin/student-save` | Create or update student |
| `admin/student-delete` | Soft-delete student |
| `admin/student-reset` | Reset student password |
| `admin/parents` | Parent list with search |
| `admin/parent-save` | Create or update parent |
| `admin/topup` | Wallet top-up form |
| `admin/orders` | Order list with filters |
| `admin/transactions` | Transaction list with filters |
| `admin/reports` | Summary reports |
| `admin/audit` | Admin action audit log |
| `admin/export` | CSV/PDF data export |

**Student:**
| Route | Description |
|---|---|
| `student/dashboard` | Balance, spending, active order |
| `student/menu` | Browse menu with category filters |
| `student/cart` | View and manage cart |
| `student/checkout` | Order confirmation |
| `student/orders` | Order history |
| `student/order-tracking` | Live order status timeline |
| `student/token` | Active pickup token |
| `student/transactions` | Wallet transaction history |
| `student/notifications` | Notification feed |
| `student/feedback` | Rate completed orders |

**Parent:**
| Route | Description |
|---|---|
| `parent/dashboard` | Wallets, children, spending |
| `parent/transfer` | Transfer funds to child |
| `parent/menu` | Browse canteen menu |
| `parent/preferences` | Send meal suggestions |
| `parent/child-orders` | Child order history |

**Canteen:**
| Route | Description |
|---|---|
| `canteen/dashboard` | Earnings, orders, top sellers |
| `canteen/orders` | Order management |
| `canteen/accept-order` | Accept with prep time |
| `canteen/mark-ready` | Mark order as ready |
| `canteen/mark-pickedup` | Mark order as picked up |
| `canteen/cancel-order` | Cancel with auto-refund |
| `canteen/scan-pickup` | Token verification form |
| `canteen/menu` | Menu CRUD |
| `canteen/daily-special` | Set daily special |
| `canteen/earnings` | Earnings reports |

### JSON API Endpoints (`public/api/`)

| Endpoint | Method | Auth | Description |
|---|---|---|---|
| `update-cart.php` | POST | Student | Add, update, or remove cart items |
| `transfer-funds.php` | POST | Parent | Atomic fund transfer to child |
| `check-notifications.php` | GET | Any | Unread count + latest notification |
| `mark-notification-read.php` | POST | Any | Mark notification(s) as read |
| `get-order-status.php` | GET | Any | Live order status |
| `check-pickup-reminders.php` | GET | Any | Dispatch pickup reminders |
| `mark-ready-pickup-reminder.php` | GET/POST | Any | Manual pickup reminder |

---

## Configuration

### `config/constants.php`

| Constant | Default | Description |
|---|---|---|
| `APP_NAME` | `SMEIC - School Canteen` | Application name |
| `BASE_URL` | `http://localhost/SMEIC/public` | Base URL; production must use HTTPS |
| `CURRENCY` | `Rs.` | Currency symbol (Nepali Rupee) |
| `SESSION_NAME` | `SMEIC_SESSID` | PHP session cookie name |
| `SESSION_LIFETIME` | `14400` (4 hours) | Session timeout in seconds |
| `TOKEN_LENGTH` | `6` | Pickup token digits |
| `TOKEN_EXPIRY_HOURS` | `24` | Token validity period |
| `TOKEN_VERIFY_MAX_ATTEMPTS` | `5` | Max token verification attempts |
| `TOKEN_VERIFY_LOCKOUT_SECONDS` | `900` | Lockout duration (15 minutes) |
| `PICKUP_REMINDER_AFTER` | `180` | Seconds before first reminder (3 min) |
| `PICKUP_REMINDER_MAX` | `3` | Maximum reminder notifications |
| `LOW_BALANCE_THRESHOLD` | `50` | Low balance warning threshold |

### Production environment

Set `SMEIC_ENV`, `SMEIC_BASE_URL`, `SMEIC_DB_HOST/NAME/USER/PASS`, and `SMEIC_SMTP_HOST/PORT/SECURE/USER/PASS/FROM` in the hosting provider's secret/environment settings. The application does not load `.env` files. Production startup fails closed unless the public HTTPS URL, database credentials, and SMTP settings are present; do not use the MySQL `root` account. Behind a TLS-terminating proxy, set `SMEIC_TRUSTED_HTTPS_PROXY=1` only if that proxy strips client-supplied forwarding headers and sets `X-Forwarded-Proto` itself. Configure the web server to populate `REMOTE_ADDR` with the verified client IP; the application does not trust `X-Forwarded-For` for rate limits.

---

## Troubleshooting

| Issue | Solution |
|---|---|
| "Database connection failed" | Ensure MySQL is running and `database.sql` was imported successfully |
| "Invalid login" | Verify the account credentials and reset a password through the database administrator |
| Page keeps redirecting | User has `force_password_change=1` — complete the change-password flow |
| "500 Internal Server Error" | Check `logs/php_error.log` for detailed error messages |
| PDF export downloads HTML file | Run `composer install` using the committed lockfile |
| Image upload fails | Grant write access to `public/assets/uploads/menu/` for the PHP/Apache service account only |
| Sidebar doesn't collapse on mobile | Use a modern browser; toggle button appears below 768px viewport width |
| Reset link not received | Check SMTP host, port, TLS mode, credentials, and application error logs; reset tokens are never written to logs |
| Force password change keeps redirecting | Set a new password through the protected change-password screen |

---

## Scalability

### Current Capacity (Single-Server LAMP)

| Metric | Value |
|---|---|
| Concurrent Users | 50-150 simultaneous sessions |
| Daily Active Users | 1,000-5,000 |
| Database Size | ~50 MB for 1 year at 500 students |
| Order Throughput | ~100 orders/min sustained |

### Scaling to 5,000+ Concurrent Users

| Upgrade | Technology |
|---|---|
| Web Server | PHP-FPM + Nginx (replacing Apache mod_php) |
| Session Storage | Redis (replacing PHP file sessions) |
| Real-time Updates | WebSocket / Server-Sent Events (replacing polling) |
| Database | MySQL read replicas for reports and analytics |
| Background Jobs | Redis/RabbitMQ queue for mail and reminders |

---

## Deployment

### Quick Deployment to Shared Hosting

1. Use PHP **8.5 or later**, a supported MySQL/MariaDB version, HTTPS, and Apache with `mod_rewrite`/`mod_headers` or equivalent server rules.
2. Set the web server document root to the repository's `public/` directory. Keep `config/`, `controllers/`, `database/`, `logs/`, `scripts/`, `vendor/`, and `.git/` outside the web root where possible. Do not rely on `.htaccess` if `AllowOverride` is disabled.
3. Create an empty database. Import `database.sql` with a temporary schema-administration account; it creates schema only and does not drop existing databases.
4. For an existing installation, run `scripts/migrate.php` from CLI with a dedicated temporary migration account. After migration, use only a runtime account with `SELECT`, `INSERT`, `UPDATE`, and `DELETE` privileges.
5. Run `composer install --no-dev --prefer-dist --optimize-autoloader` from the lockfile.
6. Configure `SMEIC_ENV`, `SMEIC_BASE_URL`, `SMEIC_DB_*`, and `SMEIC_SMTP_*` in the hosting provider's secret store. Never commit production credentials.
7. Create the first admin from CLI using `scripts/create_admin.php` and a unique password of at least 16 characters. Remove the one-time admin credential variables immediately afterward.
8. Configure HTTPS redirects at the web server/proxy, verify secure cookies and HSTS, and confirm private files and logs return 403/404.
9. Test mail-based password reset, admin login, all user roles, uploads, wallet transfers, order lifecycle, backups, and restore before public launch.

### Production Requirements

```
PHP 8.5+ with extensions: pdo_mysql, mbstring, gd, intl, fileinfo, dom, zip
MySQL 8.0+ or MariaDB 10.6+
Apache with mod_rewrite OR Nginx + PHP-FPM
HTTPS enabled
SMTP service with STARTTLS or SMTPS
```

---

## Contributors

<div align="center">

Developed with dedication and teamwork by:

| | Name | Role |
|---|---|---|
| <img src="https://img.shields.io/badge/Lead-Developer-blueviolet?style=for-the-badge" /> | **Mr. Krischal Pathak** | Frontend Developer |
| <img src="https://img.shields.io/badge/Backend-Developer-blue?style=for-the-badge" /> | **Mr. Rupesh Adhikari** | Backend Developer |
| <img src="https://img.shields.io/badge/Frontend-Developer-green?style=for-the-badge" /> | **Mr. Aryan Thapa** | Database Developer |
| <img src="https://img.shields.io/badge/Developer-coral?style=for-the-badge" /> | **Mrs. Jenisha Chaudhary** | Developer |

<br>

**SMEIC** — Built as a academic project, designed to production standards.

</div>

---

<div align="center">

If you found this project helpful, please give it a ⭐ on GitHub!

</div>
