# FASTER Courier Management System
## Developer Guide

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x (procedural) |
| Database | MySQL / MariaDB |
| Frontend | Bootstrap 4, Font Awesome 5 |
| Email | PHPMailer (Gmail SMTP) |
| OTP | Email-based (6-digit) |
| Security | CSRF tokens, prepared statements, password_hash |
| Hosting | InfinityFree (Apache + PHP) |

---

## Project Structure

```
/
├── index.php               # Public homepage
├── login.php               # Login page
├── signup.php              # Registration
├── dashboard.php           # Role-based redirect hub
├── tracking.php            # Public parcel tracker
├── logout.php              # Session destroy
├── config.php              # DB connection
├── .htaccess               # Apache rules (security + rewrite)
│
├── admin/                  # Role 1 — Administrator
│   ├── dashboard.php       # Stats + charts
│   ├── couriers.php        # All couriers list
│   ├── add_courier.php     # Manual booking
│   ├── edit_courier.php    # Edit any courier
│   ├── users.php           # User management
│   ├── add_user.php        # Add agent/staff
│   ├── user_verification.php    # Verify new users
│   ├── courier_verification.php # Verify bookings
│   ├── pricing.php         # Service rate management
│   ├── invoice.php         # Invoice generator
│   ├── courier_label.php   # Shipping label
│   ├── audit_log.php       # Activity log
│   └── contacts.php        # Contact messages
│
├── agent/                  # Role 3 — Delivery Agent
│   ├── dashboard.php
│   ├── my_deliveries.php   # Assigned deliveries
│   ├── add_courier.php
│   ├── update_status.php   # Status + proof upload
│   └── add_staff.php       # Add staff under agent
│
├── staff/                  # Role 4 — Staff Member
│   ├── dashboard.php
│   ├── couriers.php
│   └── add_courier.php
│
├── user/                   # Role 2 — Customer
│   ├── dashboard.php
│   ├── book_courier.php    # Booking form + OTP
│   ├── my_couriers.php
│   ├── profile.php
│   └── receipt.php
│
├── includes/
│   ├── header.php          # HTML head + topbar + navbar
│   ├── footer.php          # Footer HTML
│   ├── sidebar.php         # Role-based sidebar nav
│   ├── csrf.php            # CSRF token helpers
│   ├── validation.php      # Input validation functions
│   ├── mail_config.php     # SMTP config + getMailer()
│   ├── notifications.php   # Email + WhatsApp notifications
│   ├── whatsapp_otp.php    # OTP send/verify via email
│   ├── audit.php           # Audit log helper
│   ├── notifications_bell.php  # Bell icon widget
│   ├── page_hero.php       # Page hero section
│   ├── toast.php           # Toast notification UI
│   └── PHPMailer/          # PHPMailer library
│
├── css/
│   ├── style.css           # Main public site styles
│   ├── dashboard.css       # Dashboard/panel styles
│   └── modern.css          # Extra modern styles
│
├── js/
│   ├── main.js             # General JS
│   └── validation.js       # Frontend validation
│
└── uploads/
    ├── docs/               # CNIC + bill images
    └── proofs/             # Delivery proof images
```

---

## Database Tables

### `users_tbl`
| Column | Type | Description |
|--------|------|-------------|
| id | INT PK | User ID |
| name | VARCHAR | Full name |
| email | VARCHAR | Unique email |
| password | VARCHAR | bcrypt hash |
| phone | VARCHAR | Phone number |
| id_role | TINYINT | 1=Admin, 2=User, 3=Agent, 4=Staff |
| is_verified | TINYINT | Admin ne verify kiya? |
| email_verified | TINYINT | Email verified? |
| verified_at | DATETIME | Verification timestamp |
| rejection_reason | VARCHAR | Rejection reason |

### `couriers`
| Column | Type | Description |
|--------|------|-------------|
| id | INT PK | Courier ID |
| tracking_no | VARCHAR | Unique e.g. FST-XXXX-XXXX |
| sender_* | various | Sender details + docs |
| receiver_* | various | Receiver details + docs |
| weight | DECIMAL | Weight in KG |
| service_type | ENUM | standard/express/overnight |
| status | ENUM | pending/picked_up/in_transit/out_for_delivery/delivered/cancelled |
| amount | DECIMAL | Calculated charge |
| user_id | INT FK | Booked by user |
| assigned_agent | INT FK | Delivery agent |
| assigned_staff | INT FK | Staff member |
| booking_verified | TINYINT | Admin verified? |
| otp_verified | TINYINT | OTP done? |
| payment_method | ENUM | cash/online/cod |

### `tracking_history`
| Column | Type | Description |
|--------|------|-------------|
| id | INT PK | |
| courier_id | INT FK | |
| status | VARCHAR | Status at that point |
| location | VARCHAR | Location description |
| description | TEXT | Notes |
| updated_at | TIMESTAMP | |

### Other Tables
- `courier_otps` — OTP records (phone/email, 10 min expiry)
- `email_verifications` — Email verify tokens (24hr expiry)
- `password_resets` — Password reset tokens
- `pricing` — Service rates (base + per_kg)
- `contacts` — Contact form messages
- `audit_log` — All admin/agent actions
- `notifications_log` — Email/WhatsApp sent log

---

## Role System

```php
// dashboard.php — role-based redirect
if($role == 1)     → admin/dashboard.php
elseif($role == 3) → agent/dashboard.php
elseif($role == 4) → staff/dashboard.php
else               → user/dashboard.php
```

Har protected page ke top par yeh check hota hai:
```php
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != X){
    header("location: ../login.php"); exit;
}
```

---

## Booking Flow (User)

```
1. book_courier.php — Form fill karo
2. OTP send (sendEmailOTP) → courier_otps table
3. User OTP verify karta hai
4. INSERT into couriers (otp_verified=1)
5. Admin → courier_verification.php → booking_verified=1
6. Agent assign hota hai
7. Agent status update karta hai → tracking_history insert
8. Delivered → delivery_proof upload
```

---

## Email / OTP Setup

`includes/mail_config.php` mein update karo:
```php
define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_USERNAME', 'your@gmail.com');
define('MAIL_PASSWORD', 'your_app_password'); // Gmail App Password
define('MAIL_FROM',     'your@gmail.com');
```

> Gmail App Password banane ke liye: Google Account → Security → 2-Step Verification → App Passwords

---

## InfinityFree Deployment Steps

1. **Database:**
   - InfinityFree control panel → MySQL Databases → naya DB banao
   - phpMyAdmin mein `cms_db (1).sql` import karo

2. **config.php update karo:**
   ```php
   $con = mysqli_connect("sqlXXX.epizy.com", "epiz_XXXXXXX", "your_db_password", "epiz_XXXXXXX_cms_db");
   ```

3. **Files upload karo:**
   - File Manager ya FTP (FileZilla) se `/htdocs/` mein sab files upload karo
   - `.htaccess` bhi upload karo

4. **Uploads folder permissions:**
   - `uploads/docs/` → 755
   - `uploads/proofs/` → 755

5. **mail_config.php** mein Gmail credentials update karo

---

## Security Features

- **CSRF Protection** — `includes/csrf.php` — har form mein `csrf_field()` use hota hai
- **Prepared Statements** — SQL injection se bachao
- **password_hash/verify** — bcrypt passwords
- **Rate Limiting** — 5 failed logins = 15 min block (session-based)
- **File Upload Validation** — sirf jpg/png allow, executable block
- **Session Security** — `session.cookie_httponly = 1`
- **Directory Listing Off** — `Options -Indexes`

---

## Adding New Features

### Naya Admin Page banana:
```php
<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){
    header("location: ../login.php"); exit;
}
$active_page = 'your_page_name';
$sidebar_depth = '../';
?>
<!DOCTYPE html>...
<?php include('../includes/sidebar.php'); ?>
```

### Sidebar mein link add karna:
`includes/sidebar.php` mein relevant role block mein add karo:
```php
<a href="<?= $depth ?>admin/your_page.php" class="<?= $active=='your_page_name'?'active':'' ?>">
    <i class="fa fa-icon-name"></i> Page Title
</a>
```

---

## Tracking Number Format

```php
// Auto-generated format: FST-XXXX-XXXX
$tracking_no = 'FST-' . strtoupper(substr(uniqid(), -4)) . '-' . strtoupper(substr(uniqid(), -4));
```

---

## Common Errors & Fixes

| Error | Fix |
|-------|-----|
| `Connection failed` | config.php mein DB credentials check karo |
| `PHPMailer not found` | `includes/PHPMailer/src/` folder exist karta hai? |
| `403 on uploads` | .htaccess mein uploads rule check karo |
| `Session not working` | InfinityFree par `session_save_path` set karo |
| `OTP not received` | Gmail App Password sahi hai? SMTP enabled? |
