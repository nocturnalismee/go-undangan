# Legacy schema inventory

Source-level ERD and data dictionary for installer, migrator, and lazy runtime schema helpers. This describes the legacy baseline for rewrite planning; it is not a migration specification. Column types below are source declarations. Database foreign keys are generally absent, so relationships called out below are logical references inferred from names and queries, not enforced constraints. No production database was inspected.

## Data dictionary

The MySQL declarations are primary where a driver-specific variant exists. SQLite variants for Template Studio, reminders, and opt-outs are listed separately where their declared type/layout differs. Source paths and line numbers identify the DDL location.

### `apps`

Source: `app.go-undangan.id/install/index.php:41`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) UNIQUE NOT NULL
`slug` VARCHAR(60) UNIQUE DEFAULT NULL
`owner_name` VARCHAR(100) NOT NULL DEFAULT ''
`phone` VARCHAR(30) DEFAULT ''
`email` VARCHAR(150) DEFAULT ''
`is_active` TINYINT(1) DEFAULT 1
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `users`

Source: `app.go-undangan.id/install/index.php:55`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`username` VARCHAR(50) UNIQUE NOT NULL
`password` VARCHAR(255) NOT NULL
`role` ENUM('superadmin','admin') NOT NULL DEFAULT 'admin'
`app_id` VARCHAR(50) DEFAULT NULL
`last_login` TIMESTAMP NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `content`

Source: `app.go-undangan.id/install/index.php:68`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`section` VARCHAR(50) NOT NULL
`app_id` VARCHAR(50) NOT NULL DEFAULT 'default'
`data` LONGTEXT NOT NULL
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### `gallery`

Source: `app.go-undangan.id/install/index.php:80`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL DEFAULT 'default'
`filename` VARCHAR(255) NOT NULL
`caption` VARCHAR(500) DEFAULT ''
`sort_order` INT DEFAULT 0
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `rsvp`

Source: `app.go-undangan.id/install/index.php:93`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL DEFAULT 'default'
`name` VARCHAR(100) NOT NULL
`phone` VARCHAR(20) DEFAULT ''
`attendance` ENUM('hadir','tidak_hadir') NOT NULL
`guest_count` INT DEFAULT 1
`message` TEXT DEFAULT NULL
`show_in_wall` TINYINT(1) DEFAULT 1
`ip_address` VARCHAR(45) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `login_attempts`

Source: `app.go-undangan.id/install/index.php:110`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`ip_address` VARCHAR(45) NOT NULL
`attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `products`

Source: `app.go-undangan.id/migrate/index.php:49`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`name` VARCHAR(200) NOT NULL
`category` VARCHAR(50) DEFAULT ''
`subcategory` VARCHAR(100) DEFAULT ''
`price` DECIMAL(15,2) NOT NULL DEFAULT 0
`unit` VARCHAR(30) DEFAULT 'pcs'
`description` TEXT DEFAULT NULL
`is_active` TINYINT(1) NOT NULL DEFAULT 1
`track_stock` TINYINT(1) NOT NULL DEFAULT 0
`stock_qty` INT NOT NULL DEFAULT 0
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `product_photos`

Source: `app.go-undangan.id/migrate/index.php:66`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`product_id` INT NOT NULL
`filename` VARCHAR(255) NOT NULL
`sort_order` INT DEFAULT 0
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `cart_items`

Source: `app.go-undangan.id/migrate/index.php:78`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL
`product_id` INT NOT NULL
`quantity` INT NOT NULL DEFAULT 1
`added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `invoices`

Source: `app.go-undangan.id/migrate/index.php:90`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`invoice_number` VARCHAR(30) UNIQUE NOT NULL
`app_id` VARCHAR(50) NOT NULL
`invoice_date` DATE NOT NULL
`due_date` DATE DEFAULT NULL
`subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0
`discount` DECIMAL(15,2) NOT NULL DEFAULT 0
`total` DECIMAL(15,2) NOT NULL DEFAULT 0
`total_paid` DECIMAL(15,2) NOT NULL DEFAULT 0
`status` ENUM('Unpaid','Partial Paid','Paid','Overdue') NOT NULL DEFAULT 'Unpaid'
`notes` TEXT DEFAULT NULL
`created_by` VARCHAR(50) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `invoice_items`

Source: `app.go-undangan.id/migrate/index.php:111`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`invoice_id` INT NOT NULL
`product_id` INT DEFAULT NULL
`product_name` VARCHAR(200) NOT NULL
`category` VARCHAR(50) DEFAULT ''
`description` TEXT DEFAULT NULL
`quantity` INT NOT NULL DEFAULT 1
`unit` VARCHAR(30) DEFAULT 'pcs'
`unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0
`total_price` DECIMAL(15,2) NOT NULL DEFAULT 0
```

### `invoice_payments`

Source: `app.go-undangan.id/migrate/index.php:128`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`invoice_id` INT NOT NULL
`amount` DECIMAL(15,2) NOT NULL
`paid_date` DATE NOT NULL
`notes` VARCHAR(255) DEFAULT NULL
`created_by` VARCHAR(50) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `app_services`

Source: `app.go-undangan.id/migrate/index.php:142`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL
`service_type` ENUM('invitation','documentation','decoration','catering') NOT NULL
`invoice_id` INT DEFAULT NULL
`is_active` TINYINT(1) NOT NULL DEFAULT 0
`activated_at` DATETIME DEFAULT NULL
`activated_by` VARCHAR(50) DEFAULT NULL
`notes` TEXT DEFAULT NULL
```

### `web_portofolio`

Source: `app.go-undangan.id/migrate/index.php:161`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`title` VARCHAR(255) NOT NULL
`thumbnail` VARCHAR(255) DEFAULT NULL
`images` TEXT DEFAULT NULL
`description` TEXT DEFAULT NULL
`kategori` ENUM('wedding','engagement','birthday','others','web_invitation') NOT NULL DEFAULT 'wedding'
`nama_paket` VARCHAR(200) DEFAULT NULL
`lebar_dekor` VARCHAR(100) DEFAULT NULL
`is_published` TINYINT(1) NOT NULL DEFAULT 1
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `templates`

Source: `app.go-undangan.id/migrate/index.php:184`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`key` VARCHAR(100) NOT NULL
`base_template` VARCHAR(50) NOT NULL DEFAULT 'basic'
`name` VARCHAR(100) NOT NULL
`description` VARCHAR(500) DEFAULT ''
`preview` VARCHAR(500) DEFAULT ''
`preset` LONGTEXT DEFAULT NULL
`enabled` TINYINT(1) NOT NULL DEFAULT 1
`deleted_at` DATETIME DEFAULT NULL
`sort_order` INT NOT NULL DEFAULT 0
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### `web_blog`

Source: `app.go-undangan.id/migrate/index.php:214`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`title` VARCHAR(255) NOT NULL
`slug` VARCHAR(255) NOT NULL DEFAULT ''
`excerpt` VARCHAR(500) DEFAULT NULL
`content` LONGTEXT DEFAULT NULL
`thumbnail` VARCHAR(255) DEFAULT NULL
`category` ENUM('tips','inspirasi','wedding','promo','lainnya') NOT NULL DEFAULT 'lainnya'
`author` VARCHAR(100) NOT NULL DEFAULT 'Admin'
`status` ENUM('draft','published') NOT NULL DEFAULT 'draft'
`tags` VARCHAR(500) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### `invoice_stages`

Source: `app.go-undangan.id/migrate/index.php:251`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`invoice_id` INT NOT NULL
`stage_type` ENUM('dp','installment','final') NOT NULL DEFAULT 'dp'
`label` VARCHAR(100) NOT NULL DEFAULT 'DP'
`amount` DECIMAL(15,2) NOT NULL DEFAULT 0
`due_date` DATE DEFAULT NULL
`paid_at` DATETIME DEFAULT NULL
`midtrans_order_id` VARCHAR(100) DEFAULT NULL
`midtrans_snap_token` TEXT DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `slug_redirects`

Source: `app.go-undangan.id/migrate/index.php:288`.

```text
`old_slug` VARCHAR(60) NOT NULL PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `payment_attempts`

Source: `app.go-undangan.id/migrate/index.php:339`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`invoice_id` INT NOT NULL
`order_id` VARCHAR(64) NOT NULL
`amount` DECIMAL(15,2) NOT NULL
`snap_token` VARCHAR(255) DEFAULT NULL
`redirect_url` VARCHAR(500) DEFAULT NULL
`status` VARCHAR(30) NOT NULL DEFAULT 'created'
`payment_type` VARCHAR(50) DEFAULT NULL
`va_number` VARCHAR(100) DEFAULT NULL
`transaction_id` VARCHAR(100) DEFAULT NULL
`expires_at` DATETIME DEFAULT NULL
`raw_last` TEXT DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### `guests`

Source: `app.go-undangan.id/migrate/index.php:361`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) NOT NULL
`name` VARCHAR(100) NOT NULL
`phone` VARCHAR(20) DEFAULT ''
`group_name` VARCHAR(60) DEFAULT ''
`pax` INT NOT NULL DEFAULT 1
`token` CHAR(10) NOT NULL
`sent_at` DATETIME DEFAULT NULL
`opened_at` DATETIME DEFAULT NULL
`open_count` INT NOT NULL DEFAULT 0
`rsvp_id` INT DEFAULT NULL
`notes` VARCHAR(255) DEFAULT ''
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `rate_limits`

Source: `app.go-undangan.id/migrate/index.php:388`.

```text
`id` BIGINT AUTO_INCREMENT PRIMARY KEY
`bucket` VARCHAR(100) NOT NULL
`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
```

### `activity_log`

Source: `app.go-undangan.id/migrate/index.php:398`.

```text
`id` BIGINT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) DEFAULT NULL
`actor` VARCHAR(100) DEFAULT NULL
`action` VARCHAR(60) NOT NULL
`meta` TEXT DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `api_keys`

Source: `app.go-undangan.id/migrate/index.php:412`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) DEFAULT NULL
`name` VARCHAR(100) NOT NULL
`key_prefix` VARCHAR(16) NOT NULL
`key_hash` CHAR(64) NOT NULL
`scopes` VARCHAR(255) NOT NULL DEFAULT ''
`last_used_at` DATETIME DEFAULT NULL
`revoked_at` DATETIME DEFAULT NULL
`created_by` VARCHAR(50) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `webhook_endpoints`

Source: `app.go-undangan.id/migrate/index.php:428`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`app_id` VARCHAR(50) DEFAULT NULL
`kind` ENUM('webhook','google_sheets') NOT NULL DEFAULT 'webhook'
`url` VARCHAR(1000) NOT NULL
`secret` VARCHAR(80) NOT NULL
`events` VARCHAR(500) NOT NULL DEFAULT '*'
`is_active` TINYINT(1) NOT NULL DEFAULT 1
`failure_count` INT NOT NULL DEFAULT 0
`last_status` VARCHAR(30) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `webhook_deliveries`

Source: `app.go-undangan.id/migrate/index.php:443`.

```text
`id` BIGINT AUTO_INCREMENT PRIMARY KEY
`endpoint_id` INT NOT NULL
`event` VARCHAR(60) NOT NULL
`event_id` CHAR(36) NOT NULL
`payload` MEDIUMTEXT NOT NULL
`status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending'
`attempts` INT NOT NULL DEFAULT 0
`next_attempt_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
`last_http_code` INT DEFAULT NULL
`last_error` VARCHAR(500) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### `booking_forms`

Source: `app.go-undangan.id/migrate/index.php:463`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`slug` VARCHAR(60) NOT NULL
`name` VARCHAR(120) NOT NULL
`description` VARCHAR(500) DEFAULT ''
`intro_text` TEXT DEFAULT NULL
`success_text` TEXT DEFAULT NULL
`package_categories` VARCHAR(255) DEFAULT ''
`addon_categories` VARCHAR(255) DEFAULT ''
`dp_percent` INT NOT NULL DEFAULT 25
`max_per_day` INT NOT NULL DEFAULT 0
`fields` MEDIUMTEXT NOT NULL
`is_active` TINYINT(1) NOT NULL DEFAULT 1
`sort_order` INT NOT NULL DEFAULT 0
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### `bookings`

Source: `app.go-undangan.id/migrate/index.php:483`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`code` VARCHAR(20) NOT NULL
`form_id` INT NOT NULL
`status` ENUM('new','confirmed','dp_paid','paid','done','cancelled') NOT NULL DEFAULT 'new'
`customer_name` VARCHAR(120) NOT NULL
`phone` VARCHAR(20) NOT NULL
`phone2` VARCHAR(20) DEFAULT ''
`email` VARCHAR(150) DEFAULT ''
`event_date` DATE DEFAULT NULL
`event_time` VARCHAR(10) DEFAULT ''
`location` VARCHAR(400) DEFAULT ''
`maps_url` VARCHAR(1000) DEFAULT ''
`product_id` INT DEFAULT NULL
`package_name` VARCHAR(200) DEFAULT ''
`package_price` DECIMAL(15,2) NOT NULL DEFAULT 0
`addons` TEXT DEFAULT NULL
`total_estimate` DECIMAL(15,2) NOT NULL DEFAULT 0
`dp_amount` DECIMAL(15,2) NOT NULL DEFAULT 0
`data` MEDIUMTEXT DEFAULT NULL
`files` TEXT DEFAULT NULL
`payment_proofs` TEXT DEFAULT NULL
`admin_notes` TEXT DEFAULT NULL
`app_id` VARCHAR(50) DEFAULT NULL
`invoice_id` INT DEFAULT NULL
`source` VARCHAR(20) NOT NULL DEFAULT 'form'
`ip_address` VARCHAR(45) DEFAULT NULL
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
`updated_at` DATETIME DEFAULT NULL
```

### `promo_codes`

Source: `app.go-undangan.id/migrate/index.php:611`.

```text
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT
`code` VARCHAR(40) NOT NULL
`label` VARCHAR(120) NOT NULL DEFAULT ''
`discount_type` ENUM('fixed_price','amount','percent') NOT NULL DEFAULT 'fixed_price'
`value` DECIMAL(15,2) NOT NULL DEFAULT 0
`product_ids` VARCHAR(255) NOT NULL DEFAULT ''
`starts_at` DATETIME NULL DEFAULT NULL
`ends_at` DATETIME NULL DEFAULT NULL
`max_uses` INT NULL DEFAULT NULL
`max_uses_per_app` INT NOT NULL DEFAULT 1
`is_active` TINYINT(1) NOT NULL DEFAULT 1
`created_by` VARCHAR(100) NULL DEFAULT NULL
`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
`updated_at` DATETIME NULL DEFAULT NULL
```

Additional declaration at `app.go-undangan.id/includes/promo.php:31`:

```text
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT
`code` VARCHAR(40) NOT NULL
`label` VARCHAR(120) NOT NULL DEFAULT ''
`discount_type` ENUM('fixed_price','amount','percent') NOT NULL DEFAULT 'fixed_price'
`value` DECIMAL(15,2) NOT NULL DEFAULT 0
`product_ids` VARCHAR(255) NOT NULL DEFAULT ''
`starts_at` DATETIME NULL DEFAULT NULL
`ends_at` DATETIME NULL DEFAULT NULL
`max_uses` INT NULL DEFAULT NULL
`max_uses_per_app` INT NOT NULL DEFAULT 1
`is_active` TINYINT(1) NOT NULL DEFAULT 1
`created_by` VARCHAR(100) NULL DEFAULT NULL
`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
`updated_at` DATETIME NULL DEFAULT NULL
```

### `music_library`

Source: `app.go-undangan.id/migrate/index.php:647`.

```text
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT
`title` VARCHAR(120) NOT NULL
`artist` VARCHAR(160) NOT NULL DEFAULT ''
`category` VARCHAR(20) NOT NULL DEFAULT 'lainnya'
`file` VARCHAR(255) NOT NULL
`license` VARCHAR(40) NOT NULL DEFAULT ''
`license_url` VARCHAR(255) NOT NULL DEFAULT ''
`source_url` VARCHAR(255) NOT NULL DEFAULT ''
`enabled` TINYINT(1) NOT NULL DEFAULT 1
`sort_order` INT NOT NULL DEFAULT 0
`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
`deleted_at` DATETIME NULL DEFAULT NULL
```

### `studio_assets`

Source: `app.go-undangan.id/includes/template_studio.php:107`.

```text
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY
`name` VARCHAR(120) NOT NULL
`category` VARCHAR(30) NOT NULL DEFAULT 'other'
`tags` VARCHAR(255) NOT NULL DEFAULT ''
`source` ENUM('builtin','upload') NOT NULL DEFAULT 'upload'
`template` VARCHAR(40) NULL
`path` VARCHAR(255) NOT NULL
`mime` VARCHAR(40) NOT NULL DEFAULT ''
`width` INT UNSIGNED NOT NULL DEFAULT 0
`height` INT UNSIGNED NOT NULL DEFAULT 0
`bytes` INT UNSIGNED NOT NULL DEFAULT 0
`created_by` VARCHAR(80) NULL
`created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
`override_at` DATETIME NULL
`updated_at` DATETIME NULL
`deleted_at` DATETIME NULL
```

### `studio_layouts`

MySQL source: `app.go-undangan.id/includes/template_studio.php:133`.

```text
`template_key` VARCHAR(40) NOT NULL PRIMARY KEY
`draft` MEDIUMTEXT NULL
`draft_at` DATETIME NULL
`draft_by` VARCHAR(80) NULL
`published` MEDIUMTEXT NULL
`published_at` DATETIME NULL
`published_by` VARCHAR(80) NULL
```

SQLite source: `app.go-undangan.id/includes/template_studio.php:130` (`TEXT` columns).

### `followup_optouts`

Source: `app.go-undangan.id/includes/followup_reminders.php:101`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`contact_key` CHAR(32) NOT NULL
`ref_type` VARCHAR(10) DEFAULT NULL
`ref_id` INT DEFAULT NULL
`ref_label` VARCHAR(40) DEFAULT ''
`reason` VARCHAR(200) DEFAULT ''
`active` TINYINT(1) NOT NULL DEFAULT 1
`created_by` VARCHAR(50) DEFAULT NULL
`created_at` DATETIME DEFAULT NULL
```

### `billing_reminders`

Source: `app.go-undangan.id/includes/billing_reminders.php:142`.

```text
`id` INT AUTO_INCREMENT PRIMARY KEY
`ref_type` VARCHAR(10) NOT NULL
`ref_id` INT NOT NULL
`stage` VARCHAR(20) NOT NULL
`kind` VARCHAR(10) NOT NULL
`ref_label` VARCHAR(40) NOT NULL DEFAULT ''
`app_id` VARCHAR(50) DEFAULT NULL
`amount` DECIMAL(15,2) NOT NULL DEFAULT 0
`link` VARCHAR(500) DEFAULT ''
`message` TEXT
`status` VARCHAR(10) NOT NULL DEFAULT 'draft'
`for_date` DATE NOT NULL
`created_by` VARCHAR(50) DEFAULT NULL
`created_at` DATETIME DEFAULT NULL
`handled_by` VARCHAR(50) DEFAULT NULL
`handled_at` DATETIME DEFAULT NULL
```

## Declared indexes in create statements

This table lists indexes/constraints present in CREATE TABLE blocks. Later ALTER-added indexes are listed in the drift table above; there are generally no declared foreign keys.

| Table | Declared keys/indexes | Source |
| --- | --- | --- |
| `content` | UNIQUE KEY uq_section_app (section, app_id) | `app.go-undangan.id/install/index.php:68` |
| `gallery` | INDEX idx_app (app_id) | `app.go-undangan.id/install/index.php:80` |
| `rsvp` | INDEX idx_app (app_id) | `app.go-undangan.id/install/index.php:93` |
| `login_attempts` | INDEX idx_ip (ip_address); INDEX idx_time (attempted_at) | `app.go-undangan.id/install/index.php:110` |
| `product_photos` | INDEX idx_product (product_id) | `app.go-undangan.id/migrate/index.php:66` |
| `cart_items` | INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:78` |
| `invoices` | INDEX idx_app (app_id); INDEX idx_status (status) | `app.go-undangan.id/migrate/index.php:90` |
| `invoice_items` | INDEX idx_invoice (invoice_id) | `app.go-undangan.id/migrate/index.php:111` |
| `invoice_payments` | INDEX idx_invoice (invoice_id) | `app.go-undangan.id/migrate/index.php:128` |
| `app_services` | UNIQUE KEY uq_app_svc (app_id, service_type); INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:142` |
| `web_portofolio` | INDEX idx_kategori (kategori) | `app.go-undangan.id/migrate/index.php:161` |
| `templates` | UNIQUE KEY uq_key (key) | `app.go-undangan.id/migrate/index.php:184` |
| `web_blog` | UNIQUE KEY uq_slug (slug); INDEX idx_category (category); INDEX idx_status (status) | `app.go-undangan.id/migrate/index.php:214` |
| `invoice_stages` | INDEX idx_invoice (invoice_id); INDEX idx_type (stage_type) | `app.go-undangan.id/migrate/index.php:251` |
| `slug_redirects` | INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:288` |
| `payment_attempts` | UNIQUE KEY uq_order (order_id); INDEX idx_invoice (invoice_id) | `app.go-undangan.id/migrate/index.php:339` |
| `guests` | UNIQUE KEY uq_token (token); INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:361` |
| `rate_limits` | INDEX idx_bucket (bucket, created_at) | `app.go-undangan.id/migrate/index.php:388` |
| `activity_log` | INDEX idx_app (app_id, created_at); INDEX idx_created (created_at) | `app.go-undangan.id/migrate/index.php:398` |
| `api_keys` | UNIQUE KEY uq_hash (key_hash); INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:412` |
| `webhook_endpoints` | INDEX idx_app (app_id) | `app.go-undangan.id/migrate/index.php:428` |
| `webhook_deliveries` | INDEX idx_due (status, next_attempt_at); INDEX idx_endpoint (endpoint_id, created_at) | `app.go-undangan.id/migrate/index.php:443` |
| `booking_forms` | UNIQUE KEY uq_slug (slug) | `app.go-undangan.id/migrate/index.php:463` |
| `bookings` | UNIQUE KEY uq_code (code); INDEX idx_form_date (form_id, event_date); INDEX idx_status (status, created_at); INDEX idx_invoice (invoice_id) | `app.go-undangan.id/migrate/index.php:483` |
| `promo_codes` | PRIMARY KEY (id); UNIQUE KEY uq_promo_code (code) | `app.go-undangan.id/migrate/index.php:611` |
| `music_library` | PRIMARY KEY (id); UNIQUE KEY uq_music_file (file); KEY idx_music_list (deleted_at, enabled, sort_order) | `app.go-undangan.id/migrate/index.php:647` |
| `studio_assets` | UNIQUE KEY uq_path (path); KEY idx_cat (category, deleted_at) | `app.go-undangan.id/includes/template_studio.php:107` |
| `promo_codes` | PRIMARY KEY (id); UNIQUE KEY uq_promo_code (code) | `app.go-undangan.id/includes/promo.php:31` |
| `followup_optouts` | UNIQUE KEY uq_contact (contact_key) | `app.go-undangan.id/includes/followup_reminders.php:101` |
| `billing_reminders` | UNIQUE (ref_type, ref_id, stage) | `app.go-undangan.id/includes/billing_reminders.php:132` |
| `billing_reminders` | UNIQUE KEY uq_ref_stage (ref_type, ref_id, stage); INDEX idx_status (status, created_at) | `app.go-undangan.id/includes/billing_reminders.php:142` |

## Logical relationships


No broad FK graph is declared in the legacy DDL. These are logical references used by application queries; rewrite migrations should add explicit constraints only after lifecycle/delete behavior is decided.

- Tenant key: `apps.app_id` is referenced by `users.app_id`, invitation tables (`content`, `gallery`, `rsvp`, `guests`), `cart_items`, `invoices`, `app_services`, `activity_log`, `api_keys`, `webhook_endpoints`, `bookings`, and `billing_reminders`.
- Invitation: `guests.rsvp_id` points logically to `rsvp.id`; `rsvp.guest_id` is added later and points back to `guests.id`.
- Billing: `invoice_items`, `invoice_payments`, `invoice_stages`, and `payment_attempts` refer to `invoices.id`; `app_services.invoice_id` and `bookings.invoice_id` also refer to invoices. `invoice_items.product_id`, `product_photos.product_id`, `cart_items.product_id`, and `bookings.product_id` refer to products.
- Booking: `bookings.form_id` refers to `booking_forms.id`; webhook deliveries refer to `webhook_endpoints.id`.
- Redirects: `slug_redirects.app_id` maps an old slug to `apps.app_id`.
- Additional inline unique constraints include `apps.app_id`, `apps.slug`, `users.username`, and `invoices.invoice_number`. The complete declared index list appears above; ALTER-added indexes are included in the drift table. `webhook_deliveries.event_id` is not declared unique in the source DDL.

## Lazy DDL and schema drift

The installer is not the complete schema. `migrate/index.php` adds columns/indexes in numbered/idempotent steps, and runtime includes also create or alter schema on requests. The following are material drift points observed in source:

| Table / area | Later DDL or drift | Source location |
| --- | --- | --- |
| `apps` | invitation active/start/expiry fields; active default changes from `1` to `0`; `deleted_at`; tenant lifecycle indexes/updates. | `app.go-undangan.id/migrate/index.php:43-45,283-284` |
| `users` | role enum expands from installer `superadmin/admin` to `superadmin/admin/designer/client`, default `client`; `app_id` index. Runtime auth helper can also alter role. | `migrate/index.php:297,642`; `includes/auth.php:168-183` |
| `invoices` | remaining/event date/Midtrans token/promo code/public token fields; status gains `Cancelled`; due-date/promo indexes. Public token is also lazily added by billing helper. | `migrate/index.php:157,247,332-333,630`; `includes/billing.php:297-305` |
| `invoice_payments` | `source`, `reference`, and unique reference added after base create. | `migrate/index.php:334-335` |
| `products` | DP type/value, service type, invitation duration/package fields added after base create; package helper can lazily add `invitation_package`. | `migrate/index.php:243-244,315,325-327`; `includes/package.php:29-40` |
| `web_portofolio` | `is_published` is both in the current create statement and guarded as an ALTER for old installs; category enum expands. | `migrate/index.php:177,180` |
| `web_blog` | site and preview token columns are migrated and also lazily ensured by runtime helpers. | `migrate/index.php:235,240`; `includes/blog.php:24-58` |
| `rsvp` | hidden flag, guest ID, updated timestamp, app/date index. | `migrate/index.php:381-384` |
| `booking_forms` / `bookings` | form layout and terms; booking access token (unique), team brief. | `includes/booking.php:220-232`; `migrate/index.php:519,524,531` |
| `activity_log` | IP address and action/actor time indexes. | `migrate/index.php:571-573` |
| `templates` | category/tags/tier/new fields and composite catalog index. | `migrate/index.php:577-585` |
| `promo_codes` | Table is declared in migrator and recreated defensively by a runtime helper; invoices gain promo code/index. | `migrate/index.php:611,630`; `includes/promo.php:26-59` |
| `studio_assets` / `studio_layouts` | Created lazily; columns (`template`, `override_at`, `draft_base`, `published_base`) are added conditionally. MySQL and SQLite types differ. | `includes/template_studio.php:92-155` |
| `billing_reminders` / `followup_optouts` | Runtime-created with separate SQLite/MySQL definitions; absent from the base installer. | `includes/billing_reminders.php:129-162`; `includes/followup_reminders.php:92-113` |

Migration implication: fresh Laravel migrations should define the intended final schema once, with explicit ownership, indexes, uniqueness, and constraints. Do not reproduce request-time DDL or the historical intermediate state. The migration plan must separately decide which legacy semantics are retained or intentionally retired.

## Evidence limits

The source scan found 33 distinct table names in the installer, migrator, and runtime DDL covered here. The checked-out source cannot establish production-only manual changes, actual engine/version behavior, row counts, data quality, or whether a conditional migration has run on the live database. The target rewrite starts from an empty schema and does not import customer/payment records.
