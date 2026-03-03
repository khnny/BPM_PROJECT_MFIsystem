# MFI System – Setup

- **schema.sql** – Import this in phpMyAdmin (database `mfi_system`) to create tables and the default admin user (admin / admin123).  
  File location: `../web_app/config/schema.sql`
- **generate_hash.php** – Run `php generate_hash.php` to output a bcrypt hash for the default password (e.g. for fixing admin password in DB).

## Client portal (customer side)

- **customer_schema.sql** – Run in phpMyAdmin to add a `password` column to the `clients` table.
- **set_default_client_password.php** – Run once to set the default password **client123** for all clients who don’t have a password yet.  
  - Command line: `php set_default_client_password.php` (from the `setup` folder).  
  - Or open in browser: `http://localhost/mfi-system/setup/set_default_client_password.php`
- Customer portal URL: `http://localhost/mfi-system/customer/`  
  Clients sign in with **client code** (e.g. CLI-001) and password **client123** (if the default was set).
