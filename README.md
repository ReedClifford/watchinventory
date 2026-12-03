# Watch Inventory

A mobile-first Laravel 12, Vue 3, Inertia 2, and Tailwind 4 inventory app. Watch records and users live in MySQL or MariaDB. Photos are stored on Laravel's local disk and served through the inventory app. Prices are in Philippine pesos.

## Run locally with XAMPP

Requires PHP 8.2 or newer with PDO MySQL, Composer, and Node.js 22.

1. Start **MySQL** from the XAMPP Control Panel. Start **Apache** if you want to use phpMyAdmin.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/) and create the `watch_inventory` database with collation `utf8mb4_unicode_ci` if it does not exist.
3. Run `composer install` and `npm install`. On a fresh checkout, copy `.env.example` to `.env` and run `php artisan key:generate`.
4. Set the `DB_*` values in `.env` for your MySQL account. The defaults match XAMPP's local database at `127.0.0.1:3306` with user `root` and a blank password. Then run `php artisan migrate`.
5. Create an admin and any viewer accounts using the commands below.
6. Run `npm run build` and `php artisan serve`, then open the URL Artisan prints. For frontend development, run `npm run dev` alongside Artisan.

## Create accounts

```powershell
php artisan inventory:user admin@example.com --role=admin
php artisan inventory:user viewer@example.com --role=viewer
```

Use your own email addresses. The command prompts for the display name and a password of at least 12 characters, with password entry hidden. Sign in using the account's email and password.

- **Admin** can add and edit watches, mark incoming watches as received, reserve or sell on-hand watches, release reservations, and download a PDF with stock totals and all watch records. **Reseller catalog** exports selected on-hand watches as a shareable PDF with photos and reseller prices. Enable PHP GD for photo thumbnails.
- **Viewer** can browse all four stock tabs and see watch photos, serial numbers, RFID tags, and reseller prices.
- **Guest** sees a read-only catalog with watch names, photos, stock status, ETA, reseller prices, and remarks. Use **Sign in** to open an account.

Reservations require the name of the person reserving. Marking a watch sold requires the buyer name. Only admins can see or edit these names and include them in PDF reports.

Marking an incoming watch as received records the current date in Manila and moves it to **On hand**. The original ETA is retained in the record. Serial numbers and RFID tags are optional and must be unique when provided.

Run the tests with `php artisan test`. The test suite uses in-memory SQLite via PDO SQLite.
