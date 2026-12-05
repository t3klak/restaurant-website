# Fresh & Juicy – Restaurant Ordering Website

A full-stack restaurant ordering site built with PHP and MySQL for my Internet App Web Development module at TU Dublin.

![Homepage](screenshots/home.png)

## Features
- User registration and login, with passwords hashed using `password_hash`
- Role-based access: customers and an admin, using PHP sessions
- Menu browsing by category, with a cart and checkout
- Admin dashboard to add, edit and delete menu items and view orders
- Contact form that saves messages to the database
- Prepared statements throughout to prevent SQL injection

## Database
7 related MySQL tables: `users`, `categories`, `menu_items`, `cart`, `orders`, `order_items` and `contact_messages`, linked with foreign keys. The full schema is in [`restaurant_db.sql`](restaurant_db.sql).

## Screenshots

| Menu | Cart |
| --- | --- |
| ![Menu](screenshots/menu.png) | ![Cart](screenshots/cart.png) |

| Admin dashboard | Contact |
| --- | --- |
| ![Admin dashboard](screenshots/admin.png) | ![Contact](screenshots/contact.png) |

## Tech
PHP, MySQL, HTML, CSS, JavaScript. Runs locally with XAMPP.

## Run it locally
1. Install [XAMPP](https://www.apachefriends.org/) and start Apache and MySQL.
2. Copy this folder into XAMPP's `htdocs` folder.
3. In phpMyAdmin, create a database called `restaurant_db` and import `restaurant_db.sql`.
4. Go to http://localhost/restaurant

Demo logins:
- Admin: `admin` / `admin123`
- Customer: `demo` / `demo123`
