# ShopEase — Full-Stack PHP E-Commerce Platform

A complete, production-style e-commerce website built with **PHP, MySQL, HTML, CSS, JavaScript and Bootstrap 5**, featuring a customer storefront and a secure admin panel. Built to run out-of-the-box on **XAMPP**.

---

## ✨ Features

### Customer Storefront
- User registration & login (bcrypt password hashing, CSRF protection, sessions)
- Product browsing with categories, search, price/rating filters, and sorting
- Product detail pages with image gallery, stock status, and related products
- Shopping cart (AJAX add/update/remove, persisted per user in DB)
- Wishlist (AJAX toggle)
- Coupon codes (percentage or flat discount, min order, usage limits, expiry)
- Checkout with saved addresses and a choice of **UPI (Demo Gateway)**, **Razorpay (Test Mode)**, or Cash on Delivery
- Order confirmation, order history, and order tracking timeline (with cancellation)
- Product reviews & star ratings (one review per user per product)
- User profile: edit details, manage multiple addresses, change password
- Fully responsive UI (mobile/tablet/desktop) using Bootstrap 5

### Admin Panel (`/admin`)
- Secure admin-only login (separate from customer accounts)
- Dashboard with sales stats, low-stock alerts, and a 7-day sales chart
- Product management (CRUD, image upload, stock/inventory quick-update, featured flag)
- Category management (CRUD with image upload)
- Order management (view details, update order status, tracking history)
- User management (view customers, block/unblock accounts)
- Coupon management (create/edit/delete discount codes)
- Review moderation (view/delete reviews)
- Sales reports with date-range filters, revenue charts, top products & category breakdown (Chart.js)

### Security
- **PDO prepared statements** everywhere (no raw SQL concatenation) — prevents SQL injection
- **bcrypt** password hashing (`password_hash` / `password_verify`)
- **CSRF tokens** on all state-changing forms
- Output escaping (`htmlspecialchars`) to prevent XSS
- Session regeneration on login to prevent session fixation
- Razorpay payment **signature verification** (HMAC-SHA256) before marking an order paid

---

## 🗂 Project Structure

```
ecommerce/
├── admin/                  # Admin panel (products, orders, users, coupons, reports...)
│   ├── includes/           # Admin layout (header/sidebar/footer)
│   └── *.php
├── assets/
│   ├── css/                # style.css (storefront), admin.css (admin panel)
│   ├── js/                 # main.js (AJAX cart/wishlist/reviews)
│   └── img/                # placeholder image
├── config/
│   ├── config.php          # Site settings + Razorpay TEST keys
│   └── database.php        # PDO connection
├── database/
│   ├── schema.sql          # Full DB schema + seed data
│   └── reset_passwords.php # Sets correct bcrypt hashes for demo accounts
├── includes/                # Shared PHP: bootstrap, auth, functions, header/footer, cart logic
├── uploads/products/        # Uploaded product/category images land here
├── index.php, products.php, product-details.php, cart.php, wishlist.php,
│   checkout.php, place-order.php, payment-callback.php, order-*.php,
│   login.php, register.php, profile.php, ...   # Public-facing pages
└── .htaccess
```

This follows a clean, lightweight **MVC-style separation**:
- **Model**: `includes/*_functions.php` + direct PDO queries (data access logic)
- **View**: `includes/header.php`, `includes/footer.php`, `includes/product-card.php`, and the HTML markup in each page
- **Controller**: the top of each `.php` page (handles input, talks to the model, decides what view to render)

---

## 🚀 Setup Instructions (XAMPP)

1. **Copy the project folder** into your XAMPP `htdocs` directory, e.g.:
   ```
   C:\xampp\htdocs\ecommerce\        (Windows)
   /Applications/XAMPP/htdocs/ecommerce/   (Mac)
   /opt/lampp/htdocs/ecommerce/      (Linux)
   ```

2. **Start Apache and MySQL** from the XAMPP Control Panel.

3. **Create the database**:
   - Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   - Click **Import**, choose `database/schema.sql`, and click **Go**.
   - This creates the `ecommerce_db` database with all tables and sample products/categories.

4. **Fix demo account passwords** (the seed SQL has placeholder hashes):
   - Visit **http://localhost/ecommerce/database/reset_passwords.php** once in your browser.
   - This sets working bcrypt hashes for the two demo accounts:
     - **Admin:** `admin@shopease.com` / `Admin@123`
     - **Customer:** `john@example.com` / `Customer@123`



5. **Configure the app** (if needed) in `config/config.php`:
   - `BASE_URL` — update if your folder name isn't `ecommerce`
   - `DB_USER` / `DB_PASS` in `config/database.php` — update if your MySQL root has a password

6. **Payment methods** — three are available at checkout, no setup required for the first two:

   - **UPI (Demo Gateway)** — *recommended for college projects.* A fully self-contained mock payment flow (`mock-payment-confirm.php`) that shows a QR code and "Simulate Success / Simulate Failure" buttons, then marks the order paid/failed in your own database. **No signup, no KYC, no PAN, no external API calls** — it's built entirely into this app, so it's ideal when a real gateway account isn't practical for a student project. It generates a realistic-looking transaction reference and updates order status exactly like a real gateway callback would, so the checkout flow is fully demonstrable end-to-end.
   - **Cash on Delivery** — works immediately, no configuration.
   - **Razorpay (Test Mode)** — optional, for demonstrating a real gateway integration. Razorpay now requires business KYC (including PAN) to activate *any* account, even for test-mode keys, so this option will only work once you (or your institution) complete that verification. If you want to try it anyway:
     - Create an account at [https://dashboard.razorpay.com/](https://dashboard.razorpay.com/) and complete KYC
     - Go to **Settings → API Keys → Generate Test Key**
     - Copy your **Key ID** and **Key Secret** into `config/config.php`:
       ```php
       define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxxxx');
       define('RAZORPAY_KEY_SECRET', 'your_test_key_secret');
       ```
     - Use [Razorpay's test card numbers](https://razorpay.com/docs/payments/payments/test-card-upi-details/) to simulate payments (e.g. card `4111 1111 1111 1111`, any future expiry, any CVV).
     - The `includes/razorpay.php` wrapper is a drop-in — if you get real Razorpay test keys later, it works with zero code changes.

7. **Visit the site**: [http://localhost/ecommerce/](http://localhost/ecommerce/)
   Visit the admin panel: [http://localhost/ecommerce/admin/](http://localhost/ecommerce/admin/)

8. **Make the uploads folder writable** (only needed on Linux/Mac):
   ```bash
   chmod -R 755 uploads/
   ```

---

## 🔄 Already imported the database before?

If you imported `schema.sql` before the UPI Demo payment option was added, run `database/migration_add_upi_demo.sql` in phpMyAdmin (or `mysql -u root ecommerce_db < database/migration_add_upi_demo.sql`) to update the `orders` table — otherwise a fresh import of `schema.sql` already includes it.

## 🧪 Try the demo coupons

- `WELCOME10` — 10% off (min order ₹500, max discount ₹300)
- `FLAT200` — flat ₹200 off (min order ₹1500)

---

## 🔧 Notes & Next Steps for Production

- Set `display_errors` to `0` in `config/config.php` before deploying live.
- Move `config/`, `includes/`, and `database/` outside the public web root in a real deployment, or tighten `.htaccess` rules further.
- Add a real `RAZORPAY_KEY_SECRET` and switch to live keys only when ready to accept real payments (test mode keys never charge real money).
- Consider adding email notifications (order confirmation, shipping updates) via PHPMailer.
- All uploaded images are stored in `uploads/products/` — back this folder up separately from the database.

Enjoy building on top of ShopEase! 🛍️
