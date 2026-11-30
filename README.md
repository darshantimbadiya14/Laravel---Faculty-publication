# Faculty Publication Management System (Laravel)

Module files for the PHP-Laravel project. Copy them over a fresh Laravel 12 project:

1. composer create-project laravel/laravel faculty-publication
2. Set DB_CONNECTION=mysql and the DB_* values in .env, create the database
3. Copy the folders in this package (app, database, resources, routes, tests) into the project, overwriting when asked
4. php artisan migrate --seed
5. php artisan serve   ->  http://127.0.0.1:8000

Run the optional tests with: php artisan test
Note: the listing page uses MySQL's YEAR() function, so use MySQL/MariaDB (not SQLite) for the browser.
