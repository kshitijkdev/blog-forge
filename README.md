# Blog Forge — Setup Guide

## Prerequisites
- PHP 8.0+ with `pdo_pgsql` extension
- PostgreSQL 13+
- pgAdmin 4 (for DB setup)
- Apache/Nginx with PHP (XAMPP, WAMP, or Laragon on Windows)

---

## Step 1: Create the Database in pgAdmin

1. Open **pgAdmin 4**
2. Right-click **Databases** → **Create** → **Database**
3. Name it: `blogdb`
4. Click **Save**

---

## Step 2: Run the SQL Script

1. Click on `blogdb` in the left panel
2. Click the **Query Tool** (Shift+Alt+Q or Tools menu)
3. Open `setup_database.sql` (File → Open)
4. Press **F5** or click ▶ Run
5. You should see 5 tables created + seed data inserted

---

## Step 3: Configure PHP Connection

Edit `config.php`:

```php
define('DB_HOST',     'localhost');   // Your PostgreSQL host
define('DB_PORT',     '5432');        // Default PostgreSQL port
define('DB_NAME',     'blogdb');      // Database name
define('DB_USER',     'postgres');    // Your PostgreSQL username
define('DB_PASSWORD', 'YOUR_PASSWORD'); // ← Change this!
```

---

## Step 4: Run the App

### Using XAMPP / WAMP
1. Copy the `blog-app` folder into `htdocs/` (XAMPP) or `www/` (WAMP)
2. Start Apache + (PostgreSQL must be running separately)
3. Visit: `http://localhost/blog-app/`

### Using PHP's built-in server
```bash
cd blog-app
php -S localhost:8000
```
Then open: `http://localhost:8000/`

---

## File Structure

```
blog-app/
├── config.php          ← DB connection (edit password here)
├── style.css           ← Global black & orange theme
├── sidebar.php         ← Shared navigation
├── index.php           ← Dashboard
├── users.php           ← Users CRUD
├── blogs.php           ← Blogs CRUD
├── comments.php        ← Comments CRUD
├── subscribers.php     ← Subscribers CRUD
├── reactions.php       ← Reactions CRUD
└── setup_database.sql  ← Run this in pgAdmin
```

---

## Features per Table

| Feature | Description |
|---------|-------------|
| **Create** | Form with validation, success toast notification |
| **Read** | Paginated table with search + column filter |
| **Update** | Modal showing before/after diff, inline edit |
| **Delete** | Confirmation modal showing record to be deleted |

---

## Default Login (Seed Data)

All seed users have password: `password123`  
Usernames: `alice_writer`, `bob_dev`, `charlie_reads`, `diana_tech`, `evan_blogs`

> Note: Authentication is not implemented in this DB manager. 
> It's a direct admin interface for managing records.

---

## Troubleshooting

**"DB Connection failed"**  
→ Check PostgreSQL is running (port 5432)  
→ Verify credentials in `config.php`  
→ Ensure `pdo_pgsql` is enabled in `php.ini`

**Enable pdo_pgsql in PHP:**  
In `php.ini`, uncomment: `extension=pdo_pgsql`  
Then restart Apache.
