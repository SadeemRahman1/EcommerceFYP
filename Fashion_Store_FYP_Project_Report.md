# Fashion Store E-Commerce Platform  
## Final Year Project Technical Report

**Document type:** System documentation and project description  
**System name:** Fashion Store (configurable; storefront presentation layer uses a distinct trade-dress label in the public header)  
**Implementation stack:** PHP (server-rendered), MySQL, Apache (XAMPP-compatible), HTML5, CSS3, JavaScript  

---

### Preface on report structure

The reference file named `Project_report` was not present in the project workspace at the time this document was produced. Accordingly, this report adopts a **conventional final-year project technical structure** commonly used in computing and software-engineering programmes: abstract; numbered chapters covering introduction, background, requirements, design, implementation, database specification, testing, and conclusions; followed by references and appendices. If your institution supplies a mandatory template, you may map each chapter below onto the required headings without altering the technical substance of the descriptions, which are derived solely from the current source tree and schema.

---

## Abstract

This report documents an end-to-end **web-based electronic commerce application** oriented toward fashion retail. The system provides a public catalogue with hierarchical categories, product detail pages with image galleries and stock-keeping variations, authenticated customer accounts with email verification, a shopping cart that persists in the database for signed-in users and in the session for guests, a checkout pipeline restricted to authenticated customers, and multiple payment modalities including cash-on-delivery and integration points for **Stripe** and **PayPal**. A separate **administrative console** supports catalogue maintenance, category management, order fulfilment workflows, and operational analytics. Persistence is implemented in **MySQL** (`ecommerce_platform`), with server-side logic in **PHP** using prepared statements for database access, **PHPMailer** for transactional email, and **Bootstrap 5** with **jQuery** for responsive layout and asynchronous interactions. The report analyses requirements, architectural decomposition, relational design including automated stock adjustment via database triggers, and practical deployment considerations including third-party dependencies.

**Keywords:** e-commerce, PHP, MySQL, session management, payment gateway, administrative dashboard, prepared statements.

---

## Table of contents

1. [Introduction](#1-introduction)  
2. [Background and enabling technologies](#2-background-and-enabling-technologies)  
3. [System analysis and requirements](#3-system-analysis-and-requirements)  
4. [System design](#4-system-design)  
5. [Implementation](#5-implementation)  
6. [Database specification](#6-database-specification)  
7. [Deployment, configuration, and dependencies](#7-deployment-configuration-and-dependencies)  
8. [Testing and validation strategy](#8-testing-and-validation-strategy)  
9. [Conclusions and future work](#9-conclusions-and-future-work)  
10. [References](#10-references)  
11. [Appendices](#11-appendices)

---

## 1. Introduction

### 1.1 Context and motivation

Electronic commerce has become the dominant channel for retail of apparel and accessories. Small and medium enterprises, as well as academic prototypes, frequently adopt the **LAMP-family** stack (Linux or Windows host, Apache, MySQL, PHP) because of its low cost of entry, mature tooling, and extensive hosting support. The present project implements a **full-stack fashion storefront** with a companion **back-office** module so that non-technical administrators can manage inventory and orders without modifying code.

### 1.2 Problem statement

Retailers require a unified system that: (i) presents merchandise in a navigable hierarchy; (ii) enforces **stock consistency** at the point of sale; (iii) distinguishes **customers** from **administrators** and protects administrative routes; (iv) supports **multiple payment methods**; and (v) provides **order lifecycle visibility** to both buyers and staff. The problem addressed by this implementation is the engineering of such a system using server-rendered PHP pages augmented by selective AJAX, backed by a normalised relational schema.

### 1.3 Aims and objectives

The primary objectives realised in the codebase are:

1. To provide a **public marketing and shopping interface** (home, listing, detail, cart).  
2. To implement **secure registration and login** with password hashing and **email verification** prior to full account use.  
3. To maintain a **shopping cart** with distinct behaviours for authenticated users (database-backed) and guests (session-backed).  
4. To support **checkout** with address capture, optional saved addresses, tax and shipping rules, and **coupon** application tracked in the database.  
5. To integrate **Stripe** (Payment Intents) and **PayPal** (REST-style flow in `payment/paypal-init.php`) alongside **cash on delivery** and **bank transfer** enumerations in the data model.  
6. To deliver an **admin panel** with dashboard metrics, product and category CRUD, and order management with customer notifications.  
7. To expose **JSON endpoints** under `api/` for cart updates, wishlists, mega-menu or search affordances, and administrative image operations.

### 1.4 Scope

**In scope:** catalogue browsing, reviews (approved subset visible), wishlists for logged-in users, notifications, customer dashboard and order list, invoice generation script, email sending via SMTP settings stored in the database, payment initiation and return URLs, inventory logging at the database layer.

**Out of scope or partially implemented in UI:** some customer sidebar links are placeholders (for example profile and address-book entries point to `#` in `customer/dashboard.php`); administrative notifications reference `customer/order-detail.php`, which is not present in the repository—order visibility is primarily through `customer/orders.php`. These boundaries should be acknowledged in viva or demonstration scripts.

### 1.5 Report organisation

Chapter 2 summarises technologies. Chapter 3 states functional and non-functional requirements inferred from behaviour. Chapter 4 presents architecture and design. Chapter 5 walks through modules by directory. Chapter 6 catalogues the relational model and server-side database objects. Chapters 7–9 cover deployment, testing, and conclusions.

---

## 2. Background and enabling technologies

### 2.1 Server-side platform

**PHP** is used in a conventional **page-controller** style: each user-facing URL corresponds to a script that includes shared configuration, executes queries, and emits HTML. The configuration entry point [`config/db_connection.php`](config/db_connection.php) initialises error reporting (currently verbose, suitable for development), **session** parameters (`httponly`, `use_only_cookies`), **timezone** (`Asia/Karachi`), and instantiates a **singleton** `Database` class wrapping **MySQLi** with UTF-8 (`utf8mb4`) character set.

### 2.2 Client-side platform

The storefront employs **Bootstrap 5.3** from a CDN, **Font Awesome 6**, **Google Fonts (Inter)**, **jQuery 3.6**, and project-specific assets [`assets/css/style.css`](assets/css/style.css) and [`assets/js/main.js`](assets/js/main.js). The administrative interface reuses Bootstrap and Font Awesome and adds **Chart.js** for analytics visualisation on [`admin/dashboard.php`](admin/dashboard.php).

### 2.3 Data persistence

**MySQL** hosts the schema defined in [`database/ecommerce.sql`](database/ecommerce.sql). The design employs **foreign keys**, **enumerated** payment and order states, **indexes** for frequent predicates, and advanced objects including **stored procedures**, **triggers**, and **views** for reporting and stock integrity.

### 2.4 External services

- **SMTP email** via **PHPMailer** (declared in [`composer.json`](composer.json) as `phpmailer/phpmailer`). Credentials and transport parameters are read from the `settings` table with fallbacks in code.  
- **Stripe** server API (`\Stripe\Stripe`, `PaymentIntent::create`) in [`payment/stripe-init.php`](payment/stripe-init.php) and verification in [`payment/stripe-success.php`](payment/stripe-success.php).  
- **PayPal** OAuth and order creation against `api-m.paypal.com` or sandbox equivalent in [`payment/paypal-init.php`](payment/paypal-init.php).

---

## 3. System analysis and requirements

### 3.1 Stakeholders

| Stakeholder | Interest |
|-------------|----------|
| **Guest visitor** | Browse catalogue, maintain session cart, register. |
| **Registered customer** | Verified login, database cart, checkout, orders, wishlist, reviews, notifications. |
| **Administrator** | Manage categories, products, images, orders, payment flags; view sales KPIs. |
| **System operator** | Configure SMTP, Stripe, PayPal, tax and shipping parameters via `settings`. |

### 3.2 Functional requirements (traceable to implementation)

| ID | Requirement | Primary realisation |
|----|-------------|---------------------|
| FR-1 | Display featured, new arrival, and best-selling products on the home page. | [`index.php`](index.php) queries `products` with flags `featured`, `new_arrival`, `best_seller` and aggregates reviews and sales. |
| FR-2 | Filter and search products. | [`product-list.php`](product-list.php); header search form posts to listing. |
| FR-3 | Show product detail with images, variations, related items, approved reviews. | [`product-detail.php`](product-detail.php) |
| FR-4 | Register with hashed password; verify email before login. | [`register.php`](register.php), [`verify-email.php`](verify-email.php), [`login.php`](login.php) |
| FR-5 | Role-based access: admin routes guarded. | [`admin/includes/admin-auth.php`](admin/includes/admin-auth.php) |
| FR-6 | Cart add/update/remove with stock validation. | [`api/cart-ajax.php`](api/cart-ajax.php), [`cart.php`](cart.php) |
| FR-7 | Checkout only when logged in; create `orders` and `order_items`. | [`checkout.php`](checkout.php) |
| FR-8 | Multiple payment paths post-order. | [`checkout.php`](checkout.php) redirects to `payment/stripe-init.php`, `payment/paypal-init.php`, or completes COD path. |
| FR-9 | Admin dashboard statistics and charts. | [`admin/dashboard.php`](admin/dashboard.php) |
| FR-10 | Admin order list, filters, status and payment updates. | [`admin/orders.php`](admin/orders.php) |

### 3.3 Non-functional requirements

- **Security:** prepared statements throughout `Database::query`; password verification via `password_verify`; admin re-validation against database role and `status`; session cookie `httponly`.  
- **Integrity:** triggers reduce `products.stock` on `order_items` insert and log `inventory_logs`; coupon usage increments `coupons.used_count`.  
- **Usability:** responsive Bootstrap layout; AJAX for cart count and wishlist without full page reload.  
- **Maintainability:** separation of `config/`, `includes/`, `admin/`, `customer/`, `api/`, `payment/`.  
- **Observability:** `logs/` directory creation in configuration; `error_log` calls in Stripe success handler.

---

## 4. System design

### 4.1 High-level architecture

The system follows a **three-tier** pattern:

1. **Presentation tier:** PHP templates interleaved with HTML; minimal use of a separate templating engine.  
2. **Application tier:** procedural PHP with helper functions (`sanitize`, `isLoggedIn`, `getCurrentUserId`, `db_get_rows`, etc.) colocated in `db_connection.php` and page scripts.  
3. **Data tier:** MySQL relational database with procedural SQL objects.

Client-side scripts call `api/*.php` endpoints returning **JSON**, constituting a lightweight **API sub-layer** for partial page updates.

### 4.2 Authentication and session design

Sessions store `user_id`, display name, email, and **role** (`customer` or `admin`). Login enforces **email_verified** for customers and **active** status. Optional **remember me** persists a token in the `users` table and a long-lived cookie. Administrative pages include `admin-auth.php`, which terminates the request with redirects if the session is absent, the role is not `admin`, or the database record is inactive.

### 4.3 Order and payment flow

Upon successful validation on [`checkout.php`](checkout.php), an **order header** and **line items** are inserted. For **Stripe** or **PayPal**, the order identifier is stored in `$_SESSION` and the user is redirected to the respective initiation script, which reads gateway keys from `settings`, interacts with the provider, and on success returns to `payment/*-success.php` to update `payment_status` and clear the cart when appropriate. For **COD** (and similarly classified immediate-completion methods in the same branch), the cart is cleared in application code and confirmation email may be sent.

### 4.4 Module decomposition

The logical modules are: **Configuration and persistence**, **Storefront**, **Authentication**, **Cart and checkout**, **Payments**, **Customer account**, **Administration**, **AJAX services**, and **Email subsystem**.

---

## 5. Implementation

### 5.1 Configuration and database access (`config/`)

[`config/db_connection.php`](config/db_connection.php) defines constants (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `SITE_URL`, currency, contact data), bootstraps the `Database` singleton, and provides:

- Typed **prepared statement** execution with dynamic binding for integers, doubles, strings, and blobs.  
- Convenience methods: `getRow`, `getRows`, `insert`, `update`, `delete`, `getCount`.  
- Global helpers `db_get_row`, `db_insert`, `db_update`, `db_delete`, `db_count`.  
- **Settings** accessors `getSetting` / `updateSetting` for feature flags and API keys.  
- **`sendEmail`:** constructs PHPMailer with SMTP parameters from settings, with fallback host defaults for Gmail-style deployments.  
- **`getCartCount`** and **`getNotificationCount`** for header badges.

### 5.2 Shared presentation (`includes/`)

[`includes/header.php`](includes/header.php) loads categories for a **mega-menu**, computes cart and notification counts, and renders the document head with CDN assets. [`includes/footer.php`](includes/footer.php) closes the layout and may include scripts for site-wide behaviour.

### 5.3 Storefront (`index.php`, `product-list.php`, `product-detail.php`)

- **Home:** hero banners (mix of remote and local imagery), sections for featured products with average rating from approved reviews, new arrivals, best sellers ordered partly by historical `order_items` quantities, and top-level category tiles.  
- **Listing:** category slug or search parameters drive SQL predicates against `products` joined with imagery subqueries.  
- **Detail:** loads a single active product, ordered **product_images**, grouped **product_variations**, related products from the same category, review statistics, and per-user review eligibility.

### 5.4 Authentication and lifecycle (`register.php`, `login.php`, `logout.php`, `verify-email.php`, `resend-verification.php`)

Registration stores **bcrypt** hashes (`password_hash` pattern implied by verification with `password_verify` in login). Verification tokens are emailed; login refuses unverified accounts and surfaces a resend path. Logout destroys the session.

### 5.5 Shopping cart (`cart.php`, `api/cart-ajax.php`)

Authenticated users manipulate rows in the **`cart`** table keyed by `user_id`, `product_id`, and nullable `variation_id`. Guests use `$_SESSION['cart']` keyed by composite keys. Actions include add, update quantity, remove, and merge-on-login patterns as implemented in the AJAX handler. Stock checks consult either **variation stock** or **product-level stock**.

### 5.6 Checkout (`checkout.php`, `order-success.php`)

Checkout **requires login**; otherwise redirect to `login.php` with a return URL. The script recomputes subtotal from the database cart, applies session-stored **coupon** discount capped by subtotal, applies a **free shipping threshold** (implemented as subtotal greater than 100 currency units in code, aligned with promotional copy), computes **tax** as ten percent of payable subtotal, and validates mandatory address fields. Immediately before insert, stock is revalidated. Order rows persist totals, addresses, and payment method. **Coupon usage** is inserted when a coupon session is present. **Order items** snapshot product name, variation text, quantity, and monetary line totals. Note: the `order_items.variation_id` column exists in the schema but the checkout insert path records variation only in `variation_details`; this is adequate for display but limits downstream analytics by variation identifier unless extended.

### 5.7 Payment scripts (`payment/`)

| File | Role |
|------|------|
| `stripe-init.php` | Creates Stripe PaymentIntent for `grand_total`; loads Stripe.js with publishable key. |
| `stripe-success.php` | Retrieves PaymentIntent, validates `succeeded`, updates order payment state, clears cart session keys. |
| `paypal-init.php` | Obtains OAuth bearer token, creates PayPal order, redirects buyer to approval URL. |
| `paypal-success.php` | Captures payment, updates local order. |
| `paypal-cancel.php` | User cancellation path. |

### 5.8 Customer area (`customer/`)

[`dashboard.php`](customer/dashboard.php) aggregates order counts, spend, wishlist size, pending fulfilment states, recent orders, and recent notifications; it marks unread notifications as read on view. [`orders.php`](customer/orders.php) supports filtering by status and order-number search. [`generate-invoice.php`](customer/generate-invoice.php) renders a **print-friendly HTML invoice** for an order belonging to the current user (`?id=` order primary key), with optional `download=1` to emit a `Content-Disposition` attachment for an `.html` file named from the order number.

### 5.9 Administration (`admin/`)

[`admin/login.php`](admin/login.php) authenticates administrators. [`admin/includes/admin-auth.php`](admin/includes/admin-auth.php) enforces access. Sidebar navigation ([`admin/includes/admin-sidebar.php`](admin/includes/admin-sidebar.php)) lists **Dashboard**, **Products**, **Categories**, and **Orders**. [`admin/product-form.php`](admin/product-form.php) and [`admin/products.php`](admin/products.php) manage the catalogue; [`admin/categories.php`](admin/categories.php) and [`admin/category-save.php`](admin/category-save.php) maintain the hierarchy. [`admin/orders.php`](admin/orders.php) implements filters, pagination, POST-based status updates with optional tracking numbers, GET-based payment status adjustments, customer **notifications**, and transactional email hooks for status changes. The admin dashboard includes a quick-action link to `coupons.php`, which is **not present** in the current file set; coupon records remain manageable via the database or a future admin screen.

### 5.10 AJAX and auxiliary APIs (`api/`)

Representative endpoints:

- **`cart-ajax.php`:** JSON responses for cart mutations.  
- **`wishlist-ajax.php`:** toggles wishlist membership in `wishlists`.  
- **`mega-menu-ajax.php`:** supports dynamic navigation or search suggestions.  
- **`set-primary-image.php` / `remove-product-image.php`:** administrative image management.  
- **`get-order-items.php`:** returns line items for order detail modals or similar UI.

### 5.11 Front-end assets (`assets/`)

Custom styling extends Bootstrap for brand-specific layout (promotional strip, header, product cards). JavaScript centralises AJAX base URLs and DOM updates for cart counters and interactive widgets.

---

## 6. Database specification

### 6.1 Principal entities

| Table | Purpose |
|-------|---------|
| `users` | Credentials, profile, role (`customer`/`admin`), verification and reset tokens, account status. |
| `categories` | Self-referential hierarchy via `parent_id`, slug, imagery, sort order, activation flag. |
| `products` | Merchandise facts: pricing, stock, merchandising flags, SEO fields, linkage to category. |
| `product_images` | Gallery rows with `is_primary` and `sort_order`. |
| `product_variations` | Size, colour, or other axes with per-variation stock and optional `price_adjustment`. |
| `cart` | Shopping basket lines for users (and optional `session_id` column for hybrid designs). |
| `orders` | Order header: monetary breakdown, enums for `payment_method`, `payment_status`, `order_status`, addresses, tracking. |
| `order_items` | Frozen line-level commercial data. |
| `coupons` / `coupon_usage` | Promotional configuration and redemption audit. |
| `reviews` | Ratings and moderation workflow (`pending`/`approved`/`rejected`). |
| `wishlists` | Many-to-many preference list with uniqueness on (`user_id`,`product_id`). |
| `notifications` | In-app messaging to customers. |
| `inventory_logs` | Stock movement audit trail. |
| `addresses` | Saved shipping profiles per user. |
| `settings` | Key-value configuration driving site and integration behaviour. |

### 6.2 Automated database behaviour

From [`database/ecommerce.sql`](database/ecommerce.sql):

- **Trigger `after_order_item_insert`:** decrements `products.stock` and writes `inventory_logs` for traceability.  
- **Trigger `after_coupon_usage`:** increments `coupons.used_count`.  
- **Procedures:** `GetProductWithRating`, `UpdateProductStock`, `GetSalesReport` (parameterised reporting).  
- **Views:** `product_reviews_summary`, `order_summary` for aggregated analytics.

### 6.3 Referential integrity

Foreign keys link orders to users (nullable for extensibility toward guest checkout), items to orders and products, reviews to products and users, and similar constraints across the graph, reducing orphan rows under normal delete policies.

---

## 7. Deployment, configuration, and dependencies

### 7.1 Host environment

Deploy under **Apache** with PHP **mysqli** and **session** extensions enabled. Import [`database/ecommerce.sql`](database/ecommerce.sql) into a MySQL 5.7+ or 8.x instance. Update [`config/db_connection.php`](config/db_connection.php) credentials and `SITE_URL` to match the virtual host.

### 7.2 Composer dependencies

[`composer.json`](composer.json) currently declares:

```json
{
    "require": {
        "phpmailer/phpmailer": "^7.0"
    }
}
```

**PHPMailer** is therefore the only PHP package formally managed by Composer in this snapshot.

### 7.3 Stripe PHP SDK gap

The payment scripts reference the **`\Stripe\Stripe`** class and **`\Stripe\PaymentIntent`**. The `vendor/` tree in this workspace **does not** contain `stripe/stripe-php`, and `composer.json` does **not** list Stripe. For a production deployment you must add the official SDK, for example:

```bash
composer require stripe/stripe-php
```

and commit the updated `composer.json` and `composer.lock` (and `vendor/`) or install on the server during deployment. Without this package, PHP will raise a class-not-found error when executing Stripe routes.

### 7.4 PayPal and cURL

PayPal integration uses direct **cURL** calls to PayPal REST endpoints; ensure the **curl** extension is enabled.

### 7.5 Content delivery dependencies

Bootstrap, Font Awesome, jQuery, Google Fonts, and Stripe.js are loaded from **CDNs**. Production deployments should consider **Subresource Integrity**, local bundling, or a privacy policy noting external dependencies.

### 7.6 Operational secrets

API keys for Stripe and PayPal and SMTP credentials are stored in **`settings`**. Restrict database access and rotate keys according to organisational policy. Development configuration in the repository enables verbose PHP errors; disable `display_errors` in production.

---

## 8. Testing and validation strategy

Recommended test categories:

1. **Unit-level:** pure functions such as price and tax computation (extracted or instrumented via temporary tests).  
2. **Integration:** order creation with concurrent cart updates; trigger correctness by asserting `products.stock` and `inventory_logs` rows before and after purchase.  
3. **Authentication:** boundary cases for unverified email, inactive accounts, and admin access denial for customer sessions.  
4. **Payment sandbox:** Stripe test cards and PayPal sandbox buyer accounts; verify `payment_status` transitions and idempotency on refresh of success URLs.  
5. **Security:** SQL injection attempts against search parameters (should fail safely when bound parameters are used consistently), XSS reflection checks on echoed fields (ensure `htmlspecialchars` on user-derived output).  
6. **UI regression:** responsive breakpoints for mega-menu and checkout multi-column forms.

Automated PHPUnit coverage is not present in the repository; introducing it would strengthen reproducibility for future iterations.

---

## 9. Conclusions and future work

The Fashion Store platform constitutes a **functionally rich** teaching and demonstration e-commerce system. It combines a conventional PHP architecture with a normalised schema, automated inventory maintenance, and dual payment-gateway flows. Email verification and administrative order notifications align the implementation with operational expectations of commercial systems.

**Future enhancements** may include: completing customer self-service pages linked from the dashboard sidebar; adding a dedicated **order detail** route consistent with notification links in `admin/orders.php` (which currently reference `customer/order-detail.php`, not shipped in this tree); implementing **`admin/coupons.php`** to match dashboard navigation; persisting `variation_id` on `order_items` for analytics; adding automated tests; declaring Stripe in Composer; centralising business rules (tax rate, shipping threshold) so they read exclusively from `settings` rather than hard-coded literals; and hardening production error handling and logging.

---

## 10. References

1. PHP Group. *PHP Manual: MySQLi* — secure database access patterns.  
2. Oracle / MySQL Documentation. *MySQL 8.0 Reference Manual* — triggers, views, and stored programs.  
3. Stripe, Inc. *Stripe API Reference: Payment Intents.*  
4. PayPal, Inc. *PayPal REST APIs: Orders v2.*  
5. Bootstrap Team. *Bootstrap 5 Documentation.*  
6. PHPMailer Project. *PHPMailer README and usage examples.*

(Use your institution’s required citation style for the final submission.)

---

## 11. Appendices

### Appendix A. Top-level directory structure (application scope)

```
config/           Global configuration and database singleton
database/         ecommerce.sql schema, seeds, procedures, triggers, views
includes/         header.php, footer.php, demo assets
assets/           css/, js/, images/
admin/            Back-office pages and includes (auth, sidebar, header)
customer/         Authenticated customer pages
api/              JSON AJAX endpoints
payment/          Gateway initiation and return/cancel handlers
logs/             Created at runtime for diagnostics (if used)
vendor/           Composer-managed PHP libraries (PHPMailer; extend for Stripe)
```

Third-party library sources under `vendor/` are excluded from pedagogical line counts but are required at runtime after `composer install`.

### Appendix B. Enumerated payment and order states (from schema)

- **`orders.payment_method`:** `cod`, `stripe`, `paypal`, `bank_transfer`  
- **`orders.payment_status`:** `pending`, `paid`, `failed`, `refunded`  
- **`orders.order_status`:** `pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`

### Appendix C. Sample seed accounts (from SQL; change in production)

The seed script inserts demonstration **admin** and **customer** rows with bcrypt-hashed passwords documented in the SQL comments (`password` example in file). Replace these credentials before any public deployment.

---

*End of report.*
