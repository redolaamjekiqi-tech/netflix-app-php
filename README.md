# Netflix App (PHP + MySQL)

A Netflix-style movie browsing app with a secure user login and registration system.

## Features
- User registration and login with PHP and MySQL
- Passwords hashed with `password_hash` / `password_verify`
- SQL injection protection with prepared statements
- CSRF protection and session ID regeneration after login
- Browse movies by category, search by title, and filter by genre
- Watch trailers in a modal window
- "Continue Watching" row saved in the browser (localStorage)
- Responsive design

## Technologies
PHP, MySQL, HTML, CSS, JavaScript

## How to run
1. Install [XAMPP](https://www.apachefriends.org/) and start Apache and MySQL.
2. Import `database.sql` in phpMyAdmin.
3. Copy `app.php` and `movies.html` into `htdocs/netflix`.
4. Open `http://localhost/netflix/app.php`.

## Author
Redola Mjekiqi
