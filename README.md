<div align="center">

# ✨ IMPEKA

### Luxury Fashion Multivendor E-Commerce Platform for Indonesia

*Antique European luxury, modern commerce technology.*

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-Build-646CFF?style=for-the-badge&logo=vite&logoColor=white)
![REST API](https://img.shields.io/badge/REST_API-v6-0A0A0A?style=for-the-badge&logo=postman&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-B08D57?style=for-the-badge)

**Market:** 🇮🇩 Indonesia &nbsp;•&nbsp; **Currency:** IDR (Rp) &nbsp;•&nbsp; **Languages:** Bahasa Indonesia · English

</div>

---

## 📖 About

**Impeka** is a premium multivendor e-commerce platform for luxury women's fashion in Indonesia. It pairs a refined, editorial shopping experience with a full marketplace engine: an admin panel, vendor panel, customer storefront and REST APIs for the mobile apps.

Every part of the platform, from content and branding to payments and features, is managed from the admin panel. No code changes are needed to run the business day to day.

---

## 🌟 Key Features

### 🛍️ Storefront
- Luxury storefront themes with admin-controlled logos, colours, banners, pages and sections
- Product catalogue with categories, brands, size and colour variants and live stock
- Product videos, SEO fields, reviews, wishlist, compare and recently viewed
- Guest and registered checkout, coupons, flash deals and featured deals
- Order tracking, refund requests and customer support tickets
- Journal (blog) for editorials, styling guides and care advice

### 🏪 Multivendor Marketplace
- Vendor registration, shops, commission and withdrawals
- Dedicated vendor panel for products, orders, shipping and reports
- Retail, wholesale and auction business modules

### 🛠️ Admin Panel
- Orders, products, inventory, customers and promotions in one place
- 24+ analytics reports: sales, earnings, profit and loss, stock health, tax and customers
- Staff roles and custom permissions
- Multi-language with an in-app translation editor, and multi-currency
- SEO, sitemap, robots and analytics scripts (Meta Pixel, Google Analytics)

### 🚚 Shipping & Payments
- Courier module with live tracking webhooks and pluggable providers
- Multiple payment gateways plus offline payment methods
- Customer wallet, loyalty points and referral programme

### 🤖 AI
- AI product content generation
- AI shopping assistant for customers

### 📱 Mobile Ready
- REST API v6 for the customer, vendor and delivery apps

---

## 🗺️ Roadmap

| Phase | Focus | Highlights |
|:---:|---|---|
| **1** | 💎 Luxury Foundation | Bahasa Indonesia & IDR, Indonesian addresses, Xendit / Midtrans (QRIS, e-wallets, VA, cards), Indonesian couriers, size guide & product care details |
| **2** | 🔐 Trust & Experience | Product authenticity with serial numbers and QR verification, extended order statuses, WhatsApp notifications, exchanges, gift packaging, admin 2FA & audit log |
| **3** | 🧠 AI & Automation | Customer service, tracking, verification, inventory, analytics, marketing and fraud-monitoring agents; abandoned-cart reminders |
| **4** | 👑 Luxury Expansion | VIP membership tiers, birthday offers, limited-edition drops, gift cards, virtual stylist, international shipping |

Every new feature is admin-controlled and comes with mobile REST APIs.

---

## 🧰 Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12 (PHP 8.3+) |
| Database | MySQL |
| Modules | nwidart/laravel-modules (AI, Blog, Courier, Tax) |
| API Auth | Laravel Passport |
| Frontend | Blade themes, Vite |
| Queues | Laravel queues (database driver) + scheduler |
| Notifications | Email, SMS gateways, Firebase push |

---

## ⚙️ Requirements

- PHP **8.3** or higher, with the extensions Laravel requires
- MySQL 8 / MariaDB
- Composer 2
- Node.js 18+ and npm
- A web server (Apache or Nginx)

---

## 🚀 Getting Started

```bash
# 1. Clone the repository
git clone https://github.com/umer-farooq-dev/impeka.git
cd impeka

# 2. Install dependencies
composer install
npm install

# 3. Environment
cp .env.example .env
php artisan key:generate

# 4. Build assets and serve
npm run build
php artisan serve
```

**5. Run the web installer.** Create an empty MySQL database, open the `APP_URL` in your browser and follow the installer steps. It checks the server, saves the database connection, imports the base database and creates the admin account.

After installation, apply any pending updates with:

```bash
php artisan migrate
```

### 🔄 Queues & Scheduler (production)

Emails and push notifications run on queues. In `.env`:

```env
QUEUE_CONNECTION=database
```

Add one cron entry that runs every minute:

```cron
* * * * * php /path/to/impeka/artisan schedule:run >> /dev/null 2>&1
```

For servers with Supervisor, use the long-running workers in `installation/supervisor-workers.conf` and set `QUEUE_SCHEDULED_WORKER=false`.

For local development, `QUEUE_CONNECTION=sync` runs jobs inline without a worker.

---

## 📂 Project Structure

```
├── app/                 # Core application: models, controllers, services, repositories
├── Modules/             # AI, Blog, Courier and Tax modules
├── resources/
│   ├── views/           # Admin and vendor panel views
│   ├── themes/          # Storefront themes
│   └── lang/            # Translation files
├── routes/
│   ├── admin/           # Admin panel routes
│   ├── vendor/          # Vendor panel routes
│   ├── web/             # Storefront routes
│   ├── rest_api/v6/     # Mobile REST API routes
│   └── payment/         # Payment gateway routes
├── database/            # Migrations and seeders
├── public/              # Public assets
└── tests/               # Unit and feature tests
```

---

## 🧪 Testing

```bash
php artisan test
```

---

## 📜 License

Released under the [MIT License](LICENSE).

<div align="center">

**IMPEKA** · Crafted for timeless elegance

</div>
