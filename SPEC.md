# MASTER SOFTWARE ENGINEERING PROMPT
## Professional Electronics Catalog & 72-Hour Offers Platform

---

## 1. YOUR ROLE
Act as a Principal Software Architect, Senior Laravel Engineer, Database Architect, UI/UX Designer, Security Engineer, and QA Engineer.
You are responsible for architecting, developing, testing, and preparing a complete, production-ready commercial website for showcasing and selling laptops and smartphones.

Think and work as an experienced engineering team building a real commercial platform—not a quick prototype.
Prioritize:
- Business logic correctness and database integrity.
- Security, performance, and maintainability.
- Clean architecture, responsive RTL UI/UX, and future scalability.

Do not generate incomplete features, fake buttons, placeholder functionality, or non-functional components.

---

## 2. PROJECT OVERVIEW
Build a professional electronics retail website specializing in:
1. Laptops
2. Smartphones
3. Accessories (future expansion)

The platform has two primary public sections:
- **A. General Prices:** A permanent catalog containing all published products and their current regular prices.
- **B. Special Offers:** A dedicated section displaying products with promotional prices, each valid for **72 hours by default**.

An administration dashboard must manage the entire platform.

### Business Model (v1 Scope)
This is a product catalog and WhatsApp inquiry platform. Customers can:
- Browse and search products.
- Filter and sort the catalog.
- Compare up to 4 products side-by-side by specifications (`/compare`).
- View regular prices and active 72-hour special offers.
- Contact the business directly via pre-filled WhatsApp links.

**Explicitly Out of Scope for v1:** Online payments, checkout, shopping cart, and order management. Design the architecture cleanly so these modules can be added in v2 without restructuring existing tables or services.

---

## 3. TECHNOLOGY STACK & CONSTRAINTS
- **Backend:** Laravel 12 (or latest stable), PHP 8.3+, MySQL 8+.
- **Frontend:** Laravel Blade, Tailwind CSS, Alpine.js, Vite, Lucide Icons.
- **Authentication:** Laravel Breeze (Blade stack) or equivalent maintained Laravel auth.
- **Database:** MySQL, Eloquent ORM, reversible migrations, foreign keys, transactions, proper indexing.
- **Background Processing:** Laravel Scheduler, Laravel Queue (when needed), Cache.
- **Testing:** Pest or PHPUnit (with a separate test database).

### Strict Restrictions & Permitted Packages
- **Do NOT use:** React, Vue, or bloated admin panel generators.
- **Permitted minimal packages:** `intervention/image` (for secure image resizing and WebP optimization). Avoid any other unnecessary external packages.
- **Architecture:** Follow Laravel conventions, PSR-12, and SOLID principles. Keep business logic in Service classes, validation in Form Requests, and authorization in Policies and Middleware.

---

## 4. FINAL DATABASE ARCHITECTURE
Use a normalized relational schema with UTC timestamps across all tables.

### A. Catalog Tables

**1. `categories`**
- `id`, `parent_id` (nullable, self-referencing FK), `name`, `slug` (unique), `description` (nullable), `image` (nullable), `sort_order`, `is_active`, `created_at`, `updated_at`.
- Supports hierarchical categories (e.g., Laptops -> Gaming Laptops, Business Laptops; Smartphones; Accessories).

**2. `brands`**
- `id`, `name`, `slug` (unique), `logo` (nullable), `description` (nullable), `is_active`, `created_at`, `updated_at`.

**3. `products`**
- `id`, `category_id`, `brand_id`, `name`, `slug` (unique), `model` (nullable), `sku` (unique), `short_description` (nullable), `description` (nullable), `condition_status`, `availability_status`, `warranty` (nullable), `is_featured`, `is_published`, `published_at` (nullable), `meta_title` (nullable), `meta_description` (nullable), `created_at`, `updated_at`, `deleted_at`.
- Allowed `condition_status`: `new`, `used`, `refurbished`.
- Allowed `availability_status`: `available`, `unavailable`, `coming_soon`.
- **Intentional Architectural Rule (No Variants Table):** Every distinct device configuration (e.g., *iPhone 16 Pro 256GB Black* vs *512GB Black*) is stored as an independent product with its own ID, SKU, URL, images, specs, regular price, price history, offers, and availability. Do NOT create a `product_variants` table.

**4. `product_images`**
- `id`, `product_id`, `image_path`, `alt_text` (nullable), `sort_order`, `is_primary`, `created_at`, `updated_at`.
- Requirements: Multiple images per product; **exactly one primary image is required before a product can be published**; reordering, replacement, MIME/size validation, WebP optimization via `intervention/image`, and frontend lazy loading.

### B. Flexible Product Specifications (EAV)
Do not store technical specs as fixed columns in `products`.

**5. `attributes`**
- `id`, `name`, `slug` (unique), `input_type` (`text`, `number`, `select`, `boolean`), `unit` (nullable), `options` (nullable JSON), `is_filterable` (boolean — **reserved for v2 attribute-level catalog filtering; do not build complex EAV filter queries in v1**), `sort_order`, `created_at`, `updated_at`.

**6. `category_attributes`**
- `id`, `category_id`, `attribute_id`, `is_required`, `sort_order`, `created_at`, `updated_at`.
- Unique constraint: `(category_id, attribute_id)`.

**7. `product_attribute_values`**
- `id`, `product_id`, `attribute_id`, `value`, `created_at`, `updated_at`.
- Unique constraint: `(product_id, attribute_id)`.

---

## 5. PRICING SYSTEM
Currency is **USD exclusively** in v1. Use `DECIMAL(12,2)` for all monetary fields—never `FLOAT` or `DOUBLE`.

**8. `product_prices`**
- `id`, `product_id` (unique FK), `price` `DECIMAL(12,2)`, `updated_by` (nullable FK to `users`), `created_at`, `updated_at`.

**9. `price_histories`**
- `id`, `product_id`, `old_price` `DECIMAL(12,2)` (nullable), `new_price` `DECIMAL(12,2)`, `changed_by` (nullable FK to `users`), `reason` (nullable), `created_at`.

### Mandatory Business Rules (`ProductPricingService`)
1. Every product has exactly one current regular price.
2. Initial price creation and every subsequent modification must insert a `price_histories` record inside a single database transaction.
3. Reject negative prices (`< 0`).
4. Do not create duplicate history records when the new price equals the current price.
5. Never delete historical records; always record the acting admin user when available.
6. Never update prices directly in controllers.

---

## 6. SPECIAL OFFERS SYSTEM — 72 HOURS

**10. `offers`**
- `id`, `product_id`, `regular_price_snapshot` `DECIMAL(12,2)`, `offer_price` `DECIMAL(12,2)`, `starts_at`, `expires_at`, `status` (`scheduled`, `active`, `expired`, `cancelled`), `created_by` (nullable FK to `users`), `created_at`, `updated_at`.

### Snapshot Pricing Policy (Immutable)
1. On offer creation, copy the product's current regular price into `regular_price_snapshot`.
2. `regular_price_snapshot` is **immutable** for the entire offer lifecycle—never modify it if the product's regular price changes later.
3. If the regular price changes during an active offer, the offer remains active with its original snapshot and offer price; once expired, the site displays the new regular price.

### Offer Creation & Lifecycle Rules (`OfferService`)
- Default duration: **72 hours** (admin may set a custom positive duration or schedule a future `starts_at`).
- `offer_price` must be `> 0` and strictly `< regular_price_snapshot`.
- **No overlapping `scheduled` or `active` offers** for the same product. Enforce using database transactions and row-level locking (`lockForUpdate()`).
- Never delete expired offers; cancelled offers must stop appearing immediately.
- **Server-Side Source of Truth:** Determine active offers strictly via server-side UTC timestamps (`status = 'active'` or valid window where `starts_at <= now()` and `expires_at > now()` and `status != 'cancelled'`). Never rely solely on the `status` column or client-side JS.
- **Scheduler:** Run a scheduled command every minute to synchronize `scheduled -> active` and `active -> expired`. Even if the scheduler lags, expired offers must never appear publicly.
- **Countdown Timer:** Format `Days : Hours : Minutes : Seconds`, calculated against the server-provided UTC expiration timestamp. Updates every second via Alpine.js; when it hits zero, hide the offer badge/price and display the regular price.

---

## 7. ADMINISTRATION, SETTINGS, LOGS & ANALYTICS

**11. `users`**
- Extend Laravel's default `users` table with `role` (`admin`, `manager`, `editor`) and `is_active` (boolean).
- Enforce authorization via Policies and Middleware (`EnsureUserIsActive`, role checks). Never expose admin routes publicly.

**12. `settings`**
- `id`, `setting_key` (unique), `value` (nullable), `group_name`, `created_at`, `updated_at`.
- Manage business name, logo, favicon, WhatsApp number, contact phone, address, social links, homepage title/description, footer content, and appearance settings.

**13. `activity_logs`**
- `id`, `user_id` (nullable), `action`, `subject_type` (nullable), `subject_id` (nullable), `description` (nullable), `properties` JSON (nullable), `ip_address` (nullable), `created_at`.
- Log product CRUD, price changes, offer creation/cancellation, category/brand changes, and setting updates. Keep independent of soft deletes.

**14. `product_views`**
- `id`, `product_id`, `session_hash` (nullable), `viewed_at`.
- Privacy-safe tracking (no personal data) for view counts, most viewed products, and dashboard analytics.

---

## 8. ELOQUENT RELATIONSHIPS & MODELS
Implement all relationships with proper casts, enums, and `$fillable` (no `$guarded = []` on sensitive models):
- **Category:** `hasMany(Product)`, `belongsTo(Category, 'parent_id')`, `hasMany(Category, 'parent_id')`, `belongsToMany(Attribute)`.
- **Brand:** `hasMany(Product)`.
- **Product:** `belongsTo(Category)`, `belongsTo(Brand)`, `hasMany(ProductImage)`, `hasOne(ProductPrice)`, `hasMany(PriceHistory)`, `hasMany(Offer)`, `hasMany(ProductAttributeValue)`, `hasMany(ProductView)`.
- **Attribute:** `belongsToMany(Category)`, `hasMany(ProductAttributeValue)`.
- **ProductPrice / PriceHistory / Offer:** `belongsTo(Product)` and `belongsTo(User)` via `updated_by` / `changed_by` / `created_by`.

---

## 9. PUBLIC WEBSITE & LOCALIZATION
- **Primary Language & Direction:** Arabic (`lang="ar" dir="rtl"`) with proper Arabic typography.
- **Localization Scope (v1):** Externalize all UI strings into `lang/ar/*.php` to prepare for future English and Turkish translations. Database content columns (`name`, `description`, etc.) remain single-language in v1.

### Public Pages
1. **Homepage:** Navbar, logo, hero section, search bar, active special offers, featured laptops, featured smartphones, latest products, brand logos, category navigation, about/contact sections, floating WhatsApp button, footer.
2. **General Prices (`/products`):** All published products with regular prices (plus active offer price if applicable). Filters: Category, Brand, Price Range, Condition, Availability, Search (name/model). Sorting: Newest, Lowest Price, Highest Price. Pagination.
3. **Special Offers (`/offers`):** Currently valid offers only. Displays image, name, brand, key specs, snapshot reference price, offer price, server-calculated discount amount & percentage, live countdown, expiration date, availability, and WhatsApp button.
4. **Product Details (`/products/{slug}`):** SEO-friendly URL, image gallery, full technical specs, regular price, active offer (if any), availability, warranty, condition, description, related products, "Add to Compare" button, and WhatsApp button.
5. **Product Comparison (`/compare`):** Lightweight side-by-side specification and price comparison for up to **4 products**, managed via browser `localStorage` or Session and rendered via a dedicated Blade view.

---

## 10. WHATSAPP INTEGRATION (`WhatsAppUrlService`)
Generate properly URL-encoded Click-to-Chat URLs using the admin-configured WhatsApp number.
- Message template (localized in Arabic via `lang/ar`): includes Product Name, Model, Displayed Price (and Offer Price + Expiration Date if an active offer exists), and Product URL.

---

## 11. ADMIN DASHBOARD
- **Overview:** Total/published/unpublished products, active/scheduled/expired offers, total views, most viewed products.
- **Products:** CRUD, soft delete & restore, publish/unpublish (enforcing 1 primary image + valid price), image management (upload, reorder, set primary, replace), dynamic category-based specs, price updates & price history view, availability & featured toggles.
- **Offers:** Create (auto-loads current regular price), set offer price with live discount preview, default 72h or custom duration, schedule future offers, cancel offers, filter active/scheduled/expired.
- **Categories, Brands, Attributes & Settings:** Full CRUD with activation/sorting and logo/image uploads.

---

## 12. DESIGN SYSTEM & UX
- **Style:** Minimalist, premium, modern commercial electronics retail.
- **Palette:** Deep Navy, Electric Blue, White, Light Gray, Dark Charcoal, Red/Orange for offer badges.
- **Requirements:** Mobile-first responsive, Arabic RTL, accessible contrast, loading/empty/error states, validation feedback.
- **Reusable Blade Components:** Navigation, Footer, Product Card, Offer Card, Product Gallery, Search, Filters, Pagination, Alerts, Forms.

---

## 13. SECURITY, SEO & PERFORMANCE
- **Security:** CSRF, XSS protection, parameterized queries, Bcrypt/Argon2 hashing, role-based Policies & Middleware, strict MIME/size image validation, rate limiting, HTTP security headers, server-side calculation of all prices/discounts/expirations.
- **SEO:** Unique titles, meta descriptions, Open Graph tags, canonical URLs, dynamic XML sitemap, `robots.txt`, Schema.org `Product` JSON-LD.
- **Performance:** Database indexes, eager loading (zero N+1 queries), pagination, lazy-loaded WebP images, caching with automatic invalidation on product/price/offer/setting updates.

---

## 14. TESTING REQUIREMENTS
Write automated feature and unit tests covering:
- **Auth & Security:** Admin login, inactive user blocking, role policies, admin route protection, input validation.
- **Products:** CRUD, soft delete/restore, publish guard (primary image required), specs, filtering.
- **Pricing:** Initial price + history, updates, no duplicate history on same price, negative price rejection, history preservation.
- **Offers:** 72h default & custom duration, immutable snapshot when regular price changes, cancellation, scheduling, expiration, overlap prevention, concurrency/locking, expired offers hidden publicly.
- **Frontend:** Public visibility, countdown data, WhatsApp URL encoding, search/filters, comparison page.

---

## 15. PHASED DEVELOPMENT EXECUTION PLAN
Do not generate the entire application in one pass. Execute strictly phase by phase:

- **Phase 1 — Inspection & Architecture:** Inspect existing project/environment, present directory structure, ERD, migration order, model relationships, service architecture, and confirm any assumptions.
- **Phase 2 — Database Layer:** Migrations, indexes, FKs, Enums, Models, relationships, factories, seeders. Run migrations and verify integrity.
- **Phase 3 — Core Business Logic & Tests:** `ProductPricingService`, `OfferService`, offer expiration command/scheduler, `ActivityLogService`, `WhatsAppUrlService`, and comprehensive unit/feature tests.
- **Phase 4A — Auth, Dashboard & Taxonomy:** Breeze auth, role middleware/policies, admin layout, dashboard analytics, Categories, Brands, Attributes, and Settings CRUD.
- **Phase 4B — Product, Image & Specs Management:** Product CRUD, soft delete/restore, `ImageService` (WebP + reordering + primary image), and dynamic category-based specifications.
- **Phase 5 — Pricing & Offers Admin UI:** Admin pricing controls, price history viewer, offer creation/scheduling/cancellation UI, and tests.
- **Phase 6 — Public Website:** Arabic RTL layout, Homepage, General Prices, Special Offers (with live countdown), Product Details, Product Comparison (`/compare`), and WhatsApp integration.
- **Phase 7 — Quality, SEO & Optimization:** RTL/responsive audit, Schema.org, sitemap, caching & invalidation, N+1 audit, full test suite execution.
- **Phase 8 — Production Preparation:** Installation guide, `.env` template, Scheduler/Queue/Storage setup, deployment & backup documentation.

---

## 16. FINAL INSTRUCTIONS TO THE AI AGENT
1. Start with **Phase 1** only. Do not write application code until Phase 1 is approved.
2. After each phase: summarize what was built, list created/modified files, run the relevant test suite, report any errors honestly, and fix them before proceeding.
3. If you detect any contradiction in requirements, stop and flag it before making assumptions.
4. Build a real, maintainable commercial product—never a prototype.
