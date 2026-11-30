# QR Code Raftaar Project

Complete repository for the QR Code Raftaar WordPress project, including the live site, MySQL database dump (schema + data), documentation, and historical backups.

## Repository Structure

- `site/` — Full WordPress installation (`wp-admin`, `wp-includes`, `wp-content`, `wp-config.php`, custom `qr-project` plugin, themes, uploads, and helper scripts) copied from `C:\xampp\htdocs\QRCode`.
- `database/qrcode_live_backup.sql` — Full MySQL dump of the `qrcode` database (schema, data, routines, triggers, and events).
- `backup/` — Historical project backups and earlier SQL dumps.
- `*.docx` / `*.pdf` — Project and API documentation files.

## Local Setup (XAMPP)

1. Copy `site/` contents into `C:\xampp\htdocs\QRCode` (or your web root).
2. Create a MySQL database named `qrcode`.
3. Import `database/qrcode_live_backup.sql` into the `qrcode` database:
   ```bash
   mysql -h 127.0.0.1 -u root qrcode < database/qrcode_live_backup.sql
   ```
4. Update `site/wp-config.php` if your database host, username, or password differs from local XAMPP (`127.0.0.1`, `root`, empty password).
