# Campus Marketplace

A second-hand buying and selling web application built with PHP, MySQL, and Bootstrap. Users can list products, browse listings, manage a cart, and complete orders through a clean, responsive interface.

---

## Student Information

| Field       | Value                    |
|-------------|--------------------------|
| Full Name   | Mohaisin Shahadu         |
| Student ID  | 5143144                  |
| Email       | mshahadu@algomau.ca      |

---

## Features

- **User authentication** — register, login, logout with session management
- **Product listings** — browse all active listings with category filtering and search
- **Product detail page** — view full description, images, seller info, and stock
- **Shopping cart** — add/remove items, adjust quantities
- **Checkout & orders** — place orders and view order history
- **Seller dashboard** — add and edit your own product listings
- **Admin panel** — manage all listings and users

---

## Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 8.2                           |
| Database   | MySQL / MariaDB 10.4 (via PDO)    |
| Frontend   | Bootstrap 5, Bootstrap Icons      |
| Server     | Apache (XAMPP)                    |

---

## Project Structure

```
marketplace/
├── admin/                  # Admin-only pages
│   └── index.php
├── assets/
│   ├── css/                # Custom stylesheets
│   ├── js/                 # Custom scripts
│   ├── scss/               # Source SCSS
│   └── img/                # Static images
├── includes/
│   ├── db.php              # PDO database connection
│   ├── header.php          # Shared page header / nav
│   └── footer.php          # Shared page footer
├── seller/                 # Seller dashboard pages
│   ├── index.php
│   ├── add_product.php
│   └── edit_product.php
├── index.php               # Home page (featured listings)
├── products.php            # Browse all listings
├── product.php             # Single product detail
├── cart.php                # Shopping cart
├── checkout.php            # Checkout flow
├── orders.php              # Order history
├── login.php               # Login page
├── register.php            # Registration page
├── logout.php              # Session logout
└── marketplace.sql         # Full database dump
```

---


### Steps

1. **Clone / copy the project** into your XAMPP web root:
   ```
   C:\xampp\htdocs\marketplace\
   ```


3. **Import the database:**
   - Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   - Click **New** and create a database named `marketplace`
   - Select the `marketplace` database, go to the **Import** tab
   - Choose `marketplace.sql` and click **Go**

4. **Configure the database connection** (if needed):
   - Open [includes/db.php](includes/db.php)
   - Update `DB_USER` and `DB_PASS` if your MySQL credentials differ from the defaults (`root` / empty password)

5. **Open the app** in your browser:
   ```
   http://localhost/marketplace/
   ```

### Default Credentials

If the SQL dump includes seed data, use those credentials. Otherwise, register a new account via the **Register** page.

---

## Usage

| Role   | Access                                                        |
|--------|---------------------------------------------------------------|
| Guest  | Browse listings and view product details                      |
| Buyer  | Register/login, add to cart, checkout, view orders            |
| Seller | All buyer features + add/edit your own product listings       |
| Admin  | Full access to manage all products and users via `/admin/`    |
