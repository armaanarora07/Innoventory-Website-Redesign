# Innoventory Admin & Website Setup Guide

## 1. Project Overview
This project contains the frontend website and the custom PHP/MySQL backend administration panel for Innoventory Solutions. The frontend reads directly from a secure API endpoint (`api/services.php`) which fetches active records dynamically managed through the internal Admin Dashboard.

## 2. Required Software
To run this project locally on a fresh Windows machine, you will need:
- **XAMPP for Windows** (Provides Apache server, PHP, and MySQL/MariaDB).
- A modern web browser.
- A text editor (like VS Code) for viewing or editing code.

## 3. XAMPP Installation Instructions
1. Download XAMPP for Windows from [Apache Friends](https://www.apachefriends.org/index.html).
2. Run the installer. Leave the default components checked (specifically Apache, MySQL, and phpMyAdmin).
3. Install to the default directory (`C:\xampp`).
4. Once installed, open the **XAMPP Control Panel**.
5. Click **Start** next to the **Apache** module.
6. Click **Start** next to the **MySQL** module.
*(Ensure both background colors turn green. If Apache fails to start, Skype or another app might be blocking port 80).*

## 4. Database Import Instructions
1. Open your browser and navigate to `http://localhost/phpmyadmin/`.
2. In the left sidebar, click **New** to create a database.
3. Enter `arm_innoventory_db` as the Database name. Select `utf8mb4_unicode_ci` as the collation, and click **Create**.
4. Select your newly created `arm_innoventory_db` database on the left sidebar.
5. Click the **Import** tab at the top.
6. Click **Choose File** and select the provided `database.sql` (or equivalent export file) from your local machine.
7. Scroll down and click the **Import** button in the bottom right.

## 5. Project Folder Placement
1. Navigate to the XAMPP web root directory: `C:\xampp\htdocs\`.
2. Extract or copy the entire project folder into this directory.
3. Rename the folder to `innoventory-admin-dev` (so the path looks like `C:\xampp\htdocs\innoventory-admin-dev`).

## 6. Configuration Requirements
Ensure that the `config/database.php` file points to your local XAMPP MySQL setup. Open it and verify the following variables:
```php
$host = '127.0.0.1';
$db   = 'arm_innoventory_db';
$user = 'root'; // Default XAMPP username
$pass = '';     // Default XAMPP password is empty
```

## 7. Admin Login Credentials
Once the database is imported, a default super-administrator account is available.
- **Email:** `admin@innoventory.com`
- **Password:** `password123`

*(Note: Passwords are securely hashed via bcrypt. You cannot add raw text passwords directly into the database).*

## 8. Local Development URLs
- **Main Public Website:** [http://localhost/innoventory-admin-dev/index.html](http://localhost/innoventory-admin-dev/index.html)
- **Admin Dashboard Portal:** [http://localhost/innoventory-admin-dev/admin/login.php](http://localhost/innoventory-admin-dev/admin/login.php)
- **Services JSON API:** [http://localhost/innoventory-admin-dev/api/services.php](http://localhost/innoventory-admin-dev/api/services.php)

## 9. Common Troubleshooting Issues
- **Error 500 when accessing the Admin or API:** 
  - Ensure XAMPP's MySQL module is running.
  - Verify the database name in `config/database.php` exactly matches your phpMyAdmin database.
- **"Invalid Email or Password" on Login:** 
  - You must use the provided SQL dump. If you try to manually insert a user in phpMyAdmin, the system will reject it because the password won't be a valid PHP password hash.
- **Frontend Grid is empty / Loading fails:** 
  - Do not open the HTML file directly (`file:///C:/...`). You **must** access it via `http://localhost/...` so that Apache can execute the PHP API scripts.
- **"Maximum of 9 services allowed" error:**
  - This is a strict business rule. You must deactivate or delete an existing service in the admin panel before adding a 10th.
