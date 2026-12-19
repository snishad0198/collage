# Nishad Inter College — Web Portal & School CRM

Full-stack PHP and MySQL web portal, admissions management system, and school CRM built for **Nishad Inter College** (Vidya Nagar, Civil Lines, Basti, U.P.).

**Live Site:** https://collage-snishad.site.je/

## What Is Included

- **Public Portal**: Academic wings (Nursery to 12th, U.P. Board & ITI), streams, faculty directory, infrastructure showcase, photo gallery, notices & ticker, blog/news, fee structure, downloads, online student verification, and admission/contact forms.
- **Admin & School CRM (`/admin`)**: Dashboard, lead pipeline CRM, admissions desk with CSV export, student directory, fee ledger & receipts, daily attendance, CMS management (hero, pages, notices, blogs, gallery, faculty, navigation, settings), and database SQL backup export.
- **Security & Analytics**: Built-in CSRF protection, rate limiting, SQLi/XSS/LFI request shield, IP blocklist, audit logs, and first-party visitor analytics.
- **One-Step Web Installer (`/install`)**: Browser-based setup for Site URL, MySQL credentials, schema/seed import, and superadmin creation — automatically locks `/install` and `/install.php` once completed.

## Tech Stack

- **Backend**: PHP 8.0+ (PDO MySQL, no framework dependencies)
- **Database**: MySQL 5.7 / 8.0 or MariaDB
- **Frontend**: Vanilla HTML, CSS, JavaScript
- **Server**: Apache / LiteSpeed (`.htaccess` clean URLs included)

## Quick Hosting Setup

1. Upload and extract the source files to your web root (e.g. `public_html/`) or a subfolder.
2. Create an empty MySQL database and user in your hosting panel (cPanel / Hostinger / Plesk) or local MySQL.
3. Open `https://yourdomain.com/install` in your browser.
4. Enter your Website URL, MySQL database details, and admin account credentials, then click **Install Website & Database**.
5. Once finished, `/install` is permanently locked for everyone and the site is ready to use.

---

## Ownership & Usage Terms

This project was designed and built entirely by **Shiva Nishad**.

- **All Rights Reserved.**
- **No commercial use is permitted.** You may not sell, resell, license, redistribute, or use this codebase or any part of it for commercial purposes without explicit written permission from the author.

---

## Web Development Inquiries

Available for custom websites, web applications, and school/business portals:

- **Instagram**: [@snishad.me_](https://instagram.com/snishad.me_)
- **Email**: [snishad01985@gmail.com](mailto:snishad01985@gmail.com)
