# BREW CO. — Dynamic QR Digital Menu & Admin System

A full-stack Native PHP + MySQL digital coffee shop menu and management dashboard built for the **VioletPro Virtual Work Experience (December 2026 — Task 2)**.

Customers view a responsive QR menu backed live by MySQL, while authenticated administrators sign in to manage categories, menu items, availability toggles, image uploads, and their admin profile from a clean Pure-CSS admin panel.

---

## Features

### Customer QR Menu (`index.php`)
- **Live MySQL Synchronization:** Displays active categories and items directly from MySQL via a single `INNER JOIN` query (avoiding N+1 loops).
- **Responsive BREW CO. Design:** Mobile-first single column (`< 768px`) -> 2-column CSS Grid on tablet (`>= 768px`) -> multi-column CSS Grid on desktop (`>= 1024px`).
- **Automatic Visibility Rules:**
  - Inactive categories are hidden along with all of their items (`BR-1`).
  - Active categories with zero active items are automatically hidden (`BR-3`).
  - Inactive items are excluded from the customer view (`BR-4`).
  - Clean empty-state fallback message when no active menu items exist.

### Admin Dashboard & Management (`/admin/`)
- **Admin Authentication (`admin/login.php`, `admin/logout.php`):**
  - Session-based login protecting all `/admin/*` management routes while keeping the customer menu (`index.php`) public.
  - Secure `POST` + CSRF logout endpoint clearing session data and expiring session cookies cleanly.
- **Edit Profile (`admin/profile.php`):**
  - Update the logged-in admin's name and unique email address with immediate topbar session sync.
  - Optional password change requiring current password verification (`password_verify()`), `>= 8`-character confirmation, and `password_hash()` storage (leaving password fields blank preserves the existing hash).
- **Live KPI Dashboard (`admin/index.php`):** Displays 4 real-time MySQL metrics (`Total Categories`, `Active Categories`, `Total Items`, `Active Items`) plus Quick Actions.
- **Categories Management (`admin/categories.php`, `admin/category-form.php`):**
  - Table listing all categories (active & inactive) with icon previews and live `LEFT JOIN` item counts.
  - Add & Edit form with case-insensitive duplicate-name checks and allowlisted icon selection (`coffee`, `cup-soda`, `cookie`).
  - One-click Activate/Deactivate status toggling (`BR-1`).
  - Delete protection (`BR-2`): blocks deletion with a clear error banner when items are still assigned (enforced in both PHP and MySQL `ON DELETE RESTRICT`).
- **Items Management (`admin/items.php`, `admin/item-form.php`):**
  - Joined listing with item thumbnails, descriptions, category names (highlighting inactive parent categories), `$X.XX` price formatting, and category filter (`?category_id=`).
  - Add & Edit form with category assignment, validation (`BR-5`: required name, category check, price formatting, optional description), and safe image upload (`BR-6`).
  - **Image Upload & Cleanup (`BR-6`):**
    - Accepts only real `JPG`, `PNG`, and `WEBP` images (`<= 2 MB`), verified by binary MIME inspection (`finfo`).
    - Saves uploads with randomized filenames inside `assets/uploads/`.
    - Edit mode previews the existing image and preserves it if no new file is uploaded; replaces old uploaded files after DB update succeeds; leaves seeded `assets/images/` assets untouched.

---

## Tech Stack

- **Backend:** Native PHP 8.2+ (`declare(strict_types=1);`)
- **Database:** MySQL (InnoDB, `utf8mb4`) via PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false`)
- **Frontend:** Semantic HTML5 & Pure CSS3 (`Plus Jakarta Sans` + custom CSS variables)
- **Icons:** Inline Lucide SVGs (`renderCategoryIcon()` allowlist)

---

## Security & Engineering Practices

- **Session Authentication & Password Security:** Bcrypt hashing (`password_hash()` / `password_verify()`), `HttpOnly` + `SameSite=Lax` session cookies, `session_regenerate_id(true)` on login and password change, `POST` + CSRF logout, and session-scoped profile updates (`$_SESSION['admin']['id']`).
- **SQL Injection Prevention:** PDO prepared statements (`prepare()` / `execute()`) for every parameterized query and mutation.
- **XSS Prevention:** Strict output escaping (`e()` wrapping `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) on every database value rendered in HTML.
- **CSRF Protection & PRG Pattern:** Every state-changing action (create, update, toggle active, delete) runs over `POST`, verifies session CSRF tokens (`random_bytes()` + `hash_equals()`), and follows Post/Redirect/Get (`redirect()` + `exit`) with one-time flash banners.
- **Safe File Uploads:** Binary MIME verification (`finfo_open(FILEINFO_MIME_TYPE)`), strict size cap (`2 MB`), randomized filenames, and path-traversal guards inside `deleteUploadedImage()`.
- **Clean Architecture:** Shared database configuration (`config/`), shared layout shell & helpers (`includes/`), separate customer vs admin stylesheets (`css/`), and schema/seed SQL (`database/`).

---

## Project Structure

```text
brew-co-system/
├── .gitignore
├── README.md
├── index.php                     # Public dynamic QR menu
├── admin/
│   ├── index.php                 # Admin KPI Dashboard
│   ├── login.php                 # Admin session login page
│   ├── logout.php                # Admin logout endpoint (POST + CSRF)
│   ├── profile.php               # Edit logged-in admin details & password
│   ├── categories.php            # Categories list, toggle active & protected delete
│   ├── category-form.php         # Add / Edit category form
│   ├── items.php                 # Items list, category filter, toggle active & delete
│   └── item-form.php             # Add / Edit item form + safe image upload
├── assets/
│   ├── images/                   # Seeded menu & hero images
│   │   ├── americano.jpg
│   │   ├── chocolate-cookie.jpg
│   │   ├── header-banner.jpeg
│   │   ├── iced-coffee.jpg
│   │   ├── latte.jpg
│   │   └── matcha-latte.jpg
│   └── uploads/                  # Runtime uploaded item images (gitignored except .gitkeep)
│       └── .gitkeep
├── config/
│   └── database.php              # PDO MySQL connection
├── css/
│   ├── menu.css                  # Customer QR menu responsive styles
│   └── admin.css                 # Admin panel & login responsive styles
├── database/
│   └── schema.sql                # Schema (users + categories + items) & Brew Co. seed data
└── includes/
    ├── helpers.php               # e(), icons, session, auth, CSRF, flash, redirect, upload helpers
    ├── admin-header.php          # Shared admin sidebar, user/logout topbar & flash banner
    └── admin-footer.php          # Shared admin footer closing tags
```

---

## Local Setup & Run Instructions

### Prerequisites
- **PHP 8.2+** (or XAMPP PHP available in your `PATH`)
- **MySQL / MariaDB** (e.g., via XAMPP Control Panel)

### Steps
1. **Clone the repository** and enter the project directory:
   ```powershell
   git clone https://github.com/mohammad-ali-hoteit/brew-co-qr-menu-php.git brew-co-system
   cd brew-co-system
   ```
2. **Start MySQL** (and **Apache** to access phpMyAdmin) from the **XAMPP Control Panel**.
3. **Import the database schema & seed data:**
   - Open `http://localhost/phpmyadmin`.
   - Click **Import**, select `database/schema.sql`, and click **Go**.
   - Confirm `brew_co_menu` is created with `1` seeded admin user, `3` categories, and `5` seeded items.
4. **Check database configuration:**
   - Open `config/database.php` and verify the defaults match your local MySQL setup (`127.0.0.1`, port `3306`, database `brew_co_menu`, user `root`, empty password).
5. **Run the PHP development server** directly from the project root:
   ```powershell
   php -S localhost:8000
   ```
6. **Open in your browser:**
   - **Customer QR Menu:** `http://localhost:8000`
   - **Admin Login / Dashboard:** `http://localhost:8000/admin/login.php` *(or `http://localhost:8000/admin/index.php`)*
   - **Default Demo Admin Credentials:**
     - **Email:** `admin@brewco.com`
     - **Password:** `admin123` *(can be changed anytime inside **Edit Profile**)*
